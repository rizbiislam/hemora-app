@extends('layouts.app')
@section('title', 'Custom Reports')
@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">Dynamic Report Center</p>
            <h1>Custom Report Builder</h1>
            <p class="muted">Choose a dataset, select the exact columns you need, apply filters, and download as Excel (.xlsx), CSV, or Printable PDF.</p>
        </div>
    </div>

    <section class="panel">
        <form method="get" action="{{ route('custom-reports.download') }}" class="form-stack" data-report-builder>
            <div class="form-row-three">
                <label>Dataset
                    <select name="dataset" data-report-dataset required>
                        @foreach($datasets as $key => $meta)
                            <option value="{{ $key }}">{{ $meta['label'] }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Output format
                    <select name="format" required>
                        <option value="xlsx">Excel (.xlsx)</option>
                        <option value="csv">CSV (.csv)</option>
                        <option value="print">Printable / Save as PDF</option>
                    </select>
                </label>
                <label>Custom report title
                    <input type="text" name="report_title" maxlength="120" placeholder="e.g. Dhaka O+ Ready Donors">
                </label>
            </div>

            <div class="id-verify-box">
                <div class="section-heading" style="margin-bottom: 12px;">
                    <div>
                        <p class="eyebrow" style="margin-bottom: 2px;">Select columns to include</p>
                        <small class="muted" data-column-count>Choose fields for your report</small>
                    </div>
                    <div class="form-actions" style="margin-top:0;">
                        <button type="button" class="button button-outline button-small" data-select-all-cols>Select all</button>
                        <button type="button" class="button button-quiet button-small" data-clear-all-cols>Clear</button>
                    </div>
                </div>

                @foreach($datasets as $key => $meta)
                    <div class="report-columns-grid {{ $loop->first ? '' : 'is-hidden' }}" data-columns-for="{{ $key }}">
                        @foreach($meta['columns'] as $colKey => $colLabel)
                            @if($isAdmin || $colKey !== 'nid_no')
                                <label class="checkbox-pill">
                                    <input type="checkbox"
                                           name="columns[]"
                                           value="{{ $colKey }}"
                                           {{ $loop->parent->first ? '' : 'disabled' }}
                                           checked>
                                    <span>{{ $colLabel }}</span>
                                </label>
                            @endif
                        @endforeach
                    </div>
                @endforeach
            </div>

            <div class="form-row-three">
                <label>Blood group filter
                    <select name="blood_group">
                        <option value="">All blood groups</option>
                        @foreach($bloodGroups as $group)
                            <option value="{{ $group }}">{{ $group }}</option>
                        @endforeach
                    </select>
                </label>
                <label>City / area contains
                    <input type="text" name="city" maxlength="100" placeholder="e.g. Dhaka, Chattogram">
                </label>
                <label>Status filter
                    <select name="status">
                        <option value="">All statuses</option>
                        <option value="active">Active (Users)</option>
                        <option value="pending">Pending (Users)</option>
                        <option value="suspended">Suspended (Users)</option>
                        <option value="open">Open (Requests)</option>
                        <option value="fulfilled">Fulfilled (Requests)</option>
                        <option value="pending_review">Pending Review (Requests)</option>
                        <option value="cancelled">Cancelled (Requests)</option>
                    </select>
                </label>
            </div>

            <div class="form-row-three">
                @if($isAdmin)
                    <label>User role (Donor/Member dataset)
                        <select name="role">
                            <option value="">All roles</option>
                            <option value="public">Public Donor / Requester</option>
                            <option value="coordinator">Coordinator</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </label>
                    <label>Donor opt-in
                        <select name="donor_opt_in">
                            <option value="">Any</option>
                            <option value="1">Opted in only</option>
                            <option value="0">Not opted in</option>
                        </select>
                    </label>
                @endif
                <label>From date
                    <input type="date" name="from_date">
                </label>
                <label>To date
                    <input type="date" name="to_date">
                </label>
            </div>

            <div class="form-actions">
                <small>All exports are logged in the audit trail for privacy compliance.</small>
                <button type="submit" class="button button-primary">Generate &amp; Download Report</button>
            </div>
        </form>
    </section>
@endsection
