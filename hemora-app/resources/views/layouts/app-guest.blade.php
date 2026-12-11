<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Welcome') · Hemora</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="guest-shell">
    <header class="guest-header"><a class="brand" href="{{ route('home') }}"><span class="brand-mark" aria-hidden="true">H</span><span>hemora</span></a><a href="{{ route('home') }}" class="text-link">Back to home</a></header>
    <main class="guest-main">@yield('content')</main>
    <footer class="guest-footer">Private by default. Human by design.</footer>
</body>
</html>
