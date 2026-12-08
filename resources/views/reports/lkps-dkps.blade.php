<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 20px 24px; }
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 8.5px; color: #111827; }
        .kop { width: 100%; border-bottom: 2px solid #1A4F8A; padding-bottom: 8px; margin-bottom: 10px; }
        .kop td { vertical-align: middle; }
        .kop .logo { width: 46px; }
        .kop .logo img { max-height: 42px; }
        .kop .inst .nm { font-size: 13px; font-weight: bold; color: #0E1F33; }
        .kop .inst .sub { font-size: 9px; color: #5B6B7E; }
        h1 { font-size: 11px; margin: 14px 0 2px; color: #1A4F8A; }
        .meta { font-size: 8.5px; color: #5B6B7E; margin-bottom: 6px; }
        .catatan { font-size: 7.5px; color: #92400e; background: #fffbeb; border: 0.5px solid #fde68a; padding: 3px 6px; margin-bottom: 6px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        table.data th { background: #1A4F8A; color: #fff; font-size: 7.8px; padding: 4px 5px; text-align: left; border: 0.5px solid #cbd5e1; }
        table.data td { font-size: 7.8px; padding: 3px 5px; border: 0.5px solid #d1d5db; vertical-align: top; }
        .badge { font-size: 7px; font-weight: bold; padding: 1px 5px; border-radius: 3px; }
        .badge.auto { background: #dcfce7; color: #15803d; }
        .badge.manual { background: #f1f5f9; color: #475569; }
        .daftar td { font-size: 8px; padding: 3px 5px; border: 0.5px solid #d1d5db; }
        .pagebreak { page-break-before: always; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td class="logo">@php $logo = public_path('logo.png'); @endphp @if(file_exists($logo))<img src="{{ $logo }}" alt="">@endif</td>
            <td class="inst">
                <div class="nm">UNIVERSITAS ISLAM TAZKIA</div>
                <div class="sub">Dokumen Kinerja Program Studi (DKPS) — Format Resmi LAMEMBA</div>
            </td>
            <td style="text-align:right;font-size:8px;color:#5B6B7E;">Dicetak {{ now()->translatedFormat('d F Y H:i') }}</td>
        </tr>
    </table>

    <h1>DOKUMEN KINERJA PROGRAM STUDI: {{ mb_strtoupper($prodi->nama) }}</h1>
    <div class="meta">TS {{ $svc->tsLabel($svc->ts()) }} · Lampiran 4 Peraturan LAMEMBA No. 2 Tahun 2025 (Instrumen Akreditasi Unggul)</div>

    <table class="data daftar">
        <thead><tr><th style="width:4%">No</th><th style="width:8%">Sheet</th><th>Judul Tabel</th><th style="width:22%">Sumber Data</th><th style="width:8%">Status</th></tr></thead>
        <tbody>
        @foreach($svc->tables() as $i => [$sheet, $judul, $sumber, $auto])
            <tr>
                <td>{{ $i + 1 }}</td><td>{{ $sheet }}</td><td>{{ $judul }}</td><td>{{ $sumber }}</td>
                <td><span class="badge {{ $auto ? 'auto' : 'manual' }}">{{ $auto ? 'Otomatis' : 'Manual' }}</span></td>
            </tr>
        @endforeach
        </tbody>
    </table>

    @foreach($svc->tables() as $i => [$sheet, $judul, $sumber, $auto])
        @php $t = $tabel[$i]; @endphp
        <div class="pagebreak"></div>
        <h1>{{ $t['title'] }}</h1>
        @if(!($t['auto'] ?? false))
            <div class="catatan">Diisi manual — sumber: {{ $t['sumber'] ?? '-' }}</div>
        @else
            <div class="meta">Sumber: {{ $t['sumber'] ?? '-' }}</div>
        @endif
        <table class="data">
            <thead><tr>@foreach($t['cols'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse($t['rows'] as $row)
                <tr>@foreach(array_values($row) as $c)<td>{{ $c }}</td>@endforeach</tr>
            @empty
                @for($k = 0; $k < 5; $k++)
                <tr>@for($c = 0; $c < count($t['cols']); $c++)<td>&nbsp;</td>@endfor</tr>
                @endfor
            @endforelse
            @if(!empty($t['total']))
                <tr>@foreach(array_values($t['total']) as $c)<td><strong>{{ $c }}</strong></td>@endforeach</tr>
            @endif
            </tbody>
        </table>
    @endforeach
</body>
</html>
