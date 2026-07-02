@php
    // Band color for the similarity score, matching the university policy:
    // 10–20% green, 20–40% yellow, above 40% red.
    $band = null;
    if (!is_null($score)) {
        if ($score >= 40) {
            $band = ['label' => 'High similarity — blocked', 'bg' => '#FEF2F2', 'border' => '#FECACA', 'text' => '#DC2626'];
        } elseif ($score >= 20) {
            $band = ['label' => 'Moderate similarity', 'bg' => '#FFFBEB', 'border' => '#FDE68A', 'text' => '#D97706'];
        } else {
            $band = ['label' => 'Low similarity', 'bg' => '#F0FDF4', 'border' => '#BBF7D0', 'text' => '#16A34A'];
        }
    }
    $abstract = $thesis->ai_abstract ?: $thesis->abstract;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/logo-mark.svg">
    <title>{{ $thesis->title }} — Similar Thesis</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            margin: 0; background: #F3F4F6; color: #111827; line-height: 1.55;
        }
        .wrap { max-width: 760px; margin: 0 auto; padding: 32px 20px 64px; }
        .card { background: #fff; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,.08); overflow: hidden; }
        .head { padding: 24px 28px; border-bottom: 1px solid #E5E7EB; background: linear-gradient(180deg,#16A34A0d,#fff); }
        .eyebrow { font-size: 12px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #16A34A; }
        h1 { font-size: 21px; margin: 8px 0 0; color: #111827; }
        .meta { display: flex; flex-wrap: wrap; gap: 8px 18px; margin-top: 14px; font-size: 13.5px; color: #4B5563; }
        .meta b { color: #111827; font-weight: 600; }
        .body { padding: 24px 28px; }
        .score {
            display: flex; align-items: center; gap: 12px; padding: 14px 16px; border-radius: 10px;
            margin-bottom: 22px; border: 1px solid; font-weight: 600;
        }
        .score .pct { font-size: 22px; font-weight: 800; }
        .section-title { font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #6B7280; margin: 0 0 8px; }
        .abstract { font-size: 14.5px; color: #374151; white-space: pre-line; margin-bottom: 24px; }
        .empty { color: #9CA3AF; font-style: italic; }
        .chips { display: flex; flex-wrap: wrap; gap: 8px; }
        .chip { background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; border-radius: 999px; padding: 5px 12px; font-size: 13px; font-weight: 500; }
        .footnote { margin-top: 28px; font-size: 12.5px; color: #9CA3AF; text-align: center; }
        .download-btn {
            display: inline-flex; align-items: center; gap: 8px; margin-top: 18px;
            background: #16A34A; color: #fff; text-decoration: none; font-size: 14px; font-weight: 600;
            padding: 10px 18px; border-radius: 8px; transition: background .15s;
        }
        .download-btn:hover { background: #15803D; }
        .no-pdf {
            display: inline-flex; align-items: center; gap: 8px; margin-top: 18px;
            background: #F3F4F6; color: #6B7280; font-size: 13px; font-weight: 500;
            padding: 9px 14px; border-radius: 8px; border: 1px solid #E5E7EB;
        }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="card">
            <div class="head">
                <div class="eyebrow">Existing Thesis in Repository</div>
                <h1>{{ $thesis->title }}</h1>
                <div class="meta">
                    <span><b>Author(s):</b> {{ $thesis->getAuthorsString() ?: '—' }}</span>
                    @if($thesis->supervisor_name)
                        <span><b>Supervisor:</b> {{ $thesis->supervisor_name }}</span>
                    @endif
                    <span><b>Department:</b> {{ $thesis->department?->name ?? '—' }}</span>
                    <span><b>Faculty:</b> {{ $thesis->department?->faculty?->name ?? '—' }}</span>
                    <span><b>Year:</b> {{ $thesis->academic_year ?? '—' }}</span>
                </div>

                @if($thesis->file_path)
                    <a class="download-btn" href="{{ route('admin.thesis-download', ['thesis' => $thesis->id]) }}">
                        <svg style="width:17px;height:17px;" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                        Download PDF
                    </a>
                @else
                    <div class="no-pdf">
                        <svg style="width:16px;height:16px;" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                        This thesis was registered without a PDF — nothing to download.
                    </div>
                @endif
            </div>

            <div class="body">
                @if($band)
                    <div class="score" style="background: {{ $band['bg'] }}; border-color: {{ $band['border'] }}; color: {{ $band['text'] }};">
                        <span class="pct">{{ rtrim(rtrim(number_format($score, 1), '0'), '.') }}%</span>
                        <span>similarity with the thesis you are uploading — {{ $band['label'] }}</span>
                    </div>
                @endif

                <p class="section-title">Abstract</p>
                @if($abstract)
                    <div class="abstract">{{ $abstract }}</div>
                @else
                    <div class="abstract empty">No abstract available for this thesis.</div>
                @endif

                <p class="section-title">Keywords</p>
                @if($thesis->keywords->isNotEmpty())
                    <div class="chips">
                        @foreach($thesis->keywords as $kw)
                            <span class="chip">{{ $kw->keyword }}</span>
                        @endforeach
                    </div>
                @else
                    <div class="abstract empty">No keywords extracted for this thesis.</div>
                @endif
            </div>
        </div>
        <p class="footnote">This is a read-only summary shown for the duplicate check. You can close this tab and return to your upload.</p>
    </div>
</body>
</html>
