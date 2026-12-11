@extends('layouts.app-guest')
@section('title', 'Sign in')
@section('content')
    <section class="auth-card">
        <p class="eyebrow">Welcome back</p><h1>Sign in to Hemora</h1>
        <p class="muted">Your account must be approved by an administrator before you can sign in.</p>
        @if(session('status'))<div class="notice notice-success" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="notice notice-error" role="alert">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('login') }}" class="form-stack">
            @csrf
            <label>Email address<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus></label>
            <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
            <label class="checkbox-line"><input type="checkbox" name="remember" value="1"> Keep me signed in on this device</label>
            <button class="button button-primary button-wide" type="submit">Sign in</button>
        </form>
        <p class="auth-bottom">New to Hemora? <a href="{{ route('register') }}">Apply for an account</a></p>
    </section>
@endsection
