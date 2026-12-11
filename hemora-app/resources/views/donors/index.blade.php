@extends('layouts.app')
@section('title', 'Donor directory')
@section('content')
    <div class="page-heading"><div><p class="eyebrow">Coordinator-only directory</p><h1>Donor directory</h1><p class="muted">Only approved, opted-in donor profiles appear here. Confirm current willingness and medical suitability directly through your authorized process.</p></div></div>
    <section class="panel">
        <form method="get" action="{{ route('donors.index') }}" class="filter-form">
            <label>Blood group<select name="blood_group"><option value="">All groups</option>@foreach(config('hemora.blood_groups') as $group)<option value="{{ $group }}" @selected(request('blood_group') === $group)>{{ $group }}</option>@endforeach</select></label>
            <label>City / area<input name="city" value="{{ request('city') }}" maxlength="100"></label>
            <button class="button button-secondary" type="submit">Filter donors</button>
        </form>
        <div class="table-wrap"><table class="data-table"><caption class="sr-only">Private donor directory for approved coordinators</caption><thead><tr><th scope="col">Donor</th><th scope="col">Blood group</th><th scope="col">Area</th><th scope="col">Last recorded donation</th><th scope="col">Date interval</th><th scope="col">Record donation</th></tr></thead><tbody>
            @forelse($donors as $donor)
                @php($cutoff = today()->subDays(config('hemora.donation_interval_days')))
                @php($isIntervalPassed = ! $donor->last_donation_date || $donor->last_donation_date->lte($cutoff))
                @php($daysRemaining = $isIntervalPassed ? 0 : $donor->last_donation_date->addDays(config('hemora.donation_interval_days'))->diffInDays(today()))
                <tr><td>{{ $donor->name }}</td><td><span class="blood-badge">{{ $donor->blood_group ?? '—' }}</span></td><td>{{ $donor->city ?? '—' }}</td><td>{{ $donor->last_donation_date?->format('M j, Y') ?? 'Not recorded' }}</td><td><span class="status status-{{ $isIntervalPassed ? 'success' : 'warning' }}">{{ $isIntervalPassed ? 'Date interval passed' : 'Wait '.$daysRemaining.' '.Str::plural('day', $daysRemaining) }}</span></td><td><form method="post" action="{{ route('donations.store', $donor) }}" class="inline-form">@csrf<label class="sr-only" for="donated-{{ $donor->id }}">Donation date for {{ $donor->name }}</label><input id="donated-{{ $donor->id }}" type="date" name="donated_on" max="{{ today()->toDateString() }}" required><button class="button button-small button-secondary" type="submit">Save date</button></form></td></tr>
            @empty<tr><td colspan="6"><div class="empty-state compact"><h3>No donors found</h3><p>Try changing the filters. Donors must be approved and opted in to be listed.</p></div></td></tr>@endforelse
        </tbody></table></div>
        <div class="pagination">{{ $donors->links() }}</div>
    </section>
@endsection
