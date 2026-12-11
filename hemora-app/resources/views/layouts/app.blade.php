<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Hemora') · Hemora</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="app-shell">
    <header class="app-header">
        <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark" aria-hidden="true">H</span><span>hemora</span></a>
        <nav class="app-nav" aria-label="Main navigation">
            <a href="{{ route('dashboard') }}">Overview</a>
            <a href="{{ route('requests.index') }}">Requests</a>
            @if(auth()->user()->role === 'public')
                <a href="{{ route('profile.edit') }}">My profile</a>
            @endif
            @if(in_array(auth()->user()->role, ['coordinator', 'admin'], true))
                <a href="{{ route('donors.index') }}">Donors</a>
            @endif
            @if(auth()->user()->role === 'admin')
                <a href="{{ route('admin.approvals') }}">Approvals</a>
                <a href="{{ route('admin.audit') }}">Audit</a>
                <a href="{{ route('admin.backup') }}">Export</a>
            @endif
        </nav>
        <div class="account-menu">
            <span class="user-chip"><span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span><span>{{ auth()->user()->name }}<small>{{ ucfirst(auth()->user()->role) }}</small></span></span>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="button button-quiet" type="submit">Sign out</button></form>
        </div>
    </header>
    <main class="app-main">
        @if(session('status'))<div class="notice notice-success" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="notice notice-error" role="alert"><strong>Please check the form:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </main>
    <footer class="app-footer"><span>Hemora · A community coordination tool</span><span>Donation suitability is determined by qualified professionals.</span></footer>
</body>
</html>
