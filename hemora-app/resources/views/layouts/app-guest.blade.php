<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Welcome') · {{ \App\Models\SiteSetting::getValue('site_name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@500;600;700&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="guest-shell" data-brand-color="{{ \App\Models\SiteSetting::getValue('brand_color') }}">
    <header class="guest-header">
        <a class="brand" href="{{ route('home') }}">@include('partials.brand-mark')</a>
        <div class="header-tools">
            @include('partials.header-tools')
            <a href="{{ route('home') }}" class="text-link">{{ __('app.nav.back_home') }}</a>
        </div>
    </header>
    <main class="guest-main">@yield('content')</main>
    <footer class="guest-footer">
        <span lang="bn">{{ \App\Models\SiteSetting::getValue('site_slogan_bn') }}</span>
        <span class="dev-footprint">{{ \App\Models\SiteSetting::getValue('dev_footprint') }}</span>
    </footer>
    @include('partials.voice-assistant')
    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
