@extends('layouts.app')
@section('title', __('app.profile.title'))
@section('content')
    @php($user = auth()->user())
    <div class="page-heading">
        <div>
            <p class="eyebrow">{{ __('app.profile.eyebrow') }}</p>
            <h1>{{ __('app.profile.title') }}</h1>
            <p class="muted">{{ __('app.profile.sub') }}</p>
        </div>
    </div>

    <section class="panel form-panel">
        <form method="post" action="{{ route('profile.update') }}" class="form-stack" data-bmi-box>
            @csrf
            @method('PATCH')

            <div class="form-row">
                <label>{{ __('app.auth.full_name') }}<input name="name" value="{{ old('name', $user->name) }}" maxlength="120" required></label>
                <label>{{ __('app.auth.father_name') }}<input name="father_name" value="{{ old('father_name', $user->father_name) }}" maxlength="120"></label>
            </div>

            <div class="form-row">
                <label>{{ __('app.auth.dob') }}
                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $user->date_of_birth?->toDateString()) }}" max="{{ today()->toDateString() }}">
                    @if($user->age !== null)<small>Age: {{ $user->age }} years</small>@endif
                </label>
                <label>{{ __('app.auth.city') }}<input name="city" value="{{ old('city', $user->city) }}" maxlength="100" required></label>
            </div>

            <div class="form-row-three">
                <label>{{ __('app.auth.phone') }}<input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30"></label>
                <label>{{ __('app.auth.emergency_contact') }}<input name="emergency_contact" value="{{ old('emergency_contact', $user->emergency_contact) }}" maxlength="120"></label>
                <label>{{ __('app.auth.occupation') }}<input name="occupation" value="{{ old('occupation', $user->occupation) }}" maxlength="100"></label>
            </div>

            <div class="form-row-three">
                <label>{{ __('app.auth.blood_group') }}
                    <select name="blood_group" {{ $user->role === 'public' ? 'required' : '' }}>
                        @if($user->role !== 'public')<option value="">None</option>@endif
                        @foreach(config('roktodesk.blood_groups') as $group)
                            <option value="{{ $group }}" @selected(old('blood_group', $user->blood_group) === $group)>{{ $group }}</option>
                        @endforeach
                    </select>
                </label>
                <label>{{ __('app.auth.height_cm') }}<input type="number" step="0.1" min="80" max="250" name="height_cm" value="{{ old('height_cm', $user->height_cm) }}" placeholder="e.g. 170" data-bmi-height></label>
                <label>{{ __('app.auth.weight_kg') }}<input type="number" step="0.1" min="25" max="250" name="weight_kg" value="{{ old('weight_kg', $user->weight_kg) }}" placeholder="e.g. 65" data-bmi-weight></label>
            </div>

            <div class="bmi-card" aria-live="polite">
                <div>
                    <span class="eyebrow" style="margin-bottom:2px;">{{ __('app.profile.calculated_bmi') }}</span>
                    <div>BMI: <strong data-bmi-value>{{ $user->bmi !== null ? number_format($user->bmi, 1) : '—' }}</strong></div>
                </div>
                <span class="status status-neutral" data-bmi-badge>{{ $user->bmi_category ?? '—' }}</span>
            </div>

            @if($user->role === 'public')
                <label class="checkbox-line">
                    <input type="checkbox" name="donor_opt_in" value="1" @checked(old('donor_opt_in', $user->donor_opt_in))>
                    {{ __('app.profile.consent_label') }}
                </label>
                <label>{{ __('app.profile.unavailable_until') }}
                    <input type="date" name="unavailable_until" min="{{ today()->toDateString() }}" max="{{ today()->addYear()->toDateString() }}" value="{{ old('unavailable_until', $user->unavailable_until?->toDateString()) }}">
                    <small>{{ __('app.profile.unavailable_hint') }}</small>
                </label>
            @endif

            <div class="form-actions">
                <a href="{{ route('dashboard') }}" class="button button-quiet">{{ __('app.profile.cancel') }}</a>
                <button type="submit" class="button button-primary">{{ __('app.profile.save') }}</button>
            </div>
        </form>
    </section>
@endsection
