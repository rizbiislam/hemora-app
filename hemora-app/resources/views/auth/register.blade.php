@extends('layouts.app-guest')
@section('title', __('app.auth.apply_account'))
@section('content')
    <section class="auth-card auth-card-wide">
        <p class="eyebrow">{{ __('app.auth.join_community') }}</p>
        <h1>{{ __('app.auth.apply_account') }}</h1>
        <p class="muted">{{ __('app.auth.apply_sub') }}</p>
        @if($errors->any())<div class="notice notice-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="post" action="{{ route('register') }}" class="form-stack" data-bmi-box>
            @csrf
            <div class="form-row">
                <label>{{ __('app.auth.full_name') }}<input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required></label>
                <label>{{ __('app.auth.father_name') }}<input name="father_name" value="{{ old('father_name') }}" maxlength="120"></label>
            </div>
            <div class="form-row">
                <label>{{ __('app.auth.email') }}<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
                <label>{{ __('app.auth.dob') }}<input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" max="{{ today()->subYears(16)->toDateString() }}"></label>
            </div>
            <div class="form-row">
                <label>{{ __('app.auth.phone') }}<input type="tel" name="phone" value="{{ old('phone') }}" maxlength="30" placeholder="+8801XXXXXXXXX" required></label>
                <label>{{ __('app.auth.emergency_contact') }}<input name="emergency_contact" value="{{ old('emergency_contact') }}" maxlength="120" required></label>
            </div>
            <div class="form-row">
                <label>{{ __('app.auth.occupation') }}<input name="occupation" value="{{ old('occupation') }}" maxlength="100" required></label>
                <label>{{ __('app.auth.city') }}<input name="city" value="{{ old('city') }}" maxlength="100" required></label>
            </div>
            <div class="form-row">
                <label>{{ __('app.auth.apply_as') }}
                    <select name="requested_role" required>
                        <option value="public" @selected(old('requested_role', 'public') === 'public')>{{ __('app.auth.role_public') }}</option>
                        <option value="coordinator" @selected(old('requested_role') === 'coordinator')>{{ __('app.auth.role_coordinator') }}</option>
                    </select>
                </label>
                <label>{{ __('app.auth.blood_group') }}
                    <select name="blood_group">
                        <option value="">{{ __('app.auth.choose_blood') }}</option>
                        @foreach(config('roktodesk.blood_groups') as $group)
                            <option value="{{ $group }}" @selected(old('blood_group') === $group)>{{ $group }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <div class="form-row">
                <label>{{ __('app.auth.height_cm') }}<input type="number" step="0.1" min="80" max="250" name="height_cm" value="{{ old('height_cm') }}" placeholder="e.g. 170" data-bmi-height></label>
                <label>{{ __('app.auth.weight_kg') }}<input type="number" step="0.1" min="25" max="250" name="weight_kg" value="{{ old('weight_kg') }}" placeholder="e.g. 65" data-bmi-weight></label>
            </div>

            <div class="bmi-card" aria-live="polite">
                <div>
                    <span class="eyebrow" style="margin-bottom:2px;">{{ __('app.auth.live_bmi') }}</span>
                    <div>BMI: <strong data-bmi-value>—</strong></div>
                </div>
                <span class="status status-neutral" data-bmi-badge>—</span>
            </div>

            <div class="id-verify-box">
                <p class="eyebrow">Identity verification ({{ \App\Models\SiteSetting::getBool('require_id_verification') ? 'at least 1 required' : 'optional' }})</p>
                <div class="form-row-three">
                    <label>NID No.<input name="nid_no" value="{{ old('nid_no') }}" maxlength="40"></label>
                    <label>Driving License No.<input name="driving_license_no" value="{{ old('driving_license_no') }}" maxlength="40"></label>
                    <label>Passport No.<input name="passport_no" value="{{ old('passport_no') }}" maxlength="40"></label>
                </div>
            </div>

            <div class="form-row">
                <label>{{ __('app.auth.password') }}<input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="15" required><small>{{ __('app.auth.password_hint') }}</small></label>
                <label>{{ __('app.auth.confirm_password') }}<input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" maxlength="15" required></label>
            </div>

            <label class="checkbox-line"><input type="checkbox" name="donor_opt_in" value="1" @checked(old('donor_opt_in'))> {{ __('app.auth.donor_consent') }}</label>
            <button class="button button-primary button-wide" type="submit">{{ __('app.auth.send_application') }}</button>
        </form>
        <p class="auth-bottom">{{ __('app.auth.already_approved') }} <a href="{{ route('login') }}">{{ __('app.nav.sign_in') }}</a></p>
    </section>
@endsection
