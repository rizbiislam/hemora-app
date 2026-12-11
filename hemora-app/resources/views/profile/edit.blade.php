@extends('layouts.app')
@section('title', 'My donor profile')
@section('content')
    <div class="page-heading"><div><p class="eyebrow">Your choices matter</p><h1>My donor profile</h1><p class="muted">Update your area and donor preferences. You can opt out at any time. Donor contact details are not public.</p></div></div>
    <section class="panel form-panel">
        <form method="post" action="{{ route('profile.update') }}" class="form-stack">
            @csrf
            @method('PATCH')
            <label>Blood group<select name="blood_group" required>@foreach(config('hemora.blood_groups') as $group)<option value="{{ $group }}" @selected(old('blood_group', auth()->user()->blood_group) === $group)>{{ $group }}</option>@endforeach</select></label>
            <label>City / area<input name="city" value="{{ old('city', auth()->user()->city) }}" maxlength="100" required></label>
            <label class="checkbox-line"><input type="checkbox" name="donor_opt_in" value="1" @checked(old('donor_opt_in', auth()->user()->donor_opt_in))> I currently consent to being listed for coordinator follow-up.</label>
            <label>Temporarily unavailable until <input type="date" name="unavailable_until" min="{{ today()->toDateString() }}" max="{{ today()->addYear()->toDateString() }}" value="{{ old('unavailable_until', auth()->user()->unavailable_until?->toDateString()) }}"><small>Leave blank if you are not setting a date. This is a personal preference only.</small></label>
            <div class="form-actions"><a href="{{ route('dashboard') }}" class="button button-quiet">Cancel</a><button type="submit" class="button button-primary">Save preferences</button></div>
        </form>
    </section>
@endsection
