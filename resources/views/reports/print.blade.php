<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/logo-mark.svg">
    <title>{{ $report['title'] }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #111827;
            margin: 0;
            padding: 32px;
            background: #fff;
            font-size: 13px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar {
            display: flex; gap: 10px; justify-content: flex-end;
            margin-bottom: 20px;
        }
        .btn {
            border: none; border-radius: 6px; padding: 8px 16px;
            font-size: 13px; font-weight: 600; cursor: pointer;
        }
        .btn-print { background: #0E8A4A; color: #fff; }
        .btn-export { background: #0B6E8F; color: #fff; text-decoration: none; display: inline-flex; align-items: center; }
        .btn-close { background: #E5E7EB; color: #374151; }
        .hint { font-size: 11px; color: #6B7280; margin: -10px 0 16px; }
        .col-x {
            margin-left: 6px; border: none; cursor: pointer; vertical-align: middle;
            background: rgba(255,255,255,.25); color: #fff;
            border-radius: 4px; width: 16px; height: 16px;
            font-size: 10px; line-height: 16px; padding: 0; text-align: center;
        }
        .col-x:hover { background: rgba(255,255,255,.6); }
        th.col-hidden .th-label { text-decoration: line-through; }
        th.col-hidden, td.col-hidden { opacity: .35; }
        .report-banner {
            display: flex; align-items: center; gap: 18px;
            background: linear-gradient(135deg, #065f46, #0E8A4A);
            color: #fff; border-radius: 12px;
            padding: 18px 22px; margin-bottom: 20px;
        }
        .report-banner .logo {
            width: 60px; height: 60px; border-radius: 14px; flex: none;
            background: #fff; padding: 5px; display: flex; align-items: center; justify-content: center;
        }
        .report-banner .logo img { width: 100%; height: 100%; object-fit: contain; }
        .report-banner .banner-body { flex: 1; text-align: center; }
        .report-banner .brand { font-size: 11px; color: #A7E3C2; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        .report-banner h1 { font-size: 22px; margin: 3px 0 6px; color: #fff; }
        .report-banner .scope-title {
            font-size: 16px; font-weight: 700; color: #fff;
            background: rgba(255,255,255,.14); display: inline-block;
            padding: 4px 16px; border-radius: 999px;
        }
        .report-banner .scope { font-size: 12px; font-weight: 600; color: #EAF6EF; margin-top: 6px; }
        .report-banner .gen { font-size: 11px; color: #BBE6CD; margin-top: 6px; }
        .summary {
            display: flex; flex-wrap: wrap; gap: 12px; margin: 16px 0 22px;
        }
        .summary .card {
            border: 1px solid #E5E7EB; border-radius: 8px;
            padding: 10px 16px; min-width: 150px; background: #F9FAFB;
        }
        .summary .card .label { font-size: 11px; color: #6B7280; text-transform: uppercase; letter-spacing: .03em; }
        .summary .card .value { font-size: 20px; font-weight: 700; color: #0E8A4A; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; }
        thead th {
            background: #0E8A4A; color: #fff; text-align: left;
            padding: 8px 10px; font-size: 12px; font-weight: 600;
        }
        tbody td { padding: 7px 10px; border-bottom: 1px solid #E5E7EB; vertical-align: top; }
        tbody tr:nth-child(even) { background: #F9FAFB; }
        .empty { padding: 24px; text-align: center; color: #6B7280; }
        .footer { margin-top: 24px; font-size: 11px; color: #9CA3AF; text-align: center; }
        @media print {
            body { padding: 0; }
            .toolbar, .hint { display: none; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
            .col-x { display: none !important; }
            th.col-hidden, td.col-hidden { display: none !important; }
            .report-banner, thead th, .scope-title, .summary .card {
                -webkit-print-color-adjust: exact; print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button class="btn btn-print" onclick="window.print()">🖨 Print / Save as PDF</button>
        <a id="exportBtn" class="btn btn-export" href="#">⬇ Export Excel</a>
        <button class="btn btn-close" onclick="window.close()">Close</button>
    </div>

    @php
        $scopeTitle = $report['meta'][0] ?? 'All Departments';
        $scopeRest = array_slice($report['meta'], 1);
    @endphp
    <div class="report-banner">
        <span class="logo"><img src="/logo-mark.svg" alt="SIMAD Repository logo"></span>
        <div class="banner-body">
            <div class="brand">SIMAD Thesis Repository — Report</div>
            <h1>{{ $report['title'] }}</h1>
            <div class="scope-title">{{ $scopeTitle }}</div>
            @if (! empty($scopeRest))
                <div class="scope">{{ implode('   •   ', $scopeRest) }}</div>
            @endif
            <div class="gen">Generated: {{ $report['generated_at'] }}</div>
        </div>
    </div>

    <div class="hint">Tip: click the ✕ on a column header to exclude it from Print &amp; Excel. Click again to bring it back.</div>

    <table>
        <thead>
            <tr>
                @foreach ($report['columns'] as $col)
                    <th data-col="{{ $loop->index }}">
                        <span class="th-label">{{ $col }}</span>
                        <button type="button" class="col-x" title="Exclude this column from print &amp; export">✕</button>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    @foreach (array_values($row) as $ci => $cell)
                        <td data-col="{{ $ci }}">{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="{{ max(count($report['columns']), 1) }}">No data for this report.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">{{ count($report['rows']) }} row(s) — {{ config('app.name') }}</div>

    <script>
        // Build the Excel export link from the current page filters + the
        // columns the user has chosen to keep visible.
        function updateExportLink() {
            var visible = [];
            document.querySelectorAll('thead th').forEach(function (th) {
                if (!th.classList.contains('col-hidden')) visible.push(th.dataset.col);
            });
            var params = new URLSearchParams(window.location.search);
            params.set('columns', visible.join(','));
            var a = document.getElementById('exportBtn');
            if (a) a.href = '/admin/reports/export?' + params.toString();
        }

        // Toggle a whole column (header + cells) in/out of print & export.
        document.querySelectorAll('.col-x').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var th = btn.closest('th');
                var idx = th.dataset.col;
                var nowHidden = th.classList.toggle('col-hidden');
                document.querySelectorAll('tbody td[data-col="' + idx + '"]').forEach(function (td) {
                    td.classList.toggle('col-hidden', nowHidden);
                });
                updateExportLink();
            });
        });

        updateExportLink();
    </script>
</body>
</html>
