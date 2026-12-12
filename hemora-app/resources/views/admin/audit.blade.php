@extends('layouts.app')
@section('title', 'Audit history')
@section('content')
    <div class="page-heading"><div><p class="eyebrow">Administrator only</p><h1>Audit history</h1><p class="muted">Security-sensitive actions recorded by RoktoDesk.</p></div></div>
    <section class="panel"><div class="table-wrap"><table class="data-table"><caption class="sr-only">Audit event history</caption><thead><tr><th scope="col">When</th><th scope="col">Who</th><th scope="col">Action</th><th scope="col">Record</th></tr></thead><tbody>
        @forelse($events as $event)<tr><td>{{ $event->created_at?->format('M j, Y g:i a') }}</td><td>{{ $event->actor?->name ?? 'System / removed user' }}</td><td><code>{{ $event->action }}</code></td><td>{{ $event->subject_type ? class_basename($event->subject_type).' #'.$event->subject_id : '—' }}</td></tr>@empty<tr><td colspan="4">No events recorded yet.</td></tr>@endforelse
    </tbody></table></div><div class="pagination">{{ $events->links() }}</div></section>
@endsection
