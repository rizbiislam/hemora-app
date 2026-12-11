@extends('layouts.app')
@section('title', 'Blood requests')
@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">Coordination desk</p><h1>Blood requests</h1><p class="muted">@if(auth()->user()->role === 'public')Your requests and updates.@elseApproved requests ready for coordinator follow-up.@endif</p></div>
        @if(auth()->user()->role === 'public')<a class="button button-primary" href="{{ route('requests.create') }}">＋ New request</a>@endif
    </div>
    <section class="panel">
        @if($requests->isEmpty())<div class="empty-state"><span class="empty-icon">✳</span><h2>Nothing here yet</h2><p>When requests need your attention, they will appear here.</p></div>
        @else
            <div class="table-wrap"><table class="data-table"><caption class="sr-only">Blood donation requests</caption><thead><tr><th scope="col">Request</th><th scope="col">Needed by</th><th scope="col">Urgency</th><th scope="col">Status</th><th scope="col">Coordinator</th></tr></thead>
                <tbody>@foreach($requests as $item)<tr><td><a class="request-link" href="{{ route('requests.show', $item) }}"><span class="blood-badge">{{ $item->blood_group }}</span><span>{{ $item->city }}<small>{{ $item->units }} {{ Str::plural('unit', $item->units) }}</small></span></a></td><td>{{ $item->needed_by->format('M j, Y') }}</td><td><span class="status status-{{ $item->urgency === 'emergency' ? 'danger' : ($item->urgency === 'urgent' ? 'warning' : 'neutral') }}">{{ Str::headline($item->urgency) }}</span></td><td><span class="status status-neutral">{{ Str::headline($item->status) }}</span></td><td>{{ $item->coordinator?->name ?? 'Unassigned' }}</td></tr>@endforeach</tbody>
            </table></div>
            <div class="pagination">{{ $requests->links() }}</div>
        @endif
    </section>
@endsection
