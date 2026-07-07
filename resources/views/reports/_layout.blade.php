<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>@yield('title')</title>
    <style>
        @page { margin: 18mm 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #1f2937; }
        h1 { font-size: 14pt; color: #2451a8; margin: 0 0 4px 0; }
        h2 { font-size: 11pt; color: #2451a8; margin: 14px 0 6px 0; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
        h3 { font-size: 10pt; color: #334155; margin: 10px 0 4px 0; }
        .header { border-bottom: 2px solid #2451a8; padding-bottom: 8px; margin-bottom: 12px; }
        .header-title { font-size: 9pt; color: #64748b; text-transform: uppercase; letter-spacing: 1px; }
        .meta { font-size: 9pt; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin: 6px 0; }
        th { background: #2451a8; color: white; padding: 6px 5px; text-align: left; font-size: 9pt; }
        td { border: 1px solid #e2e8f0; padding: 5px; font-size: 9pt; vertical-align: top; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 8pt; font-weight: bold; }
        .badge-green { background: #dcfce7; color: #15803d; }
        .badge-red { background: #fee2e2; color: #991b1b; }
        .badge-orange { background: #fff4ec; color: #c2410c; }
        .badge-blue { background: #edf2fb; color: #1d4ed8; }
        .badge-gray { background: #f1f5f9; color: #64748b; }
        .stat-grid { width: 100%; margin: 8px 0; }
        .stat-grid td { border: none; padding: 8px; text-align: center; background: #f8fafc; border-radius: 4px; }
        .stat-label { font-size: 8pt; color: #64748b; text-transform: uppercase; }
        .stat-value { font-size: 16pt; font-weight: bold; color: #2451a8; margin-top: 2px; }
        .footer { text-align: center; font-size: 8pt; color: #94a3b8; margin-top: 20px; padding-top: 8px; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-title">@yield('header_section')</div>
        <h1>@yield('title')</h1>
        <div class="meta">@yield('meta')</div>
    </div>

    @yield('content')

    <div class="footer">
        Dicetak {{ now()->translatedFormat('d F Y, H:i') }} • SPMI Universitas Islam Tazkia
    </div>
</body>
</html>
