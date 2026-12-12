@extends('layouts.app')
@section('title', 'Direct chat')
@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">Private 1-on-1 channel · Auto-deletes in {{ $retentionDays }} {{ Str::plural('day', $retentionDays) }}</p>
            <h1>Owner &amp; Member Chat</h1>
            <p class="muted">Direct conversations are protected by row-level access control and automatically purged after {{ $retentionDays }} {{ Str::plural('day', $retentionDays) }}.</p>
        </div>
        <a class="button button-outline" href="{{ route('reports.index') }}">Safety &amp; Abuse Reports</a>
    </div>

    <div class="detail-grid">
        <section class="panel">
            <div class="section-heading">
                <div><p class="eyebrow">Active threads</p><h2>Your conversations</h2></div>
                <span class="status status-neutral">{{ $retentionDays }}-day retention</span>
            </div>
            @if($chats->isEmpty())
                <div class="empty-state compact">
                    <h3>No active direct chats</h3>
                    <p>Start a private conversation using the panel on the right.</p>
                </div>
            @else
                <ul class="request-list">
                    @foreach($chats as $chat)
                        @php($peer = $chat->owner_id === auth()->id() ? $chat->participant : $chat->owner)
                        <li>
                            <a href="{{ route('chats.show', $chat) }}">
                                <span class="avatar">{{ mb_substr($peer->name, 0, 1) }}</span>
                                <span>
                                    <strong>{{ $peer->name }} <small class="muted">({{ ucfirst($peer->role) }})</small></strong>
                                    <small>{{ $chat->subject ?? 'Direct support chat' }} · Auto-removes {{ $chat->expires_at->diffForHumans() }}</small>
                                </span>
                                <span class="status status-success">Open chat →</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <div class="pagination">{{ $chats->links() }}</div>
            @endif
        </section>

        <aside class="panel detail-aside">
            <p class="eyebrow">Start conversation</p>
            <h2>Message someone</h2>
            <form method="post" action="{{ route('chats.store') }}" class="form-stack">
                @csrf
                <label>Recipient
                    <select name="recipient_id" required>
                        <option value="">Select recipient</option>
                        @foreach($contacts as $contact)
                            <option value="{{ $contact->id }}">{{ $contact->name }} ({{ ucfirst($contact->role) }}{{ $contact->city ? ' · '.$contact->city : '' }})</option>
                        @endforeach
                    </select>
                </label>
                <label>Topic (optional)
                    <input type="text" name="subject" maxlength="120" placeholder="e.g. Coordination follow-up">
                </label>
                <button class="button button-primary button-wide" type="submit">Open private chat</button>
            </form>
        </aside>
    </div>
@endsection
