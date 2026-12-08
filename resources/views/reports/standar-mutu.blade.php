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
        tr.std td { background: #eef2f9; font-weight: bold; color: #0E1F33; font-size: 9px; }
        .muted { color: #94a3b8; }
        .lnd { color: #6d28d9; font-size: 7.5px; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td class="logo">@php $logo = public_path('logo.png'); @endphp @if(file_exists($logo))<img src="{{ $logo }}" alt="">@endif</td>
            <td class="inst">
                <div class="nm">UNIVERSITAS ISLAM TAZKIA</div>
                <div class="sub">Lembaga Penjaminan Mutu (LPM)</div>
            </td>
            <td style="text-align:right;font-size:8px;color:#5B6B7E;">Dicetak {{ now()->translatedFormat('d F Y H:i') }}</td>
        </tr>
    </table>

    <h1>DAFTAR STANDAR MUTU — {{ $kategoriLabel }}</h1>
    <div class="meta">Total {{ count($rows) }} baris indikator/pernyataan · sumber: Penetapan Standar Mutu SPMI</div>

    <table class="data">
        <thead>
            <tr>
                <th style="width:3%">No</th>
                <th style="width:20%">Pernyataan Standar Mutu</th>
                <th style="width:18%">Indikator</th>
                <th style="width:7%">Satuan Capaian</th>
                <th style="width:10%">Target Capaian</th>
                <th style="width:11%">Strategi</th>
                <th style="width:13%">PIC Pelaksanaan (Warisan)</th>
                <th style="width:8%">Landasan</th>
            </tr>
        </thead>
        <tbody>
            @php $lastStandar = null; $lastPernyataan = null; $no = 0; @endphp
            @forelse($rows as $r)
                @if($lastStandar !== $r['standar']->id)
                    @php $lastStandar = $r['standar']->id; $lastPernyataan = null; @endphp
                    <tr class="std"><td colspan="8">[{{ $r['standar']->kategoriLabel() }}] {{ $r['standar']->kode ? $r['standar']->kode.' — ' : '' }}{{ $r['standar']->nama }}</td></tr>
                @endif
                @php $ind = $r['ind']; $samePern = $lastPernyataan === $r['pernyataan']; $lastPernyataan = $r['pernyataan']; $no++; @endphp
                <tr>
                    <td>{{ $no }}</td>
                    <td>{{ $samePern ? '' : $r['pernyataan'] }}</td>
                    <td>{{ $ind?->nama ?? '—' }}</td>
                    <td>{{ $ind?->satuan ?: '—' }}</td>
                    <td>{{ $ind ? $ind->targetLabel() : '—' }}</td>
                    <td>{{ $ind?->strategi ?: '—' }}</td>
                    <td>{{ $r['pic'] }}</td>
                    <td class="lnd">
                        @if(!$samePern && !empty($r['landasan']))
                            @foreach($r['landasan'] as $l){{ ($l['jenis'] ?? '').' '.($l['rincian'] ?? '') }}@if(!$loop->last); @endif @endforeach
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;color:#94a3b8;padding:20px;">Belum ada standar mutu pada kategori ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
