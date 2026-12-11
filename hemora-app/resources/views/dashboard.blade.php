@extends('layouts.app')
@section('title', 'Overview')
@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">Your community, at a glance</p><h1>Good to see you, {{ Str::before(auth()->user()->name, ' ') }}.</h1><p class="muted">Availability below reflects opt-in donors and recorded donation dates. Counts are recalculated on page load and are not a medical eligibility decision.</p></div>
        @if(auth()->user()->role === 'public')<a class="button button-primary" href="{{ route('requests.create') }}">＋ Request blood</a>@endif
    </div>
    <section class="panel">
        <div class="section-heading"><div><p class="eyebrow">Availability snapshot</p><h2>Donor availability by blood group</h2></div><span class="live-pill"><span class="pulse-dot"></span>Recalculated on page load</span></div>
        <div class="table-wrap">
            <table class="availability-table">
                <caption class="sr-only">Opted-in donors with no donation date in the past {{ config('hemora.donation_interval_days') }} days, grouped by recorded blood group</caption>
                <thead><tr><th scope="col">Blood group</th><th scope="col">Date check passed*</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    @foreach($availability as $group => $count)
                        <tr><th scope="row"><span class="blood-badge">{{ $group }}</span></th><td class="count-cell">{{ $count }} <span class="muted">{{ Str::plural('donor', $count) }}</span></td><td><span class="status status-{{ $count > 5 ? 'success' : ($count > 0 ? 'warning' : 'neutral') }}"><span aria-hidden="true">{{ $count > 5 ? '✓' : ($count > 0 ? '!' : '—') }}</span>{{ $count > 5 ? 'Several opted in' : ($count > 0 ? 'Limited pool' : 'No matches recorded') }}</span></td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="footnote">*A configurable date reminder only. A blood bank or qualified clinician must confirm suitability, compatibility, and availability before any donation.</p>
    </section>
    @if(auth()->user()->role === 'public')
        <section class="panel">
            <div class="section-heading"><div><p class="eyebrow">Your activity</p><h2>Recent requests</h2></div><a class="text-link" href="{{ route('requests.index') }}">All requests →</a></div>
            @if($myRequests->isEmpty())<div class="empty-state"><span class="empty-icon">✳</span><h3>No requests yet</h3><p>Create a request when you need help coordinating a donation.</p><a class="button button-secondary" href="{{ route('requests.create') }}">Create a request</a></div>
            @else
                <ul class="request-list">@foreach($myRequests as $item)<li><a href="{{ route('requests.show', $item) }}"><span class="blood-badge">{{ $item->blood_group }}</span><span><strong>{{ $item->city }}</strong><small>Needed by {{ $item->needed_by->format('M j, Y') }} · {{ $item->units }} {{ Str::plural('unit', $item->units) }}</small></span><span class="status status-neutral">{{ Str::headline($item->status) }}</span></a></li>@endforeach</ul>
            @endif
        </section>
    @endif
    @if(auth()->user()->role === 'coordinator')
        <section class="panel panel-tint"><div class="callout-row"><div><p class="eyebrow">Coordinator workspace</p><h2>Help turn requests into real conversations.</h2><p class="muted">Review open requests, claim one to coordinate it, then use its private thread to keep everyone updated.</p></div><a class="button button-primary" href="{{ route('requests.index') }}">View requests</a></div></section>
    @endif
    @if(auth()->user()->role === 'admin')
        <section class="panel panel-tint"><div class="callout-row"><div><p class="eyebrow">Administrator workspace</p><h2>Trust starts with the review queue.</h2><p class="muted">Approve applications and blood requests, review the audit trail, and export a data copy.</p></div><a class="button button-primary" href="{{ route('admin.approvals') }}">Review approvals</a></div></section>
    @endif
@endsection
