@extends('layouts.app')
@section('title', 'Review applications')
@section('content')
    <div class="page-heading"><div><p class="eyebrow">Administrator workspace</p><h1>Review queue</h1><p class="muted">Every approval and rejection is recorded in the audit history.</p></div></div>
    <section class="panel"><div class="section-heading"><div><p class="eyebrow">People</p><h2>Account applications</h2></div><span class="status status-warning">{{ $pendingUsers->total() }} pending</span></div>
        @forelse($pendingUsers as $applicant)
            <article class="approval-card"><div class="approval-person"><span class="avatar avatar-large">{{ mb_substr($applicant->name, 0, 1) }}</span><div><h3>{{ $applicant->name }}</h3><p>{{ $applicant->email }} · {{ $applicant->city ?? 'No area provided' }}</p><p class="micro-note">@if($applicant->father_name)Father: {{ $applicant->father_name }} · @endif @if($applicant->age !== null)Age: {{ $applicant->age }} · @endif @if($applicant->bmi !== null)BMI: {{ number_format($applicant->bmi, 1) }} ({{ $applicant->bmi_category }}) · @endif Phone: {{ $applicant->phone ?? '—' }} · Emergency: {{ $applicant->emergency_contact ?? '—' }} · Occupation: {{ $applicant->occupation ?? '—' }} · IDs: {{ collect([$applicant->nid_no ? 'NID '.$applicant->nid_no : null, $applicant->driving_license_no ? 'DL '.$applicant->driving_license_no : null, $applicant->passport_no ? 'Passport '.$applicant->passport_no : null])->filter()->implode(' / ') ?: 'None' }}</p><span class="status status-neutral">Requested: {{ ucfirst($applicant->requested_role) }}{{ $applicant->blood_group ? ' · '.$applicant->blood_group : '' }}</span></div></div><div class="approval-actions"><form method="post" action="{{ route('admin.users.approve', $applicant) }}">@csrf<button class="button button-primary button-small" type="submit">Approve</button></form><form method="post" action="{{ route('admin.users.reject', $applicant) }}">@csrf<button class="button button-danger-outline button-small" type="submit">Reject</button></form></div></article>
        @empty<div class="empty-state compact"><h3>All caught up</h3><p>There are no pending account applications.</p></div>@endforelse
        <div class="pagination">{{ $pendingUsers->links() }}</div>
    </section>
    <section class="panel"><div class="section-heading"><div><p class="eyebrow">Requests</p><h2>Blood requests awaiting review</h2></div></div>
        @forelse($pendingRequests as $item)
            <article class="approval-card"><div><h3><a href="{{ route('requests.show', $item) }}">{{ $item->blood_group }} · {{ $item->city }}</a></h3><p>{{ $item->units }} {{ Str::plural('unit', $item->units) }} · {{ Str::headline($item->urgency) }} · Needed {{ $item->needed_by->format('M j, Y') }} · Submitted by {{ $item->requester->name }}</p></div><form method="post" action="{{ route('admin.requests.approve', $item) }}">@csrf<button class="button button-primary button-small" type="submit">Approve request</button></form></article>
        @empty<div class="empty-state compact"><h3>No requests to review</h3></div>@endforelse
    </section>
@endsection
