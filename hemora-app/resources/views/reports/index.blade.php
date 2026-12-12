@extends('layouts.app')
@section('title', 'Safety & abuse reports')
@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">Community safety &amp; anti-bullying</p>
            <h1>Safety &amp; Abuse Reports</h1>
            <p class="muted">Report harassment, bullying, spam, or unsafe conduct. Reports are confidential and reviewed by administrators.</p>
        </div>
    </div>

    <div class="detail-grid">
        <section class="panel">
            <div class="section-heading">
                <div><p class="eyebrow">{{ auth()->user()->role === 'admin' ? 'Moderation queue' : 'Your submissions' }}</p><h2>Submitted reports</h2></div>
                <span class="status status-neutral">{{ $reports->total() }} total</span>
            </div>

            @forelse($reports as $report)
                <article class="approval-card report-card">
                    <div>
                        <p class="eyebrow">
                            {{ Str::headline($report->category) }} ·
                            <span class="status status-{{ $report->status === 'open' ? 'warning' : ($report->status === 'resolved' ? 'success' : 'neutral') }}">{{ Str::headline($report->status) }}</span>
                        </p>
                        <h3>Reported: {{ $report->reportedUser->name }} <small class="muted">({{ ucfirst($report->reportedUser->role) }} · {{ $report->reportedUser->account_status }})</small></h3>
                        <p>{{ $report->description }}</p>
                        <small class="muted">
                            Submitted {{ $report->created_at?->format('M j, Y g:i a') }}
                            @if(auth()->user()->role === 'admin') · By {{ $report->reporter->name }} @endif
                            @if($report->resolution_note) · Resolution: {{ $report->resolution_note }} @endif
                        </small>
                    </div>

                    @if(auth()->user()->role === 'admin')
                        <form method="post" action="{{ route('admin.reports.resolve', $report) }}" class="form-stack report-mod-form">
                            @csrf
                            <select name="status" required>
                                <option value="reviewing" @selected($report->status === 'reviewing')>Reviewing</option>
                                <option value="resolved" @selected($report->status === 'resolved')>Resolved</option>
                                <option value="dismissed" @selected($report->status === 'dismissed')>Dismissed</option>
                            </select>
                            <input type="text" name="resolution_note" value="{{ $report->resolution_note }}" maxlength="1000" placeholder="Resolution note">
                            @if($report->reportedUser->role !== 'admin')
                                <label class="checkbox-line"><input type="checkbox" name="suspend_user" value="1"> Suspend reported user</label>
                            @endif
                            <button class="button button-secondary button-small" type="submit">Update report</button>
                        </form>
                    @endif
                </article>
            @empty
                <div class="empty-state compact"><h3>No safety reports</h3><p>Nothing to review right now.</p></div>
            @endforelse
            <div class="pagination">{{ $reports->links() }}</div>
        </section>

        <aside class="panel detail-aside">
            <p class="eyebrow">Report a concern</p>
            <h2>Submit safety report</h2>
            <form method="post" action="{{ route('reports.store') }}" class="form-stack">
                @csrf
                <input type="hidden" name="context_type" value="{{ request('context_type', 'other') }}">
                <input type="hidden" name="context_id" value="{{ request('context_id') }}">
                <label>User to report
                    <select name="reported_user_id" required>
                        <option value="">Select user</option>
                        @foreach($reportableUsers as $candidate)
                            <option value="{{ $candidate->id }}" @selected((int) request('report_user') === $candidate->id)>{{ $candidate->name }} ({{ ucfirst($candidate->role) }})</option>
                        @endforeach
                    </select>
                </label>
                <label>Reason
                    <select name="category" required>
                        <option value="harassment">Bullying / Harassment</option>
                        <option value="spam">Spam / Unwanted messages</option>
                        <option value="impersonation">Fake identity / Impersonation</option>
                        <option value="unsafe_request">Unsafe or misleading request</option>
                        <option value="other">Other safety concern</option>
                    </select>
                </label>
                <label>Details
                    <textarea name="description" rows="4" minlength="10" maxlength="2000" required placeholder="Describe what happened clearly..."></textarea>
                </label>
                <button class="button button-primary button-wide" type="submit">Submit report</button>
            </form>
        </aside>
    </div>
@endsection
