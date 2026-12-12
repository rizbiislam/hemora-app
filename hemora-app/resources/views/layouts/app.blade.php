<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', \App\Models\SiteSetting::getValue('site_name')) · {{ \App\Models\SiteSetting::getValue('site_name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@500;600;700&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="app-shell" data-brand-color="{{ \App\Models\SiteSetting::getValue('brand_color') }}">
    <header class="app-header">
        <a class="brand" href="{{ route('dashboard') }}">@include('partials.brand-mark')</a>
        <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-label="Toggle navigation">{{ __('app.nav.menu') }}</button>
        <nav class="app-nav" data-app-nav aria-label="Main navigation">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'is-active' : '' }}">{{ __('app.nav.overview') }}</a>
            <a href="{{ route('requests.index') }}" class="{{ request()->routeIs('requests.*') ? 'is-active' : '' }}">{{ __('app.nav.requests') }}</a>
            <a href="{{ route('chats.index') }}" class="{{ request()->routeIs('chats.*') ? 'is-active' : '' }}">{{ __('app.nav.direct_chat') }}</a>
            <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'is-active' : '' }}">{{ __('app.nav.safety') }}</a>
            <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? 'is-active' : '' }}">{{ __('app.nav.my_profile') }}</a>
            @if(in_array(auth()->user()->role, ['coordinator', 'admin'], true))
                <a href="{{ route('donors.index') }}" class="{{ request()->routeIs('donors.*') ? 'is-active' : '' }}">{{ __('app.nav.donors') }}</a>
                <a href="{{ route('custom-reports.index') }}" class="{{ request()->routeIs('custom-reports.*') ? 'is-active' : '' }}">{{ __('app.nav.custom_reports') }}</a>
            @endif
            @if(auth()->user()->role === 'admin')
                <a href="{{ route('admin.approvals') }}" class="{{ request()->routeIs('admin.approvals') ? 'is-active' : '' }}">{{ __('app.nav.approvals') }}</a>
                <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">{{ __('app.nav.users_excel') }}</a>
                <a href="{{ route('admin.settings') }}" class="{{ request()->routeIs('admin.settings') ? 'is-active' : '' }}">{{ __('app.nav.superadmin') }}</a>
                <a href="{{ route('admin.audit') }}" class="{{ request()->routeIs('admin.audit') ? 'is-active' : '' }}">{{ __('app.nav.audit') }}</a>
            @endif
        </nav>
        <div class="account-menu">
            @include('partials.header-tools')
            <a href="{{ route('profile.edit') }}" class="user-chip" title="View or edit profile">
                <span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                <span>{{ auth()->user()->name }}<small>{{ auth()->user()->role === 'admin' ? __('app.nav.superadmin') : ucfirst(auth()->user()->role) }}</small></span>
            </a>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="button button-quiet" type="submit">{{ __('app.nav.sign_out') }}</button></form>
        </div>
    </header>
    <main class="app-main">
        @if(session('status'))<div class="notice notice-success" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="notice notice-error" role="alert"><strong>Please check the form:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </main>
    <footer class="app-footer">
        <span>{{ \App\Models\SiteSetting::getValue('site_name') }} · <span lang="bn">{{ \App\Models\SiteSetting::getValue('site_slogan_bn') }}</span></span>
        <span class="dev-footprint">{{ \App\Models\SiteSetting::getValue('dev_footprint') }}</span>
    </footer>
    @include('partials.voice-assistant')
    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
