<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\BloodRequest;
use App\Models\DonationRecord;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\SpreadsheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ReportExportController extends Controller
{
    public const DATASETS = [
        'donors' => [
            'label' => 'Donor & Member Directory',
            'roles' => ['coordinator', 'admin'],
            'columns' => [
                'id' => 'ID',
                'name' => 'Full Name',
                'father_name' => "Father's Name",
                'date_of_birth' => 'Date of Birth',
                'age' => 'Age',
                'blood_group' => 'Blood Group',
                'height_cm' => 'Height (cm)',
                'weight_kg' => 'Weight (kg)',
                'bmi' => 'BMI',
                'bmi_category' => 'BMI Category',
                'city' => 'City / Area',
                'phone' => 'Phone',
                'emergency_contact' => 'Emergency Contact',
                'occupation' => 'Occupation',
                'email' => 'Email',
                'role' => 'Role',
                'account_status' => 'Status',
                'donor_opt_in' => 'Donor Opt-In',
                'last_donation_date' => 'Last Donation Date',
                'unavailable_until' => 'Unavailable Until',
                'nid_no' => 'NID No.',
                'created_at' => 'Joined Date',
            ],
        ],
        'requests' => [
            'label' => 'Blood Requests',
            'roles' => ['coordinator', 'admin'],
            'columns' => [
                'id' => 'Request ID',
                'blood_group' => 'Blood Group',
                'units' => 'Units',
                'urgency' => 'Urgency',
                'city' => 'City / Area',
                'needed_by' => 'Needed By',
                'status' => 'Status',
                'requester_name' => 'Requester',
                'coordinator_name' => 'Coordinator',
                'created_at' => 'Created At',
            ],
        ],
        'donations' => [
            'label' => 'Donation Records',
            'roles' => ['coordinator', 'admin'],
            'columns' => [
                'id' => 'Record ID',
                'donor_name' => 'Donor Name',
                'blood_group' => 'Blood Group',
                'city' => 'City / Area',
                'donated_on' => 'Donated On',
                'recorded_by' => 'Recorded By',
                'created_at' => 'Logged At',
            ],
        ],
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        $datasets = self::DATASETS;

        return view('reports.custom', [
            'datasets' => $datasets,
            'isAdmin' => $user->role === 'admin',
            'bloodGroups' => config('roktodesk.blood_groups'),
        ]);
    }

    public function download(Request $request, SpreadsheetService $sheets): StreamedResponse|View|RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'dataset' => ['required', Rule::in(array_keys(self::DATASETS))],
            'format' => ['required', Rule::in(['xlsx', 'csv', 'print'])],
            'columns' => ['required', 'array', 'min:1'],
            'columns.*' => ['string'],
            'blood_group' => ['nullable', Rule::in(config('roktodesk.blood_groups'))],
            'city' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:40'],
            'role' => ['nullable', Rule::in(['public', 'coordinator', 'admin'])],
            'donor_opt_in' => ['nullable', Rule::in(['1', '0'])],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'report_title' => ['nullable', 'string', 'max:120'],
        ]);

        $datasetKey = $validated['dataset'];
        $datasetMeta = self::DATASETS[$datasetKey];
        $allowedColumns = $datasetMeta['columns'];

        // Coordinators cannot export admin-only identity fields (nid_no)
        if ($user->role !== 'admin') {
            unset($allowedColumns['nid_no']);
        }

        $selectedKeys = array_values(array_intersect($validated['columns'], array_keys($allowedColumns)));
        if ($selectedKeys === []) {
            $selectedKeys = array_slice(array_keys($allowedColumns), 0, 5);
        }

        $headers = array_map(static fn (string $k): string => $allowedColumns[$k], $selectedKeys);
        $rows = $this->buildRows($user, $datasetKey, $selectedKeys, $validated);

        AuditEvent::create([
            'actor_id' => $user->id,
            'action' => 'report.custom_exported',
            'details' => [
                'dataset' => $datasetKey,
                'format' => $validated['format'],
                'rows' => count($rows),
            ],
            'created_at' => now(),
        ]);

        $title = trim((string) ($validated['report_title'] ?? '')) ?: $datasetMeta['label'];

        if ($validated['format'] === 'print') {
            return view('reports.print', [
                'title' => $title,
                'datasetLabel' => $datasetMeta['label'],
                'headers' => $headers,
                'rows' => $rows,
                'generatedBy' => $user->name,
                'generatedAt' => now(),
                'siteName' => SiteSetting::getValue('site_name'),
                'sloganBn' => SiteSetting::getValue('site_slogan_bn'),
                'devFootprint' => SiteSetting::getValue('dev_footprint'),
            ]);
        }

        $slug = Str::slug($title) ?: $datasetKey;
        $filename = $slug.'-'.now()->format('Ymd-His').'.'.($validated['format'] === 'csv' ? 'csv' : 'xlsx');

        try {
            return $validated['format'] === 'csv'
                ? $sheets->downloadCsv($filename, $headers, $rows)
                : $sheets->downloadXlsx($filename, $headers, $rows);
        } catch (Throwable $e) {
            return back()->withErrors(['export' => $e->getMessage()]);
        }
    }

    /**
     * @return list<list<string>>
     */
    private function buildRows(User $actor, string $datasetKey, array $selectedKeys, array $filters): array
    {
        if ($datasetKey === 'donors') {
            $query = User::query()->orderBy('id');

            if ($actor->role !== 'admin') {
                $query->where('role', 'public')
                    ->where('account_status', 'active')
                    ->where('donor_opt_in', true);
            } else {
                if (! empty($filters['role'])) {
                    $query->where('role', $filters['role']);
                }
                if (! empty($filters['status'])) {
                    $query->where('account_status', $filters['status']);
                }
                if (isset($filters['donor_opt_in']) && $filters['donor_opt_in'] !== '') {
                    $query->where('donor_opt_in', $filters['donor_opt_in'] === '1');
                }
            }

            if (! empty($filters['blood_group'])) {
                $query->where('blood_group', $filters['blood_group']);
            }
            if (! empty($filters['city'])) {
                $query->where('city', 'like', '%'.$filters['city'].'%');
            }
            if (! empty($filters['from_date'])) {
                $query->whereDate('created_at', '>=', $filters['from_date']);
            }
            if (! empty($filters['to_date'])) {
                $query->whereDate('created_at', '<=', $filters['to_date']);
            }

            return $query->get()->map(function (User $u) use ($selectedKeys): array {
                $map = [
                    'id' => (string) $u->id,
                    'name' => $u->name,
                    'father_name' => $u->father_name ?? '',
                    'date_of_birth' => $u->date_of_birth?->toDateString() ?? '',
                    'age' => $u->age !== null ? (string) $u->age : '',
                    'blood_group' => $u->blood_group ?? '',
                    'height_cm' => $u->height_cm !== null ? (string) $u->height_cm : '',
                    'weight_kg' => $u->weight_kg !== null ? (string) $u->weight_kg : '',
                    'bmi' => $u->bmi !== null ? (string) $u->bmi : '',
                    'bmi_category' => $u->bmi_category ?? '',
                    'city' => $u->city ?? '',
                    'phone' => $u->phone ?? '',
                    'emergency_contact' => $u->emergency_contact ?? '',
                    'occupation' => $u->occupation ?? '',
                    'email' => $u->email,
                    'role' => ucfirst($u->role),
                    'account_status' => ucfirst($u->account_status),
                    'donor_opt_in' => $u->donor_opt_in ? 'Yes' : 'No',
                    'last_donation_date' => $u->last_donation_date?->toDateString() ?? '',
                    'unavailable_until' => $u->unavailable_until?->toDateString() ?? '',
                    'nid_no' => $u->nid_no ?? '',
                    'created_at' => $u->created_at?->toDateString() ?? '',
                ];

                return array_map(static fn (string $key): string => $map[$key] ?? '', $selectedKeys);
            })->all();
        }

        if ($datasetKey === 'requests') {
            $query = BloodRequest::with(['requester:id,name', 'coordinator:id,name'])->latest();

            if ($actor->role !== 'admin') {
                $query->where(function ($q) use ($actor): void {
                    $q->where('status', 'open')->orWhere('coordinator_id', $actor->id);
                });
            }
            if (! empty($filters['blood_group'])) {
                $query->where('blood_group', $filters['blood_group']);
            }
            if (! empty($filters['city'])) {
                $query->where('city', 'like', '%'.$filters['city'].'%');
            }
            if (! empty($filters['status'])) {
                $query->where('status', $filters['status']);
            }
            if (! empty($filters['from_date'])) {
                $query->whereDate('created_at', '>=', $filters['from_date']);
            }
            if (! empty($filters['to_date'])) {
                $query->whereDate('created_at', '<=', $filters['to_date']);
            }

            return $query->get()->map(function (BloodRequest $r) use ($selectedKeys): array {
                $map = [
                    'id' => (string) $r->id,
                    'blood_group' => $r->blood_group,
                    'units' => (string) $r->units,
                    'urgency' => Str::headline($r->urgency),
                    'city' => $r->city,
                    'needed_by' => $r->needed_by?->toDateString() ?? '',
                    'status' => Str::headline($r->status),
                    'requester_name' => $r->requester?->name ?? '',
                    'coordinator_name' => $r->coordinator?->name ?? 'Unassigned',
                    'created_at' => $r->created_at?->toDateTimeString() ?? '',
                ];

                return array_map(static fn (string $key): string => $map[$key] ?? '', $selectedKeys);
            })->all();
        }

        // donations
        $query = DonationRecord::with(['donor:id,name,blood_group,city', 'recorder:id,name'])->latest('donated_on');
        if (! empty($filters['blood_group'])) {
            $query->whereHas('donor', fn ($q) => $q->where('blood_group', $filters['blood_group']));
        }
        if (! empty($filters['city'])) {
            $query->whereHas('donor', fn ($q) => $q->where('city', 'like', '%'.$filters['city'].'%'));
        }
        if (! empty($filters['from_date'])) {
            $query->whereDate('donated_on', '>=', $filters['from_date']);
        }
        if (! empty($filters['to_date'])) {
            $query->whereDate('donated_on', '<=', $filters['to_date']);
        }

        return $query->get()->map(function (DonationRecord $d) use ($selectedKeys): array {
            $map = [
                'id' => (string) $d->id,
                'donor_name' => $d->donor?->name ?? '',
                'blood_group' => $d->donor?->blood_group ?? '',
                'city' => $d->donor?->city ?? '',
                'donated_on' => $d->donated_on?->toDateString() ?? '',
                'recorded_by' => $d->recorder?->name ?? '',
                'created_at' => $d->created_at?->toDateTimeString() ?? '',
            ];

            return array_map(static fn (string $key): string => $map[$key] ?? '', $selectedKeys);
        })->all();
    }
}
