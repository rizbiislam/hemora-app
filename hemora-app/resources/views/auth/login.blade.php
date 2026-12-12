@extends('layouts.app-guest')
@section('title', __('app.nav.sign_in'))
@section('content')
    @php($siteName = \App\Models\SiteSetting::getValue('site_name'))
    <section class="auth-card">
        <p class="eyebrow">{{ __('app.auth.welcome_back') }}</p>
        <h1>{{ __('app.auth.sign_in_title', ['name' => $siteName]) }}</h1>
        <p class="muted">{{ __('app.auth.sign_in_sub') }}</p>
        @if(session('status'))<div class="notice notice-success" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="notice notice-error" role="alert">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('login') }}" class="form-stack">
            @csrf
            <label>{{ __('app.auth.email') }}<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus></label>
            <label>{{ __('app.auth.password') }}<input type="password" name="password" autocomplete="current-password" required></label>
            <label class="checkbox-line"><input type="checkbox" name="remember" value="1"> {{ __('app.auth.remember') }}</label>
            <button class="button button-primary button-wide" type="submit">{{ __('app.nav.sign_in') }}</button>
        </form>
        <p class="auth-bottom">{{ __('app.auth.new_to', ['name' => $siteName]) }} <a href="{{ route('register') }}">{{ __('app.auth.apply_account') }}</a></p>
    </section>
@endsection
