@extends('layouts.app-guest')
@section('title', 'Apply for an account')
@section('content')
    <section class="auth-card auth-card-wide">
        <p class="eyebrow">Join the community</p><h1>Apply for an account</h1>
        <p class="muted">All applications need administrator approval. Donor contact details are never shown to the public.</p>
        @if($errors->any())<div class="notice notice-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="post" action="{{ route('register') }}" class="form-stack">
            @csrf
            <label>Full name<input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required></label>
            <label>Email address<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
            <div class="form-row">
                <label>Apply as<select name="requested_role" required><option value="public" @selected(old('requested_role', 'public') === 'public')>Public donor / requester</option><option value="coordinator" @selected(old('requested_role') === 'coordinator')>Coordinator</option></select></label>
                <label>Blood group<select name="blood_group"><option value="">Choose if you want to donate</option>@foreach(config('hemora.blood_groups') as $group)<option value="{{ $group }}" @selected(old('blood_group') === $group)>{{ $group }}</option>@endforeach</select></label>
            </div>
            <label>City / area<input name="city" value="{{ old('city') }}" maxlength="100" required></label>
            <label>Password<input type="password" name="password" autocomplete="new-password" minlength="15" maxlength="72" required><small>Use at least 15 characters; passwords are limited to 72 bytes.</small></label>
            <label>Confirm password<input type="password" name="password_confirmation" autocomplete="new-password" minlength="15" maxlength="72" required></label>
            <label class="checkbox-line"><input type="checkbox" name="donor_opt_in" value="1" @checked(old('donor_opt_in'))> I want to be considered as a donor. I understand this only records my preference; medical eligibility must be confirmed by qualified staff.</label>
            <button class="button button-primary button-wide" type="submit">Send application</button>
        </form>
        <p class="auth-bottom">Already approved? <a href="{{ route('login') }}">Sign in</a></p>
    </section>
@endsection
