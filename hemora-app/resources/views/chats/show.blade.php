@extends('layouts.app')
@php($peer = $directChat->owner_id === auth()->id() ? $directChat->participant : $directChat->owner)
@section('title', 'Chat · '.$peer->name)
@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">Private 1-on-1 chat · {{ ucfirst($peer->role) }}</p>
            <h1>{{ $peer->name }}</h1>
            <p class="muted">{{ $directChat->subject ?? 'Direct support chat' }} · <span data-chat-expiry>Auto-removes {{ $directChat->expires_at->diffForHumans() }}</span></p>
        </div>
        <div class="form-actions">
            <a class="button button-danger-outline button-small" href="{{ route('reports.index', ['report_user' => $peer->id, 'context_type' => 'direct_chat', 'context_id' => $directChat->id]) }}">Report abuse</a>
            <a class="button button-quiet" href="{{ route('chats.index') }}">← All chats</a>
        </div>
    </div>

    <section class="panel">
        <div class="section-heading">
            <div><p class="eyebrow">Live auto-refresh</p><h2>Messages</h2></div>
            <span class="live-pill"><span class="pulse-dot"></span>{{ $retentionDays }}-day auto-delete</span>
        </div>

        <div class="conversation"
             data-chat-thread
             data-poll-url="{{ route('chats.messages.index', $directChat) }}"
             data-last-id="{{ $messages->last()?->id ?? 0 }}"
             aria-live="polite">
            @forelse($messages as $message)
                <article class="message {{ $message->sender_id === auth()->id() ? 'message-own' : '' }}" data-msg-id="{{ $message->id }}">
                    <div class="message-meta">
                        <strong>{{ $message->sender->name }}</strong>
                        <span class="role-pill">{{ ucfirst($message->sender->role) }}</span>
                        <time>{{ $message->created_at?->format('M j, g:i a') }}</time>
                    </div>
                    <p>{{ $message->body }}</p>
                </article>
            @empty
                <div class="empty-state compact">
                    <h3>No messages yet</h3>
                    <p>Send a message below. Messages in this thread are automatically deleted after {{ $retentionDays }} {{ Str::plural('day', $retentionDays) }}.</p>
                </div>
            @endforelse
        </div>

        <form method="post" action="{{ route('chats.messages.store', $directChat) }}" class="message-form" data-chat-form>
            @csrf
            <label for="direct-message-body">Write a message</label>
            <textarea id="direct-message-body" name="body" rows="3" maxlength="2000" required placeholder="Type your message..."></textarea>
            <div class="form-actions">
                <small>Only you and {{ $peer->name }} can view this thread. Rate-limited for safety.</small>
                <button class="button button-primary" type="submit">Send message</button>
            </div>
        </form>
    </section>
    <script src="{{ asset('js/chat.js') }}" defer></script>
@endsection
