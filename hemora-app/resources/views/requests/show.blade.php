@extends('layouts.app')
@section('title', 'Request · '.$bloodRequest->blood_group)
@section('content')
    <div class="page-heading"><div><p class="eyebrow">Request #{{ $bloodRequest->id }} · {{ Str::headline($bloodRequest->status) }}</p><h1>{{ $bloodRequest->blood_group }} needed in {{ $bloodRequest->city }}</h1><p class="muted">{{ $bloodRequest->units }} {{ Str::plural('unit', $bloodRequest->units) }} · Needed by {{ $bloodRequest->needed_by->format('M j, Y') }} · {{ Str::headline($bloodRequest->urgency) }}</p></div><a class="button button-quiet" href="{{ route('requests.index') }}">← All requests</a></div>
    <div class="detail-grid">
        <section class="panel">
            <div class="section-heading"><div><p class="eyebrow">Coordination thread</p><h2>Conversation</h2></div>@if($bloodRequest->coordinator)<span class="status status-success">Coordinator: {{ $bloodRequest->coordinator->name }}</span>@endif</div>
            <div class="conversation" aria-live="polite">
                @forelse($messages as $message)
                    <article class="message {{ $message->sender_id === auth()->id() ? 'message-own' : '' }}"><div class="message-meta"><strong>{{ $message->sender->name }}</strong><time>{{ $message->created_at->format('M j, g:i a') }}</time></div><p>{{ $message->body }}</p></article>
                @empty
                    <div class="empty-state compact"><span class="empty-icon">✳</span><h3>Start with a clear update</h3><p>Once this request is approved and assigned, the requester and coordinator can message here.</p></div>
                @endforelse
            </div>
            @if($bloodRequest->status === 'open')
                @if(auth()->user()->role === 'coordinator' && ! $bloodRequest->coordinator_id)
                    <form method="post" action="{{ route('requests.claim', $bloodRequest) }}" class="form-actions">@csrf<button class="button button-primary" type="submit">Take coordination</button></form>
                @elseif(auth()->user()->role === 'admin' || $bloodRequest->requester_id === auth()->id() || $bloodRequest->coordinator_id === auth()->id())
                    <form method="post" action="{{ route('requests.messages.store', $bloodRequest) }}" class="message-form">@csrf<label for="message-body">Send a message</label><textarea id="message-body" name="body" rows="3" maxlength="2000" required>{{ old('body') }}</textarea><div class="form-actions"><small>Messages are visible only to the requester, assigned coordinator, and administrators.</small><button class="button button-primary" type="submit">Send message</button></div></form>
                @elseif(auth()->user()->role === 'public' && $bloodRequest->requester_id === auth()->id() && ! $bloodRequest->coordinator_id)
                    <p class="muted" role="status">A coordinator can claim this request before the private conversation opens.</p>
                @endif
            @endif
        </section>
        <aside class="panel detail-aside">
            <p class="eyebrow">Request snapshot</p><h2>{{ $bloodRequest->blood_group }}<span class="muted"> · {{ $bloodRequest->city }}</span></h2>
            <dl class="detail-list"><div><dt>Needed by</dt><dd>{{ $bloodRequest->needed_by->format('M j, Y') }}</dd></div><div><dt>Units</dt><dd>{{ $bloodRequest->units }}</dd></div><div><dt>Requester</dt><dd>{{ $bloodRequest->requester->name }}</dd></div><div><dt>Status</dt><dd>{{ Str::headline($bloodRequest->status) }}</dd></div></dl>
            @if($matchedCount !== null)<div class="match-card"><span class="match-number">{{ $matchedCount }}</span><span>opted-in donors in this area have passed the app's date interval</span></div><p class="footnote">This count is a coordination aid, not a medical match or confirmation of donor availability. Do not contact donors outside authorized workflows.</p>@endif
            @if(auth()->user()->role === 'admin' && $bloodRequest->status === 'pending_review')
                <form method="post" action="{{ route('admin.requests.approve', $bloodRequest) }}" style="margin-top:16px;">@csrf<button class="button button-primary button-wide" type="submit">Approve request</button></form>
            @endif
            @if(auth()->user()->role === 'admin' || (auth()->user()->role === 'coordinator' && $bloodRequest->coordinator_id === auth()->id()) || $bloodRequest->requester_id === auth()->id())
                <form method="post" action="{{ route('requests.status', $bloodRequest) }}" class="form-stack" style="margin-top:16px;padding-top:16px;border-top:1px solid var(--line);">
                    @csrf
                    @method('PATCH')
                    <label>Update request status
                        <select name="status">
                            @if(auth()->user()->role === 'admin' || (auth()->user()->role === 'coordinator' && $bloodRequest->coordinator_id === auth()->id()))
                                <option value="open" @selected($bloodRequest->status === 'open')>Open</option>
                                <option value="fulfilled" @selected($bloodRequest->status === 'fulfilled')>Fulfilled</option>
                            @endif
                            <option value="cancelled" @selected($bloodRequest->status === 'cancelled')>Cancelled</option>
                        </select>
                    </label>
                    <button class="button button-secondary button-small button-wide" type="submit">Update status</button>
                </form>
            @endif
        </aside>
    </div>
@endsection
