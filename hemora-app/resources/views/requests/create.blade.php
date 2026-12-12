@extends('layouts.app')
@section('title', 'New blood request')
@section('content')
    <div class="page-heading"><div><p class="eyebrow">A request for coordination</p><h1>Tell us what is needed.</h1><p class="muted">An administrator reviews requests before they are shown to coordinators. Do not enter patient names or other unnecessary medical details.</p></div></div>
    @if($errors->any())<div class="notice notice-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="panel form-panel">
        <form method="post" action="{{ route('requests.store') }}" class="form-stack">
            @csrf
            <div class="form-row">
                <label>Blood group needed<select name="blood_group" required><option value="">Select a group</option>@foreach(config('roktodesk.blood_groups') as $group)<option value="{{ $group }}" @selected(old('blood_group') === $group)>{{ $group }}</option>@endforeach</select></label>
                <label>Units requested<input type="number" name="units" min="1" max="20" value="{{ old('units', 1) }}" required></label>
            </div>
            <div class="form-row">
                <label>Urgency<select name="urgency" required><option value="routine">Routine</option><option value="urgent" @selected(old('urgency') === 'urgent')>Urgent</option><option value="emergency" @selected(old('urgency') === 'emergency')>Emergency</option></select><small>Emergency? Contact your local emergency service or blood bank now; RoktoDesk is not an emergency dispatch service.</small></label>
                <label>Needed by<input type="date" name="needed_by" min="{{ today()->toDateString() }}" value="{{ old('needed_by') }}" required></label>
            </div>
            <label>City / area<input name="city" maxlength="100" value="{{ old('city', auth()->user()->city) }}" required></label>
            <div class="form-actions"><a class="button button-quiet" href="{{ route('dashboard') }}">Cancel</a><button class="button button-primary" type="submit">Submit for review</button></div>
        </form>
    </section>
@endsection
