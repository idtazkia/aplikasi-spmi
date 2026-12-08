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
        tr.ss td { background: #f8fafc; font-weight: bold; color: #1A4F8A; }
        .muted { color: #94a3b8; }
        .war { color: #0B7C71; font-size: 7.5px; }
        .badge { font-size: 7.5px; font-weight: bold; padding: 1px 5px; border-radius: 3px; }
        .badge.iku { background: #dbeafe; color: #1d4ed8; }
        .badge.ikt { background: #fef3c7; color: #b45309; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td class="logo">@php $logo = public_path('logo.png'); @endphp @if(file_exists($logo))<img src="{{ $logo }}" alt="">@endif</td>
            <td class="inst">
                <div class="nm">UNIVERSITAS ISLAM TAZKIA</div>
                <div class="sub">{{ $label }}</div>
            </td>
            <td style="text-align:right;font-size:8px;color:#5B6B7E;">Dicetak {{ now()->translatedFormat('d F Y H:i') }}</td>
        </tr>
    </table>

    <h1>{{ mb_strtoupper($label) }}</h1>
    <div class="meta">Total {{ count($rows) }} baris Sasaran Strategis/IKU · beserta Penanggung Jawab (PIC) & Warisan (induk)</div>

    <table class="data">
        <thead>
            <tr>
                <th style="width:6%">Kode</th>
                <th style="width:15%">Sasaran Strategis</th>
                <th style="width:18%">IKU/IKT</th>
                <th style="width:4%">Klas</th>
                <th style="width:8%">Target</th>
                <th style="width:7%">Satuan</th>
                <th style="width:15%">Penanggung Jawab (PIC)</th>
                <th style="width:20%">Warisan (Induk)</th>
            </tr>
        </thead>
        <tbody>
            @php $lastRenstra = null; $lastSasaran = null; @endphp
            @forelse($rows as $r)
                @if($lastRenstra !== $r['renstra']->id)
                    @php $lastRenstra = $r['renstra']->id; $lastSasaran = null; @endphp
                    <tr class="grp"><td colspan="8">{{ $r['renstra']->nama }} ({{ $r['renstra']->tahun_awal }}–{{ $r['renstra']->tahun_akhir }}) — {{ ucfirst($r['renstra']->status) }}</td></tr>
                @endif
                @php $s = $r['sasaran']; $iku = $r['iku']; $sameSasaran = $lastSasaran === $s?->id; $lastSasaran = $s?->id; @endphp
                <tr>
                    <td>{{ $sameSasaran ? '' : $r['kode'] }}</td>
                    <td>{{ $sameSasaran ? '' : ($s?->judul ?? '—') }}</td>
                    <td>{{ $iku?->nama ?? '—' }}</td>
                    <td>@if($iku)<span class="badge {{ $iku->klasifikasi }}">{{ strtoupper($iku->klasifikasi) }}</span>@endif</td>
                    <td>{{ $iku?->target ?? '—' }}</td>
                    <td>{{ $iku?->satuan ?? '—' }}</td>
                    <td>{{ $sameSasaran ? '' : ($r['pic'] ?? '—') }}</td>
                    <td class="war">{{ $sameSasaran ? '' : $r['warisan'] }}</td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;color:#94a3b8;padding:20px;">Belum ada data Renstra.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
