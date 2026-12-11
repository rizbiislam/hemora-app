<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Hemora helps communities coordinate blood donation requests with privacy and clear availability.">
    <title>Hemora — Neighbours helping neighbours</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="landing">
    <header class="landing-header">
        <a class="brand" href="{{ route('home') }}"><span class="brand-mark" aria-hidden="true">H</span><span>hemora</span></a>
        <nav aria-label="Main navigation">
            <a href="#how-it-works">How it works</a>
            <a class="button button-outline" href="{{ route('login') }}">Sign in</a>
        </nav>
    </header>
    <main>
        <section class="hero wrap">
            <div class="hero-copy">
                <p class="eyebrow"><span class="pulse-dot"></span> Community-powered donation coordination</p>
                <h1>When it matters,<br><em>make the next step clear.</em></h1>
                <p class="hero-lede">A calmer way to connect blood requests with willing, recently available donors—with privacy and people at the centre.</p>
                <div class="hero-actions">
                    <a class="button button-primary" href="{{ route('register') }}">Join the community <span aria-hidden="true">→</span></a>
                    <a class="text-link" href="#how-it-works">See how Hemora works</a>
                </div>
                <p class="micro-note">Hemora supports coordination. Donation suitability is confirmed by qualified blood-bank staff.</p>
            </div>
            <div class="hero-art" aria-label="Illustration of community members connected through a shared donation network" role="img">
                <div class="orbit orbit-one"></div><div class="orbit orbit-two"></div>
                <div class="orbit-core"><span class="drop-shape">H</span><strong>One community</strong><small>ready to help</small></div>
                <span class="orbit-node node-a">A+</span><span class="orbit-node node-b">O−</span>
                <span class="orbit-node node-c">B+</span><span class="orbit-node node-d">AB−</span>
                <span class="spark spark-a">✳</span><span class="spark spark-b">✳</span>
            </div>
        </section>
        <section class="steps-section" id="how-it-works">
            <div class="wrap">
                <p class="eyebrow">Simple by design</p>
                <h2>Every connection starts with trust.</h2>
                <div class="step-grid">
                    <article class="step-card"><span class="step-number">01</span><h3>People apply</h3><p>Donors and coordinators create an account. An administrator reviews each application before access is enabled.</p></article>
                    <article class="step-card"><span class="step-number">02</span><h3>Availability stays current</h3><p>Donation dates and opt-in status shape the dashboard—so a registered donor is never mistaken for a ready donor.</p></article>
                    <article class="step-card"><span class="step-number">03</span><h3>Teams coordinate</h3><p>Requests, clear status updates, and private conversations help approved coordinators follow through.</p></article>
                </div>
            </div>
        </section>
        <section class="closing wrap">
            <div><p class="eyebrow">A thoughtful start</p><h2>Help your community show up for one another.</h2></div>
            <a class="button button-light" href="{{ route('register') }}">Create an account <span aria-hidden="true">→</span></a>
        </section>
    </main>
    <footer class="landing-footer wrap"><a class="brand brand-small" href="{{ route('home') }}"><span class="brand-mark" aria-hidden="true">H</span><span>hemora</span></a><p>Private by default. Human by design.</p><span>© {{ date('Y') }} Hemora</span></footer>
</body>
</html>
