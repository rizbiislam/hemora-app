<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ $siteName }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@500;600;700&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="print-report-body">
    <div class="print-toolbar no-print">
        <a href="{{ route('custom-reports.index') }}" class="button button-outline button-small">← Back to Report Builder</a>
        <button type="button" class="button button-primary button-small" data-print-report>Print / Save as PDF</button>
    </div>

    <article class="print-sheet">
        <header class="print-header">
            <div class="print-brand">
                <img src="{{ asset('images/roktodesk-logo.svg') }}" alt="{{ $siteName }} logo" width="44" height="44">
                <div>
                    <h1>{{ $siteName }}</h1>
                    <p lang="bn">{{ $sloganBn }}</p>
                </div>
            </div>
            <div class="print-meta">
                <strong>{{ $title }}</strong>
                <span>Dataset: {{ $datasetLabel }}</span>
                <span>Generated: {{ $generatedAt->format('M j, Y g:i A') }} by {{ $generatedBy }}</span>
                <span>Total records: {{ count($rows) }}</span>
            </div>
        </header>

        <div class="table-wrap">
            <table class="data-table print-table">
                <thead>
                    <tr>
                        @foreach($headers as $header)
                            <th scope="col">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            @foreach($row as $cell)
                                <td>{{ $cell !== '' ? $cell : '—' }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($headers) }}" style="text-align:center;padding:24px;">No matching records found for the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <footer class="print-footer">
            <span>{{ $siteName }} · Confidential Coordination Report</span>
            <span>{{ $devFootprint }}</span>
        </footer>
    </article>

    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
