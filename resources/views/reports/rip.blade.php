<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 22px 26px; }
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 9px; color: #111827; }
        .kop { width: 100%; border-bottom: 2px solid #1A4F8A; padding-bottom: 8px; margin-bottom: 12px; }
        .kop td { vertical-align: middle; }
        .kop .logo { width: 46px; }
        .kop .logo img { max-height: 42px; }
        .kop .inst .nm { font-size: 14px; font-weight: bold; color: #0E1F33; }
        .kop .inst .sub { font-size: 10px; color: #5B6B7E; }
        h1 { font-size: 12px; margin: 0 0 2px; color: #1A4F8A; }
        .meta { font-size: 9px; color: #5B6B7E; margin-bottom: 8px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #1A4F8A; color: #fff; font-size: 8.5px; padding: 5px 6px; text-align: left; border: 0.5px solid #cbd5e1; }
        table.data td { font-size: 8.5px; padding: 4px 6px; border: 0.5px solid #d1d5db; vertical-align: top; }
        tr.grp td { background: #eef2f9; font-weight: bold; color: #0E1F33; font-size: 9px; }
        .muted { color: #94a3b8; }
        .war { color: #0B7C71; font-size: 7.5px; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td class="logo">@php $logo = public_path('logo.png'); @endphp @if(file_exists($logo))<img src="{{ $logo }}" alt="">@endif</td>
            <td class="inst">
                <div class="nm">UNIVERSITAS ISLAM TAZKIA</div>
                <div class="sub">Rencana Induk Pengembangan (RIP)</div>
            </td>
            <td style="text-align:right;font-size:8px;color:#5B6B7E;">Dicetak {{ now()->translatedFormat('d F Y H:i') }}</td>
        </tr>
    </table>

    <h1>RENCANA INDUK PENGEMBANGAN (RIP)</h1>
    <div class="meta">Total {{ count($rows) }} baris fase · beserta Penanggung Jawab & Warisan (Renstra turunan)</div>

    <table class="data">
        <thead>
            <tr>
                <th style="width:6%">Kode</th>
                <th style="width:16%">Fase</th>
                <th style="width:8%">Tahun Fase</th>
                <th style="width:8%">Status</th>
                <th style="width:28%">Arah Strategis</th>
                <th style="width:14%">Penanggung Jawab</th>
                <th style="width:20%">Warisan (Diturunkan ke)</th>
            </tr>
        </thead>
        <tbody>
            @php $lastRip = null; @endphp
            @forelse($rows as $r)
                @if($lastRip !== $r['rip']->id)
                    @php $lastRip = $r['rip']->id; @endphp
                    <tr class="grp"><td colspan="7">{{ $r['rip']->nama }} ({{ $r['rip']->tahun_awal }}–{{ $r['rip']->tahun_akhir }})</td></tr>
                @endif
                @php $f = $r['fase']; @endphp
                <tr>
                    <td><b>{{ $r['kode'] }}</b></td>
                    <td>{{ $f?->nama ?? '—' }}</td>
                    <td>{{ $f ? $f->tahun_awal.'–'.$f->tahun_akhir : '—' }}</td>
                    <td>{{ $f?->statusLabel() ?? '—' }}</td>
                    <td>{{ $r['arah'] ?? '—' }}</td>
                    <td>{{ $r['rip']->unitKerja?->nama_unit ?? '—' }}</td>
                    <td class="war">{{ $r['warisan'] }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:20px;">Belum ada data RIP.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
