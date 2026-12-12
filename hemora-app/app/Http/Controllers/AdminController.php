<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\SpreadsheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Super Admin user management, Excel (.xlsx/.csv) import/export, and DB settings controller.
 */
class AdminController extends Controller
{
    public function users(Request $request): View
    {
        $this->authorize('manage', User::class);

        $search = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');
        $status = (string) $request->query('status', '');

        $users = User::query()
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('city', 'like', '%'.$search.'%');
                });
            })
            ->when(in_array($role, ['public', 'coordinator', 'admin'], true), fn ($q) => $q->where('role', $role))
            ->when(in_array($status, ['active', 'pending', 'rejected', 'suspended'], true), fn ($q) => $q->where('account_status', $status))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users', compact('users', 'search', 'role', 'status'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $this->authorize('manage', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'father_name' => ['nullable', 'string', 'max:120'],
            'date_of_birth' => ['nullable', 'date', 'before:today', 'after:1920-01-01'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:15'],
            'role' => ['required', Rule::in(['public', 'coordinator', 'admin'])],
            'account_status' => ['required', Rule::in(['active', 'pending', 'suspended'])],
            'blood_group' => ['nullable', Rule::in(config('roktodesk.blood_groups'))],
            'height_cm' => ['nullable', 'numeric', 'between:80,250'],
            'weight_kg' => ['nullable', 'numeric', 'between:25,250'],
            'city' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'emergency_contact' => ['required', 'string', 'max:120'],
            'occupation' => ['required', 'string', 'max:100'],
            'nid_no' => ['nullable', 'string', 'max:40'],
            'driving_license_no' => ['nullable', 'string', 'max:40'],
            'passport_no' => ['nullable', 'string', 'max:40'],
            'donor_opt_in' => ['nullable', 'boolean'],
        ]);

        if (SiteSetting::getBool('require_id_verification')
            && empty($validated['nid_no'])
            && empty($validated['driving_license_no'])
            && empty($validated['passport_no'])) {
            return back()->withErrors(['nid_no' => 'Provide at least one ID number: NID, Driving License, or Passport.'])->withInput();
        }

        $user = User::query()->create([
            'name' => $validated['name'],
            'father_name' => $validated['father_name'] ?? null,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'requested_role' => $validated['role'],
            'account_status' => $validated['account_status'],
            'blood_group' => $validated['blood_group'] ?? null,
            'height_cm' => $validated['height_cm'] ?? null,
            'weight_kg' => $validated['weight_kg'] ?? null,
            'city' => $validated['city'] ?? null,
            'phone' => $validated['phone'],
            'emergency_contact' => $validated['emergency_contact'],
            'occupation' => $validated['occupation'],
            'nid_no' => $validated['nid_no'] ?? null,
            'driving_license_no' => $validated['driving_license_no'] ?? null,
            'passport_no' => $validated['passport_no'] ?? null,
            'donor_opt_in' => $request->boolean('donor_opt_in'),
        ]);

        AuditEvent::create([
            'actor_id' => $request->user()->id,
            'action' => 'admin.user.created',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'details' => ['role' => $user->role],
            'created_at' => now(),
        ]);

        return back()->with('status', "User {$user->name} created.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $this->authorize('manage', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'father_name' => ['nullable', 'string', 'max:120'],
            'date_of_birth' => ['nullable', 'date', 'before:today', 'after:1920-01-01'],
            'role' => ['required', Rule::in(['public', 'coordinator', 'admin'])],
            'account_status' => ['required', Rule::in(['active', 'pending', 'rejected', 'suspended'])],
            'blood_group' => ['nullable', Rule::in(config('roktodesk.blood_groups'))],
            'height_cm' => ['nullable', 'numeric', 'between:80,250'],
            'weight_kg' => ['nullable', 'numeric', 'between:25,250'],
            'city' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'emergency_contact' => ['nullable', 'string', 'max:120'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'nid_no' => ['nullable', 'string', 'max:40'],
            'driving_license_no' => ['nullable', 'string', 'max:40'],
            'passport_no' => ['nullable', 'string', 'max:40'],
            'donor_opt_in' => ['nullable', 'boolean'],
        ]);

        if ($user->id === $request->user()->id && ($validated['role'] !== 'admin' || $validated['account_status'] !== 'active')) {
            return back()->withErrors(['role' => 'You cannot demote or deactivate your own active administrator account.']);
        }

        $user->update([
            'name' => $validated['name'],
            'father_name' => array_key_exists('father_name', $validated) ? $validated['father_name'] : $user->father_name,
            'date_of_birth' => array_key_exists('date_of_birth', $validated) ? $validated['date_of_birth'] : $user->date_of_birth,
            'role' => $validated['role'],
            'account_status' => $validated['account_status'],
            'blood_group' => $validated['blood_group'] ?? null,
            'height_cm' => array_key_exists('height_cm', $validated) ? $validated['height_cm'] : $user->height_cm,
            'weight_kg' => array_key_exists('weight_kg', $validated) ? $validated['weight_kg'] : $user->weight_kg,
            'city' => $validated['city'] ?? null,
            'phone' => $validated['phone'] ?? $user->phone,
            'emergency_contact' => $validated['emergency_contact'] ?? $user->emergency_contact,
            'occupation' => $validated['occupation'] ?? $user->occupation,
            'nid_no' => $validated['nid_no'] ?? $user->nid_no,
            'driving_license_no' => $validated['driving_license_no'] ?? $user->driving_license_no,
            'passport_no' => $validated['passport_no'] ?? $user->passport_no,
            'donor_opt_in' => $request->boolean('donor_opt_in'),
        ]);

        AuditEvent::create([
            'actor_id' => $request->user()->id,
            'action' => 'admin.user.updated',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'details' => ['role' => $user->role, 'status' => $user->account_status],
            'created_at' => now(),
        ]);

        return back()->with('status', "Updated {$user->name}.");
    }

    public function exportUsers(Request $request, SpreadsheetService $sheets): StreamedResponse|RedirectResponse
    {
        $this->authorize('manage', User::class);

        $format = strtolower((string) $request->query('format', 'xlsx'));
        $headers = [
            'id', 'name', 'father_name', 'date_of_birth', 'email', 'phone', 'emergency_contact', 'occupation',
            'nid_no', 'driving_license_no', 'passport_no',
            'role', 'account_status', 'blood_group', 'height_cm', 'weight_kg', 'bmi', 'city', 'donor_opt_in',
            'last_donation_date', 'unavailable_until', 'created_at',
        ];

        $rows = User::query()
            ->orderBy('id')
            ->get()
            ->map(static fn (User $u): array => [
                $u->id,
                $u->name,
                $u->father_name ?? '',
                $u->date_of_birth?->toDateString() ?? '',
                $u->email,
                $u->phone ?? '',
                $u->emergency_contact ?? '',
                $u->occupation ?? '',
                $u->nid_no ?? '',
                $u->driving_license_no ?? '',
                $u->passport_no ?? '',
                $u->role,
                $u->account_status,
                $u->blood_group ?? '',
                $u->height_cm !== null ? (string) $u->height_cm : '',
                $u->weight_kg !== null ? (string) $u->weight_kg : '',
                $u->bmi !== null ? (string) $u->bmi : '',
                $u->city ?? '',
                $u->donor_opt_in ? '1' : '0',
                $u->last_donation_date?->toDateString() ?? '',
                $u->unavailable_until?->toDateString() ?? '',
                $u->created_at?->toDateTimeString() ?? '',
            ]);

        AuditEvent::create([
            'actor_id' => $request->user()->id,
            'action' => 'admin.users.exported',
            'details' => ['format' => $format],
            'created_at' => now(),
        ]);

        $filename = 'roktodesk-users-'.now()->format('Ymd-His').'.'.($format === 'csv' ? 'csv' : 'xlsx');

        try {
            return $format === 'csv'
                ? $sheets->downloadCsv($filename, $headers, $rows)
                : $sheets->downloadXlsx($filename, $headers, $rows);
        } catch (Throwable $e) {
            return back()->withErrors(['export' => $e->getMessage()]);
        }
    }

    public function downloadTemplate(Request $request, SpreadsheetService $sheets): StreamedResponse|RedirectResponse
    {
        $this->authorize('manage', User::class);

        $format = strtolower((string) $request->query('format', 'xlsx'));
        $headers = [
            'name', 'father_name', 'date_of_birth', 'email', 'phone', 'emergency_contact', 'occupation',
            'nid_no', 'driving_license_no', 'passport_no',
            'role', 'account_status', 'blood_group', 'height_cm', 'weight_kg', 'city', 'donor_opt_in', 'password',
        ];
        $sample = [
            ['Ayesha Rahman', 'Karim Rahman', '1998-05-14', 'ayesha@example.com', '+8801700000000', 'Karim Rahman (+8801800000000)', 'Teacher', '1995123456789', '', '', 'public', 'active', 'O+', '162', '58', 'Dhaka', '1', 'Pass12345'],
        ];

        $filename = 'roktodesk-users-template.'.($format === 'csv' ? 'csv' : 'xlsx');

        try {
            return $format === 'csv'
                ? $sheets->downloadCsv($filename, $headers, $sample)
                : $sheets->downloadXlsx($filename, $headers, $sample);
        } catch (Throwable $e) {
            return back()->withErrors(['export' => $e->getMessage()]);
        }
    }

    public function importUsers(Request $request, SpreadsheetService $sheets): RedirectResponse
    {
        $this->authorize('manage', User::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120'],
        ]);

        try {
            $rows = $sheets->parseUploadedFile($request->file('file'));
        } catch (Throwable $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        if ($rows === []) {
            return back()->withErrors(['file' => 'No data rows found in the uploaded file.']);
        }

        $created = 0;
        $updated = 0;
        $skipped = [];
        $allowedGroups = config('roktodesk.blood_groups');

        foreach ($rows as $idx => $row) {
            $rowNum = $idx + 2;
            $name = trim($row['name'] ?? '');
            $fatherName = trim($row['father_name'] ?? '');
            $dobRaw = trim($row['date_of_birth'] ?? '');
            $dob = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dobRaw) ? $dobRaw : null;
            $email = strtolower(trim($row['email'] ?? ''));
            $phone = trim($row['phone'] ?? '');
            $emergency = trim($row['emergency_contact'] ?? '');
            $occupation = trim($row['occupation'] ?? '');
            $nid = trim($row['nid_no'] ?? '');
            $dl = trim($row['driving_license_no'] ?? '');
            $passport = trim($row['passport_no'] ?? '');
            $role = strtolower(trim($row['role'] ?? 'public'));
            $status = strtolower(trim($row['account_status'] ?? 'active'));
            $bloodGroup = strtoupper(trim($row['blood_group'] ?? ''));
            $heightCm = is_numeric($row['height_cm'] ?? null) ? (float) $row['height_cm'] : null;
            $weightKg = is_numeric($row['weight_kg'] ?? null) ? (float) $row['weight_kg'] : null;
            $city = trim($row['city'] ?? '');
            $optIn = in_array(strtolower(trim($row['donor_opt_in'] ?? '0')), ['1', 'true', 'yes'], true);
            $password = trim($row['password'] ?? '');

            if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped[] = "Row {$rowNum}: invalid name or email";
                continue;
            }
            if ($phone === '' || $emergency === '' || $occupation === '' || (SiteSetting::getBool('require_id_verification') && $nid === '' && $dl === '' && $passport === '')) {
                $skipped[] = "Row {$rowNum}: missing phone, emergency_contact, occupation, or at least one ID (nid_no / driving_license_no / passport_no)";
                continue;
            }
            if (! in_array($role, ['public', 'coordinator', 'admin'], true)) {
                $role = 'public';
            }
            if (! in_array($status, ['active', 'pending', 'rejected', 'suspended'], true)) {
                $status = 'active';
            }
            if ($bloodGroup !== '' && ! in_array($bloodGroup, $allowedGroups, true)) {
                $bloodGroup = '';
            }

            $existing = User::query()->where('email', $email)->first();
            if ($existing) {
                $existing->update([
                    'name' => mb_substr($name, 0, 120),
                    'father_name' => $fatherName !== '' ? mb_substr($fatherName, 0, 120) : $existing->father_name,
                    'date_of_birth' => $dob ?? $existing->date_of_birth,
                    'phone' => mb_substr($phone, 0, 30),
                    'emergency_contact' => mb_substr($emergency, 0, 120),
                    'occupation' => mb_substr($occupation, 0, 100),
                    'nid_no' => $nid !== '' ? mb_substr($nid, 0, 40) : $existing->nid_no,
                    'driving_license_no' => $dl !== '' ? mb_substr($dl, 0, 40) : $existing->driving_license_no,
                    'passport_no' => $passport !== '' ? mb_substr($passport, 0, 40) : $existing->passport_no,
                    'role' => $existing->id === $request->user()->id ? $existing->role : $role,
                    'account_status' => $existing->id === $request->user()->id ? $existing->account_status : $status,
                    'blood_group' => $bloodGroup !== '' ? $bloodGroup : $existing->blood_group,
                    'height_cm' => $heightCm ?? $existing->height_cm,
                    'weight_kg' => $weightKg ?? $existing->weight_kg,
                    'city' => $city !== '' ? mb_substr($city, 0, 100) : $existing->city,
                    'donor_opt_in' => $optIn,
                ]);
                $updated++;
            } else {
                $plainPassword = strlen($password) >= 8 && strlen($password) <= 15
                    ? $password
                    : Str::random(12);

                User::query()->create([
                    'name' => mb_substr($name, 0, 120),
                    'father_name' => $fatherName !== '' ? mb_substr($fatherName, 0, 120) : null,
                    'date_of_birth' => $dob,
                    'email' => $email,
                    'password' => Hash::make($plainPassword),
                    'phone' => mb_substr($phone, 0, 30),
                    'emergency_contact' => mb_substr($emergency, 0, 120),
                    'occupation' => mb_substr($occupation, 0, 100),
                    'nid_no' => $nid !== '' ? mb_substr($nid, 0, 40) : null,
                    'driving_license_no' => $dl !== '' ? mb_substr($dl, 0, 40) : null,
                    'passport_no' => $passport !== '' ? mb_substr($passport, 0, 40) : null,
                    'role' => $role,
                    'requested_role' => $role,
                    'account_status' => $status,
                    'blood_group' => $bloodGroup !== '' ? $bloodGroup : null,
                    'height_cm' => $heightCm,
                    'weight_kg' => $weightKg,
                    'city' => $city !== '' ? mb_substr($city, 0, 100) : null,
                    'donor_opt_in' => $optIn,
                ]);
                $created++;
            }
        }

        AuditEvent::create([
            'actor_id' => $request->user()->id,
            'action' => 'admin.users.imported',
            'details' => ['created' => $created, 'updated' => $updated, 'skipped' => count($skipped)],
            'created_at' => now(),
        ]);

        $summary = "Import complete: {$created} created, {$updated} updated, ".count($skipped).' skipped.';
        if ($skipped !== []) {
            $summary .= ' First issue: '.$skipped[0];
        }

        return back()->with('status', $summary);
    }

    public function settings(): View
    {
        $this->authorize('manage', User::class);

        $settings = [];
        foreach (array_keys(SiteSetting::DEFAULTS) as $key) {
            $settings[$key] = SiteSetting::getValue($key);
        }

        return view('admin.settings', compact('settings'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $this->authorize('manage', User::class);

        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:60'],
            'site_slogan_bn' => ['required', 'string', 'max:200'],
            'site_slogan_en' => ['required', 'string', 'max:200'],
            'dev_footprint' => ['required', 'string', 'max:100'],
            'brand_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'donation_interval_days' => ['required', 'integer', 'between:30,365'],
            'chat_retention_days' => ['required', 'integer', 'between:1,30'],
            'rate_limit_login_per_min' => ['required', 'integer', 'between:2,60'],
            'rate_limit_register_per_min' => ['required', 'integer', 'between:1,30'],
            'rate_limit_chat_per_min' => ['required', 'integer', 'between:3,120'],
            'rate_limit_report_per_min' => ['required', 'integer', 'between:1,30'],
            'allow_public_registration' => ['nullable', 'boolean'],
            'require_id_verification' => ['nullable', 'boolean'],
        ]);

        SiteSetting::setMany([
            'site_name' => $validated['site_name'],
            'site_slogan_bn' => $validated['site_slogan_bn'],
            'site_slogan_en' => $validated['site_slogan_en'],
            'dev_footprint' => $validated['dev_footprint'],
            'brand_color' => $validated['brand_color'] ?? '#c81e2b',
            'donation_interval_days' => (int) $validated['donation_interval_days'],
            'chat_retention_days' => (int) $validated['chat_retention_days'],
            'rate_limit_login_per_min' => (int) $validated['rate_limit_login_per_min'],
            'rate_limit_register_per_min' => (int) $validated['rate_limit_register_per_min'],
            'rate_limit_chat_per_min' => (int) $validated['rate_limit_chat_per_min'],
            'rate_limit_report_per_min' => (int) $validated['rate_limit_report_per_min'],
            'allow_public_registration' => $request->boolean('allow_public_registration') ? '1' : '0',
            'require_id_verification' => $request->boolean('require_id_verification') ? '1' : '0',
        ], $request->user()->id);

        AuditEvent::create([
            'actor_id' => $request->user()->id,
            'action' => 'admin.settings.updated',
            'created_at' => now(),
        ]);

        return back()->with('status', 'Super Admin settings saved.');
    }
}
