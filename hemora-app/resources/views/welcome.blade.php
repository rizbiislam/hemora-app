<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ \App\Models\SiteSetting::getValue('site_name') }} helps communities coordinate blood donation requests with privacy, biometric readiness, and clear availability.">
    <title>{{ \App\Models\SiteSetting::getValue('site_name') }} — {{ \App\Models\SiteSetting::getValue('site_slogan_bn') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@500;600;700&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="landing" data-brand-color="{{ \App\Models\SiteSetting::getValue('brand_color') }}">
    @php($siteName = \App\Models\SiteSetting::getValue('site_name'))
    <header class="landing-header">
        <a class="brand" href="{{ route('home') }}">@include('partials.brand-mark')</a>
        <nav aria-label="Main navigation">
            <a href="#how-it-works">{{ __('app.nav.how_it_works') }}</a>
            @include('partials.header-tools')
            <a class="button button-outline" href="{{ route('login') }}">{{ __('app.nav.sign_in') }}</a>
        </nav>
    </header>
    <main>
        <section class="hero wrap">
            <div class="hero-copy">
                <p class="eyebrow"><span class="pulse-dot"></span> {{ \App\Models\SiteSetting::getValue('site_slogan_en') }}</p>
                <h1>{{ __('app.landing.hero_title_1') }}<br><em>{{ __('app.landing.hero_title_2') }}</em></h1>
                <p class="bangla-slogan" lang="bn">{{ \App\Models\SiteSetting::getValue('site_slogan_bn') }}</p>
                <p class="hero-lede">{{ __('app.landing.hero_lede') }}</p>
                <div class="hero-actions">
                    <a class="button button-primary" href="{{ route('register') }}">{{ __('app.landing.join_donor') }} <span aria-hidden="true">→</span></a>
                    <a class="text-link" href="#how-it-works">{{ __('app.landing.see_how', ['name' => $siteName]) }}</a>
                </div>
                <p class="micro-note">{{ __('app.landing.micro_note', ['name' => $siteName]) }}</p>
            </div>
            <div class="hero-art" aria-label="Illustration of community members connected through a shared blood donation network" role="img">
                <div class="orbit orbit-one"></div><div class="orbit orbit-two"></div>
                <div class="orbit-core"><span class="drop-shape"><img src="{{ asset('images/roktodesk-logo.svg') }}" alt="" width="48" height="48"></span><strong>{{ $siteName }}</strong><small lang="bn">একসাথে প্রাণ বাঁচাই</small></div>
                <span class="orbit-node node-a">A+</span><span class="orbit-node node-b">O−</span>
                <span class="orbit-node node-c">B+</span><span class="orbit-node node-d">AB−</span>
                <span class="spark spark-a">✚</span><span class="spark spark-b">✚</span>
            </div>
        </section>
        <section class="steps-section" id="how-it-works">
            <div class="wrap">
                <p class="eyebrow">{{ __('app.landing.simple_eyebrow') }}</p>
                <h2>{{ __('app.landing.simple_title') }}</h2>
                <div class="step-grid">
                    <article class="step-card"><span class="step-number">{{ __('app.landing.step1_eyebrow') }}</span><h3>{{ __('app.landing.step1_title') }}</h3><p>{{ __('app.landing.step1_desc') }}</p></article>
                    <article class="step-card"><span class="step-number">{{ __('app.landing.step2_eyebrow') }}</span><h3>{{ __('app.landing.step2_title') }}</h3><p>{{ __('app.landing.step2_desc') }}</p></article>
                    <article class="step-card"><span class="step-number">{{ __('app.landing.step3_eyebrow') }}</span><h3>{{ __('app.landing.step3_title') }}</h3><p>{{ __('app.landing.step3_desc') }}</p></article>
                </div>
            </div>
        </section>
        <section class="closing wrap">
            <div><p class="eyebrow">{{ __('app.landing.closing_eyebrow') }}</p><h2>{{ __('app.landing.closing_title') }}</h2></div>
            <a class="button button-primary" href="{{ route('register') }}">{{ __('app.landing.create_account') }} <span aria-hidden="true">→</span></a>
        </section>
    </main>
    <footer class="landing-footer wrap">
        <a class="brand brand-small" href="{{ route('home') }}">@include('partials.brand-mark')</a>
        <p lang="bn">{{ \App\Models\SiteSetting::getValue('site_slogan_bn') }}</p>
        <span class="dev-footprint">{{ \App\Models\SiteSetting::getValue('dev_footprint') }}</span>
    </footer>
    @include('partials.voice-assistant')
    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
