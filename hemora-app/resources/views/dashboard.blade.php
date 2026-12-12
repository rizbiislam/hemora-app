@extends('layouts.app')
@section('title', __('app.nav.overview'))
@section('content')
    @php($intervalDays = \App\Models\SiteSetting::getInt('donation_interval_days', 30, 365))
    @php($retentionDays = \App\Models\SiteSetting::getInt('chat_retention_days', 1, 30))
    <div class="page-heading">
        <div>
            <p class="eyebrow">{{ __('app.dashboard.eyebrow') }}</p>
            <h1>{{ __('app.dashboard.greeting', ['name' => Str::before(auth()->user()->name, ' ')]) }}</h1>
            <p class="muted">{{ __('app.dashboard.subtitle') }}</p>
        </div>
        @if(auth()->user()->role === 'public')
            <a class="button button-primary" href="{{ route('requests.create') }}">{{ __('app.dashboard.request_blood') }}</a>
        @endif
    </div>

    <section class="kpi-grid" aria-label="Quick summary">
        <article class="kpi-card">
            <span class="eyebrow">{{ __('app.dashboard.ready_pool') }}</span>
            <strong>{{ array_sum($availability) }}</strong>
            <small>{{ __('app.dashboard.ready_pool_sub', ['days' => $intervalDays]) }}</small>
        </article>
        <a class="kpi-card kpi-link" href="{{ route('chats.index') }}">
            <span class="eyebrow">{{ __('app.dashboard.private_chat') }}</span>
            <strong>{{ __('app.dashboard.direct_1on1') }}</strong>
            <small>{{ __('app.dashboard.chat_retention', ['days' => $retentionDays]) }}</small>
        </a>
        <a class="kpi-card kpi-link" href="{{ route('reports.index') }}">
            <span class="eyebrow">{{ __('app.dashboard.safety_eyebrow') }}</span>
            <strong>{{ __('app.dashboard.report_center') }}</strong>
            <small>{{ __('app.dashboard.safety_sub') }}</small>
        </a>
        @if(in_array(auth()->user()->role, ['coordinator', 'admin'], true))
            <a class="kpi-card kpi-link" href="{{ route('custom-reports.index') }}">
                <span class="eyebrow">{{ __('app.dashboard.reports_eyebrow') }}</span>
                <strong>{{ __('app.dashboard.custom_reports') }}</strong>
                <small>{{ __('app.dashboard.custom_reports_sub') }}</small>
            </a>
        @endif
        @if(auth()->user()->role === 'admin')
            <a class="kpi-card kpi-link" href="{{ route('admin.settings') }}">
                <span class="eyebrow">{{ __('app.dashboard.superadmin_eyebrow') }}</span>
                <strong>{{ __('app.dashboard.control_center') }}</strong>
                <small>{{ __('app.dashboard.control_center_sub') }}</small>
            </a>
        @endif
    </section>

    <section class="panel">
        <div class="section-heading">
            <div>
                <p class="eyebrow">{{ __('app.dashboard.availability_eyebrow') }}</p>
                <h2>{{ __('app.dashboard.availability_title') }}</h2>
            </div>
            <span class="live-pill"><span class="pulse-dot"></span>{{ __('app.dashboard.recalculated') }}</span>
        </div>
        <div class="table-wrap">
            <table class="availability-table">
                <caption class="sr-only">Opted-in donors grouped by blood group</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ __('app.dashboard.col_blood_group') }}</th>
                        <th scope="col">{{ __('app.dashboard.col_date_check') }}</th>
                        <th scope="col">{{ __('app.dashboard.col_status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($availability as $group => $count)
                        <tr>
                            <th scope="row"><span class="blood-badge">{{ $group }}</span></th>
                            <td class="count-cell">{{ $count }} <span class="muted">{{ Str::plural('donor', $count) }}</span></td>
                            <td>
                                <span class="status status-{{ $count > 5 ? 'success' : ($count > 0 ? 'warning' : 'neutral') }}">
                                    <span aria-hidden="true">{{ $count > 5 ? '✓' : ($count > 0 ? '!' : '—') }}</span>
                                    {{ $count > 5 ? __('app.dashboard.several_opted_in') : ($count > 0 ? __('app.dashboard.limited_pool') : __('app.dashboard.no_matches')) }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="footnote">{{ __('app.dashboard.footnote') }}</p>
    </section>

    @if(auth()->user()->role === 'public')
        <section class="panel">
            <div class="section-heading">
                <div><p class="eyebrow">{{ __('app.dashboard.your_activity') }}</p><h2>{{ __('app.dashboard.recent_requests') }}</h2></div>
                <a class="text-link" href="{{ route('requests.index') }}">{{ __('app.dashboard.all_requests') }}</a>
            </div>
            @if($myRequests->isEmpty())
                <div class="empty-state">
                    <span class="empty-icon">✚</span>
                    <h3>{{ __('app.dashboard.no_requests_yet') }}</h3>
                    <p>{{ __('app.dashboard.no_requests_sub') }}</p>
                    <a class="button button-secondary" href="{{ route('requests.create') }}">{{ __('app.dashboard.create_request') }}</a>
                </div>
            @else
                <ul class="request-list">
                    @foreach($myRequests as $item)
                        <li>
                            <a href="{{ route('requests.show', $item) }}">
                                <span class="blood-badge">{{ $item->blood_group }}</span>
                                <span><strong>{{ $item->city }}</strong><small>Needed by {{ $item->needed_by->format('M j, Y') }} · {{ $item->units }} {{ Str::plural('unit', $item->units) }}</small></span>
                                <span class="status status-neutral">{{ Str::headline($item->status) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

    @if(auth()->user()->role === 'coordinator')
        <section class="panel panel-tint">
            <div class="callout-row">
                <div>
                    <p class="eyebrow">{{ __('app.dashboard.coord_eyebrow') }}</p>
                    <h2>{{ __('app.dashboard.coord_title') }}</h2>
                    <p class="muted">{{ __('app.dashboard.coord_sub') }}</p>
                </div>
                <a class="button button-primary" href="{{ route('requests.index') }}">{{ __('app.dashboard.view_requests') }}</a>
            </div>
        </section>
    @endif

    @if(auth()->user()->role === 'admin')
        <section class="panel panel-tint">
            <div class="callout-row">
                <div>
                    <p class="eyebrow">{{ __('app.dashboard.admin_eyebrow') }}</p>
                    <h2>{{ __('app.dashboard.admin_title') }}</h2>
                    <p class="muted">{{ __('app.dashboard.admin_sub') }}</p>
                </div>
                <a class="button button-primary" href="{{ route('admin.approvals') }}">{{ __('app.dashboard.review_approvals') }}</a>
            </div>
        </section>
    @endif
@endsection
