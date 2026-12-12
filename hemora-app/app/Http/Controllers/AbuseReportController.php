<?php

namespace App\Http\Controllers;

use App\Models\AbuseReport;
use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Anti-bullying, harassment, and community safety reporting controller.
 */
class AbuseReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $reports = AbuseReport::query()
            ->visibleTo($user)
            ->with(['reporter:id,name,role', 'reportedUser:id,name,email,role,account_status', 'reviewer:id,name'])
            ->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'reviewing' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->paginate(20);

        $reportableUsers = User::query()
            ->where('id', '!=', $user->id)
            ->where('account_status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'city']);

        return view('reports.index', compact('reports', 'reportableUsers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'reported_user_id' => ['required', 'integer', 'exists:users,id'],
            'category' => ['required', Rule::in(['harassment', 'spam', 'impersonation', 'unsafe_request', 'other'])],
            'context_type' => ['nullable', Rule::in(['direct_chat', 'request_message', 'profile', 'other'])],
            'context_id' => ['nullable', 'integer', 'min:1'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        abort_if((int) $validated['reported_user_id'] === $user->id, 422, 'You cannot report yourself.');

        $report = AbuseReport::query()->create([
            'reporter_id' => $user->id,
            'reported_user_id' => $validated['reported_user_id'],
            'category' => $validated['category'],
            'context_type' => $validated['context_type'] ?? 'other',
            'context_id' => $validated['context_id'] ?? null,
            'description' => $validated['description'],
            'status' => 'open',
        ]);

        AuditEvent::create([
            'actor_id' => $user->id,
            'action' => 'abuse.reported',
            'subject_type' => AbuseReport::class,
            'subject_id' => $report->id,
            'details' => ['category' => $validated['category']],
            'created_at' => now(),
        ]);

        return back()->with('status', 'Safety report submitted. An administrator will review it confidentially.');
    }

    public function resolve(Request $request, AbuseReport $abuseReport): RedirectResponse
    {
        $this->authorize('moderate', AbuseReport::class);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['reviewing', 'resolved', 'dismissed'])],
            'resolution_note' => ['nullable', 'string', 'max:1000'],
            'suspend_user' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $abuseReport, $validated): void {
            $abuseReport->update([
                'status' => $validated['status'],
                'resolution_note' => $validated['resolution_note'] ?? null,
                'reviewed_by' => $request->user()->id,
                'resolved_at' => in_array($validated['status'], ['resolved', 'dismissed'], true) ? now() : null,
            ]);

            if ($request->boolean('suspend_user') && $abuseReport->reportedUser && $abuseReport->reportedUser->role !== 'admin') {
                $abuseReport->reportedUser->update(['account_status' => 'suspended']);
            }

            AuditEvent::create([
                'actor_id' => $request->user()->id,
                'action' => 'abuse.moderated',
                'subject_type' => AbuseReport::class,
                'subject_id' => $abuseReport->id,
                'details' => [
                    'status' => $validated['status'],
                    'suspended_user' => $request->boolean('suspend_user'),
                ],
                'created_at' => now(),
            ]);
        });

        return back()->with('status', 'Safety report updated.');
    }
}
