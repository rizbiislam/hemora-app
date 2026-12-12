@extends('layouts.app')
@section('title', 'Users & Excel')
@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">SuperAdmin · User Control</p>
            <h1>Users &amp; Excel Import/Export</h1>
            <p class="muted">Create, edit, bulk-import, or export user records including father's name, DOB, height, weight, and calculated BMI.</p>
        </div>
        <div class="form-actions">
            <a class="button button-secondary button-small" href="{{ route('admin.users.export', ['format' => 'xlsx']) }}">Export .xlsx</a>
            <a class="button button-outline button-small" href="{{ route('admin.users.export', ['format' => 'csv']) }}">Export .csv</a>
            <a class="button button-primary button-small" href="{{ route('custom-reports.index') }}">Custom Reports</a>
        </div>
    </div>

    <div class="admin-two-col">
        <section class="panel">
            <p class="eyebrow">Single user</p>
            <h2>Add new user</h2>
            <form method="post" action="{{ route('admin.users.store') }}" class="form-stack" data-bmi-box>
                @csrf
                <div class="form-row">
                    <label>Full name<input type="text" name="name" value="{{ old('name') }}" maxlength="120" required></label>
                    <label>Father's name<input type="text" name="father_name" value="{{ old('father_name') }}" maxlength="120"></label>
                </div>
                <div class="form-row">
                    <label>Email<input type="email" name="email" value="{{ old('email') }}" maxlength="255" required></label>
                    <label>Date of birth<input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" max="{{ today()->toDateString() }}"></label>
                </div>
                <div class="form-row">
                    <label>Phone<input type="tel" name="phone" value="{{ old('phone') }}" maxlength="30" placeholder="+8801XXXXXXXXX" required></label>
                    <label>Emergency contact<input type="text" name="emergency_contact" value="{{ old('emergency_contact') }}" maxlength="120" placeholder="Name &amp; phone" required></label>
                </div>
                <div class="form-row">
                    <label>Occupation<input type="text" name="occupation" value="{{ old('occupation') }}" maxlength="100" required></label>
                    <label>City / area<input type="text" name="city" value="{{ old('city') }}" maxlength="100"></label>
                </div>
                <div class="form-row-three">
                    <label>Blood group
                        <select name="blood_group">
                            <option value="">None</option>
                            @foreach(config('roktodesk.blood_groups') as $group)
                                <option value="{{ $group }}">{{ $group }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Height (cm)<input type="number" step="0.1" min="80" max="250" name="height_cm" value="{{ old('height_cm') }}" data-bmi-height></label>
                    <label>Weight (kg)<input type="number" step="0.1" min="25" max="250" name="weight_kg" value="{{ old('weight_kg') }}" data-bmi-weight></label>
                </div>
                <div class="bmi-card" aria-live="polite">
                    <div><span class="eyebrow" style="margin-bottom:2px;">Live BMI</span><div>BMI: <strong data-bmi-value>—</strong></div></div>
                    <span class="status status-neutral" data-bmi-badge>Enter height &amp; weight</span>
                </div>
                <div class="form-row-three">
                    <label>Role
                        <select name="role" required>
                            <option value="public">Public donor</option>
                            <option value="coordinator">Coordinator</option>
                            <option value="admin">SuperAdmin</option>
                        </select>
                    </label>
                    <label>Status
                        <select name="account_status" required>
                            <option value="active">Active</option>
                            <option value="pending">Pending</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </label>
                    <label>Password (8–15)<input type="password" name="password" minlength="8" maxlength="15" required></label>
                </div>
                <div class="id-verify-box">
                    <p class="eyebrow">Identity verification</p>
                    <div class="form-row-three">
                        <label>NID No.<input type="text" name="nid_no" value="{{ old('nid_no') }}" maxlength="40"></label>
                        <label>Driving License<input type="text" name="driving_license_no" value="{{ old('driving_license_no') }}" maxlength="40"></label>
                        <label>Passport No.<input type="text" name="passport_no" value="{{ old('passport_no') }}" maxlength="40"></label>
                    </div>
                </div>
                <label class="checkbox-line"><input type="checkbox" name="donor_opt_in" value="1"> Donor opt-in enabled</label>
                <button class="button button-primary" type="submit">Create user</button>
            </form>
        </section>

        <section class="panel">
            <p class="eyebrow">Bulk Excel upload</p>
            <h2>Import users (.xlsx or .csv)</h2>
            <p class="muted">Columns: <code>name, father_name, date_of_birth, email, phone, emergency_contact, occupation, nid_no, role, account_status, blood_group, height_cm, weight_kg, city, donor_opt_in, password</code>.</p>
            <div class="form-actions" style="margin-bottom: 1rem;">
                <a class="button button-outline button-small" href="{{ route('admin.users.template', ['format' => 'xlsx']) }}">Download .xlsx template</a>
                <a class="button button-outline button-small" href="{{ route('admin.users.template', ['format' => 'csv']) }}">Download .csv template</a>
            </div>
            <form method="post" action="{{ route('admin.users.import') }}" enctype="multipart/form-data" class="form-stack">
                @csrf
                <label>Select .xlsx or .csv file<input type="file" name="file" accept=".xlsx,.csv,.txt" required></label>
                <button class="button button-primary" type="submit">Upload &amp; import users</button>
            </form>
        </section>
    </div>

    <section class="panel">
        <div class="section-heading">
            <div><p class="eyebrow">Directory</p><h2>All users ({{ $users->total() }})</h2></div>
        </div>
        <form method="get" action="{{ route('admin.users.index') }}" class="filter-form">
            <label>Search<input type="text" name="q" value="{{ $search }}" placeholder="Name, email, or city"></label>
            <label>Role
                <select name="role">
                    <option value="">All roles</option>
                    <option value="public" @selected($role === 'public')>Public</option>
                    <option value="coordinator" @selected($role === 'coordinator')>Coordinator</option>
                    <option value="admin" @selected($role === 'admin')>SuperAdmin</option>
                </select>
            </label>
            <label>Status
                <select name="status">
                    <option value="">All statuses</option>
                    <option value="active" @selected($status === 'active')>Active</option>
                    <option value="pending" @selected($status === 'pending')>Pending</option>
                    <option value="suspended" @selected($status === 'suspended')>Suspended</option>
                    <option value="rejected" @selected($status === 'rejected')>Rejected</option>
                </select>
            </label>
            <button class="button button-secondary" type="submit">Filter</button>
        </form>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">User &amp; Father</th>
                        <th scope="col">Contact &amp; City</th>
                        <th scope="col">Blood &amp; BMI</th>
                        <th scope="col">Role &amp; Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                        @php($editPayload = [
                            'update_url' => route('admin.users.update', $u),
                            'name' => $u->name,
                            'father_name' => $u->father_name,
                            'date_of_birth' => $u->date_of_birth?->toDateString(),
                            'phone' => $u->phone,
                            'emergency_contact' => $u->emergency_contact,
                            'occupation' => $u->occupation,
                            'city' => $u->city,
                            'blood_group' => $u->blood_group,
                            'height_cm' => $u->height_cm,
                            'weight_kg' => $u->weight_kg,
                            'nid_no' => $u->nid_no,
                            'driving_license_no' => $u->driving_license_no,
                            'passport_no' => $u->passport_no,
                            'role' => $u->role,
                            'account_status' => $u->account_status,
                            'donor_opt_in' => $u->donor_opt_in,
                        ])
                        <tr>
                            <td>
                                <strong>{{ $u->name }}</strong>
                                <small class="muted" style="display:block;">{{ $u->email }}</small>
                                @if($u->father_name)<small class="muted" style="display:block;">Father: {{ $u->father_name }}</small>@endif
                            </td>
                            <td>
                                <span>{{ $u->phone ?? '—' }}</span>
                                <small class="muted" style="display:block;">{{ $u->city ?? 'No city' }} · {{ $u->occupation ?? '—' }}</small>
                            </td>
                            <td>
                                @if($u->blood_group)<span class="blood-badge">{{ $u->blood_group }}</span>@else<span>—</span>@endif
                                @if($u->bmi !== null)
                                    <small class="muted" style="display:block;margin-top:4px;">BMI {{ number_format($u->bmi, 1) }} ({{ $u->bmi_category }})</small>
                                @endif
                            </td>
                            <td>
                                <span class="role-pill">{{ $u->role === 'admin' ? 'SuperAdmin' : ucfirst($u->role) }}</span>
                                <span class="status status-{{ $u->account_status === 'active' ? 'success' : ($u->account_status === 'pending' ? 'warning' : 'danger') }}">{{ ucfirst($u->account_status) }}</span>
                            </td>
                            <td>
                                <button type="button" class="button button-secondary button-small" data-edit-user='@json($editPayload)'>Edit</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No matching users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $users->links() }}</div>
    </section>

    <div class="modal-backdrop is-hidden" data-user-modal role="dialog" aria-modal="true" aria-labelledby="user-modal-title">
        <div class="modal-card">
            <div class="section-heading">
                <div><p class="eyebrow">Edit user</p><h2 id="user-modal-title" data-user-modal-title>Edit User</h2></div>
                <button type="button" class="button button-quiet button-small" data-close-modal>✕ Close</button>
            </div>
            <form method="post" action="" class="form-stack" data-user-modal-form data-bmi-box>
                @csrf
                @method('PATCH')
                <div class="form-row">
                    <label>Full name<input type="text" name="name" maxlength="120" required></label>
                    <label>Father's name<input type="text" name="father_name" maxlength="120"></label>
                </div>
                <div class="form-row-three">
                    <label>Date of birth<input type="date" name="date_of_birth" max="{{ today()->toDateString() }}"></label>
                    <label>Phone<input type="text" name="phone" maxlength="30"></label>
                    <label>City<input type="text" name="city" maxlength="100"></label>
                </div>
                <div class="form-row">
                    <label>Emergency contact<input type="text" name="emergency_contact" maxlength="120"></label>
                    <label>Occupation<input type="text" name="occupation" maxlength="100"></label>
                </div>
                <div class="form-row-three">
                    <label>Blood group
                        <select name="blood_group">
                            <option value="">—</option>
                            @foreach(config('roktodesk.blood_groups') as $group)
                                <option value="{{ $group }}">{{ $group }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Height (cm)<input type="number" step="0.1" min="80" max="250" name="height_cm" data-bmi-height></label>
                    <label>Weight (kg)<input type="number" step="0.1" min="25" max="250" name="weight_kg" data-bmi-weight></label>
                </div>
                <div class="bmi-card" aria-live="polite">
                    <div><span class="eyebrow" style="margin-bottom:2px;">Live BMI</span><div>BMI: <strong data-bmi-value>—</strong></div></div>
                    <span class="status status-neutral" data-bmi-badge>Enter height &amp; weight</span>
                </div>
                <div class="form-row-three">
                    <label>NID No.<input type="text" name="nid_no" maxlength="40"></label>
                    <label>Driving License<input type="text" name="driving_license_no" maxlength="40"></label>
                    <label>Passport No.<input type="text" name="passport_no" maxlength="40"></label>
                </div>
                <div class="form-row">
                    <label>Role
                        <select name="role" required>
                            <option value="public">Public</option>
                            <option value="coordinator">Coordinator</option>
                            <option value="admin">SuperAdmin</option>
                        </select>
                    </label>
                    <label>Status
                        <select name="account_status" required>
                            <option value="active">Active</option>
                            <option value="pending">Pending</option>
                            <option value="suspended">Suspended</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </label>
                </div>
                <label class="checkbox-line"><input type="checkbox" name="donor_opt_in" value="1"> Donor opt-in enabled</label>
                <div class="form-actions">
                    <button type="button" class="button button-quiet" data-close-modal>Cancel</button>
                    <button type="submit" class="button button-primary">Save changes</button>
                </div>
            </form>
        </div>
    </div>
@endsection
