@extends('layouts.app-guest')
@section('title', 'Too many requests')
@section('content')
    <section class="auth-card">
        <p class="eyebrow">Rate limit protection</p>
        <h1>Please slow down for a moment.</h1>
        <p class="muted">To protect community accounts and prevent spam, RoktoDesk temporarily paused requests from your session.</p>
        @if(isset($exception) && $exception->getHeaders()['Retry-After'] ?? false)
            <div class="notice notice-warning" role="status">
                Try again in about <strong>{{ $exception->getHeaders()['Retry-After'] }}</strong> seconds.
            </div>
        @endif
        <div class="form-actions">
            <a class="button button-primary" href="{{ url()->previous(route('home')) }}">Go back</a>
            <a class="button button-secondary" href="{{ route('home') }}">Home</a>
        </div>
    </section>
@endsection
