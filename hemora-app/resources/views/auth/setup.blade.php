@extends('layouts.app-guest')
@section('title', 'Initial administrator setup')
@section('content')
    <section class="auth-card auth-card-wide">
        <p class="eyebrow">One-time setup</p><h1>Create the first administrator</h1>
        <p class="muted">This setup is available only until an administrator exists. Keep the setup key private and remove it from the server configuration when finished.</p>
        @if($errors->any())<div class="notice notice-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="post" action="{{ route('setup') }}" class="form-stack">
            @csrf
            <label>One-time setup key<input type="password" name="setup_key" autocomplete="off" required></label>
            <label>Administrator name<input name="name" maxlength="120" required></label>
            <label>Email address<input type="email" name="email" autocomplete="email" required></label>
            <label>Password<input type="password" name="password" minlength="15" maxlength="72" autocomplete="new-password" required><small>Use at least 15 characters; passwords are limited to 72 bytes.</small></label>
            <label>Confirm password<input type="password" name="password_confirmation" minlength="15" maxlength="72" autocomplete="new-password" required></label>
            <button class="button button-primary button-wide" type="submit">Create administrator</button>
        </form>
    </section>
@endsection
