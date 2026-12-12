@extends('layouts.app')
@section('title', 'SuperAdmin Portal & Settings')
@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">SuperAdmin Control Center</p>
            <h1>Platform Settings, Branding &amp; Access</h1>
            <p class="muted">Manage platform name, slogans, AeroTech developer footprint, donation intervals, rate limits, and registration policies from one place.</p>
        </div>
        <div class="form-actions">
            <a class="button button-secondary button-small" href="{{ route('admin.backup') }}">Download JSON Backup</a>
            <a class="button button-outline button-small" href="{{ route('custom-reports.index') }}">Custom Reports</a>
        </div>
    </div>

    <section class="kpi-grid" aria-label="SuperAdmin quick links">
        <a class="kpi-card kpi-link" href="{{ route('admin.approvals') }}">
            <span class="eyebrow">Queue</span>
            <strong>Approvals →</strong>
            <small>Review pending users &amp; requests</small>
        </a>
        <a class="kpi-card kpi-link" href="{{ route('admin.users.index') }}">
            <span class="eyebrow">Directory</span>
            <strong>Users &amp; Excel →</strong>
            <small>Create, edit, import &amp; export</small>
        </a>
        <a class="kpi-card kpi-link" href="{{ route('custom-reports.index') }}">
            <span class="eyebrow">Analytics</span>
            <strong>Custom Reports →</strong>
            <small>Build .xlsx, .csv &amp; PDF reports</small>
        </a>
        <a class="kpi-card kpi-link" href="{{ route('admin.audit') }}">
            <span class="eyebrow">Security</span>
            <strong>Audit Log →</strong>
            <small>Track every system action</small>
        </a>
    </section>

    <section class="panel form-panel">
        <form method="post" action="{{ route('admin.settings.update') }}" class="form-stack">
            @csrf
            @method('PUT')
            <div class="form-row">
                <label>Application name
                    <input type="text" name="site_name" value="{{ old('site_name', $settings['site_name']) }}" maxlength="60" required>
                </label>
                <label>Developer footprint (Footer credit)
                    <input type="text" name="dev_footprint" value="{{ old('dev_footprint', $settings['dev_footprint']) }}" maxlength="100" placeholder="Powered by AeroTech" required>
                </label>
            </div>

            <div class="form-row">
                <label>Bangla slogan
                    <input type="text" name="site_slogan_bn" value="{{ old('site_slogan_bn', $settings['site_slogan_bn']) }}" maxlength="200" required>
                </label>
                <label>English tagline
                    <input type="text" name="site_slogan_en" value="{{ old('site_slogan_en', $settings['site_slogan_en']) }}" maxlength="200" required>
                </label>
            </div>

            <div class="form-row-three">
                <label>Donation interval (days)
                    <input type="number" name="donation_interval_days" min="30" max="365" value="{{ old('donation_interval_days', $settings['donation_interval_days']) }}" required>
                </label>
                <label>Direct chat auto-delete (days)
                    <input type="number" name="chat_retention_days" min="1" max="30" value="{{ old('chat_retention_days', $settings['chat_retention_days']) }}" required>
                </label>
                <label>Primary brand accent
                    <input type="color" name="brand_color" value="{{ old('brand_color', $settings['brand_color']) }}">
                </label>
            </div>

            <div class="form-row">
                <label>Login attempts per minute
                    <input type="number" name="rate_limit_login_per_min" min="2" max="60" value="{{ old('rate_limit_login_per_min', $settings['rate_limit_login_per_min']) }}" required>
                </label>
                <label>Registrations per minute
                    <input type="number" name="rate_limit_register_per_min" min="1" max="30" value="{{ old('rate_limit_register_per_min', $settings['rate_limit_register_per_min']) }}" required>
                </label>
            </div>

            <div class="form-row">
                <label>Chat messages per minute limit
                    <input type="number" name="rate_limit_chat_per_min" min="3" max="120" value="{{ old('rate_limit_chat_per_min', $settings['rate_limit_chat_per_min']) }}" required>
                </label>
                <label>Safety reports per minute limit
                    <input type="number" name="rate_limit_report_per_min" min="1" max="30" value="{{ old('rate_limit_report_per_min', $settings['rate_limit_report_per_min']) }}" required>
                </label>
            </div>

            <label class="checkbox-line">
                <input type="checkbox" name="allow_public_registration" value="1" @checked($settings['allow_public_registration'] === '1')>
                Allow public registration form (uncheck if only SuperAdmin should add users via Dashboard / Excel)
            </label>

            <label class="checkbox-line">
                <input type="checkbox" name="require_id_verification" value="1" @checked($settings['require_id_verification'] === '1')>
                Require at least one ID number (NID / Driving License / Passport) on registration &amp; import
            </label>

            <div class="form-actions">
                <button class="button button-primary" type="submit">Save SuperAdmin settings</button>
            </div>
        </form>
    </section>
@endsection
