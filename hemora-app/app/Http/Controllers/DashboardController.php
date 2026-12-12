<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\BloodRequest;
use App\Models\DonationRecord;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const RBC_DONOR_GROUPS = [
        'O-' => ['O-'],
        'O+' => ['O-', 'O+'],
        'A-' => ['O-', 'A-'],
        'A+' => ['O-', 'O+', 'A-', 'A+'],
        'B-' => ['O-', 'B-'],
        'B+' => ['O-', 'O+', 'B-', 'B+'],
        'AB-' => ['O-', 'A-', 'B-', 'AB-'],
        'AB+' => ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'],
    ];

    public function index(): View
    {
        $countableDonors = $this->countableDonors();
        $availability = [];

        foreach (config('roktodesk.blood_groups') as $group) {
            $availability[$group] = (clone $countableDonors)->where('blood_group', $group)->count();
        }

        $user = auth()->user();
        $myRequests = BloodRequest::query()
            ->where('requester_id', $user->id)
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard', compact('availability', 'myRequests'));
    }

    public function requests(): View
    {
        $user = auth()->user();
        $query = BloodRequest::with(['requester', 'coordinator'])->latest();

        if ($user->role === 'public') {
            $query->where('requester_id', $user->id);
        } elseif ($user->role === 'coordinator') {
            $query->where(function (Builder $builder) use ($user): void {
                $builder->where('status', 'open')->orWhere('coordinator_id', $user->id);
            });
        }

        $requests = $query->paginate(15);

        return view('requests.index', compact('requests'));
    }

    public function donors(Request $request): View
    {
        $validated = $request->validate([
            'blood_group' => ['nullable', Rule::in(config('roktodesk.blood_groups'))],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        $donors = User::query()
            ->where('role', 'public')
            ->where('account_status', 'active')
            ->where('donor_opt_in', true)
            ->when($validated['blood_group'] ?? null, fn (Builder $query, string $group) => $query->where('blood_group', $group))
            ->when($validated['city'] ?? null, fn (Builder $query, string $city) => $query->where('city', 'like', '%'.$city.'%'))
            ->orderBy('blood_group')
            ->orderBy('city')
            ->paginate(25)
            ->withQueryString();

        return view('donors.index', compact('donors'));
    }

    public function createRequestForm(): View
    {
        return view('requests.create');
    }

    public function createRequest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'blood_group' => ['required', Rule::in(config('roktodesk.blood_groups'))],
            'units' => ['required', 'integer', 'between:1,20'],
            'urgency' => ['required', Rule::in(['routine', 'urgent', 'emergency'])],
            'city' => ['required', 'string', 'max:100'],
            'needed_by' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $bloodRequest = BloodRequest::create([
            ...$validated,
            'requester_id' => $request->user()->id,
            'status' => 'pending_review',
        ]);

        $this->audit('request.created', BloodRequest::class, $bloodRequest->id);

        return redirect()->route('requests.show', $bloodRequest)->with('status', 'Request sent for administrator review.');
    }

    public function showRequest(BloodRequest $bloodRequest): View
    {
        $this->authorizeRequest($bloodRequest);
        $bloodRequest->load(['requester', 'coordinator']);
        $messages = $bloodRequest->messages()->with('sender')->latest()->limit(100)->get()->reverse()->values();

        $matchedCount = null;
        if (auth()->user()->role !== 'public' || $bloodRequest->requester_id === auth()->id()) {
            $groups = self::RBC_DONOR_GROUPS[$bloodRequest->blood_group];
            $matchedCount = $this->countableDonors()
                ->whereIn('blood_group', $groups)
                ->whereRaw('LOWER(city) = ?', [mb_strtolower($bloodRequest->city)])
                ->count();
        }

        return view('requests.show', compact('bloodRequest', 'messages', 'matchedCount'));
    }

    public function claimRequest(BloodRequest $bloodRequest): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'coordinator', 403);
        abort_unless($bloodRequest->status === 'open', 409);

        $claimed = BloodRequest::query()
            ->whereKey($bloodRequest->id)
            ->whereNull('coordinator_id')
            ->update(['coordinator_id' => auth()->id(), 'updated_at' => now()]);

        if ($claimed !== 1) {
            return back()->withErrors(['request' => 'Another coordinator has already claimed this request.']);
        }

        $this->audit('request.claimed', BloodRequest::class, $bloodRequest->id);

        return back()->with('status', 'You are now the coordinator for this request.');
    }

    public function sendMessage(Request $request, BloodRequest $bloodRequest): RedirectResponse
    {
        $this->authorizeRequest($bloodRequest);
        abort_unless($bloodRequest->status === 'open', 409);
        abort_unless(
            auth()->user()->role === 'admin' || $bloodRequest->coordinator_id !== null,
            409
        );

        $validated = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $bloodRequest->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        return back()->with('status', 'Message sent.');
    }

    public function approveRequest(BloodRequest $bloodRequest): RedirectResponse
    {
        abort_unless($bloodRequest->status === 'pending_review', 409);
        $bloodRequest->update(['status' => 'open']);
        $this->audit('request.approved', BloodRequest::class, $bloodRequest->id);

        return back()->with('status', 'Request approved and visible to coordinators.');
    }

    public function updateRequestStatus(Request $request, BloodRequest $bloodRequest): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'status' => ['required', Rule::in(['open', 'fulfilled', 'cancelled'])],
        ]);

        $canManage = $user->role === 'admin'
            || ($user->role === 'coordinator' && $bloodRequest->coordinator_id === $user->id)
            || ($user->id === $bloodRequest->requester_id && $validated['status'] === 'cancelled');

        abort_unless($canManage, 403);

        $bloodRequest->update(['status' => $validated['status']]);
        $this->audit('request.status_updated', BloodRequest::class, $bloodRequest->id, [
            'status' => $validated['status'],
        ]);

        return back()->with('status', 'Request status updated to '.str_replace('_', ' ', $validated['status']).'.');
    }

    public function approveUser(User $user): RedirectResponse
    {
        abort_unless($user->account_status === 'pending', 409);
        abort_if($user->requested_role === 'admin', 403);

        $user->update([
            'role' => $user->requested_role,
            'account_status' => 'active',
        ]);
        $this->audit('user.approved', User::class, $user->id, ['role' => $user->role]);

        return back()->with('status', 'User approved as '.$user->role.'.');
    }

    public function rejectUser(User $user): RedirectResponse
    {
        abort_unless($user->account_status === 'pending', 409);
        abort_if($user->requested_role === 'admin', 403);

        $user->update(['account_status' => 'rejected']);
        $this->audit('user.rejected', User::class, $user->id);

        return back()->with('status', 'Application rejected.');
    }

    public function recordDonation(Request $request, User $donor): RedirectResponse
    {
        abort_unless($donor->role === 'public' && $donor->account_status === 'active', 404);
        $validated = $request->validate([
            'donated_on' => ['required', 'date', 'before_or_equal:today'],
        ]);

        DB::transaction(function () use ($validated, $donor, $request): void {
            DonationRecord::create([
                'donor_id' => $donor->id,
                'recorded_by' => $request->user()->id,
                'donated_on' => $validated['donated_on'],
            ]);

            if (! $donor->last_donation_date || $validated['donated_on'] > $donor->last_donation_date->toDateString()) {
                $donor->update(['last_donation_date' => $validated['donated_on']]);
            }

            $this->audit('donation.recorded', DonationRecord::class, $donor->id, [
                'donated_on' => $validated['donated_on'],
            ]);
        });

        return back()->with('status', 'Donation recorded. Availability will reflect the new date.');
    }

    public function approvals(): View
    {
        $pendingUsers = User::where('account_status', 'pending')->oldest()->paginate(20);
        $pendingRequests = BloodRequest::with('requester')
            ->where('status', 'pending_review')
            ->oldest()
            ->limit(30)
            ->get();

        return view('admin.approvals', compact('pendingUsers', 'pendingRequests'));
    }

    public function auditLog(): View
    {
        $events = AuditEvent::with('actor')->latest('created_at')->paginate(50);

        return view('admin.audit', compact('events'));
    }

    private function countableDonors(): Builder
    {
        $days = SiteSetting::getInt('donation_interval_days', 30, 365);
        $cutoff = now()->subDays($days)->toDateString();

        return User::query()
            ->where('role', 'public')
            ->where('account_status', 'active')
            ->where('donor_opt_in', true)
            ->where(function (Builder $query) use ($cutoff): void {
                $query->whereNull('last_donation_date')->orWhereDate('last_donation_date', '<=', $cutoff);
            })
            ->where(function (Builder $query): void {
                $query->whereNull('unavailable_until')->orWhereDate('unavailable_until', '<', today());
            });
    }

    private function authorizeRequest(BloodRequest $bloodRequest): void
    {
        $user = auth()->user();
        abort_unless(
            $user->role === 'admin'
            || $bloodRequest->requester_id === $user->id
            || $bloodRequest->coordinator_id === $user->id
            || ($user->role === 'coordinator' && $bloodRequest->status === 'open' && $bloodRequest->coordinator_id === null),
            403
        );
    }

    private function audit(string $action, ?string $type = null, ?int $id = null, array $details = []): void
    {
        AuditEvent::create([
            'actor_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $type,
            'subject_id' => $id,
            'details' => $details ?: null,
            'created_at' => now(),
        ]);
    }
}
