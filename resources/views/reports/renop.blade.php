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
                <div class="sub">Rencana Operasional (Renop)</div>
            </td>
            <td style="text-align:right;font-size:8px;color:#5B6B7E;">Dicetak {{ now()->translatedFormat('d F Y H:i') }}</td>
        </tr>
    </table>

    <h1>RENCANA OPERASIONAL (RENOP)</h1>
    <div class="meta">Total {{ count($rows) }} baris butir · beserta Penanggung Jawab (PIC) & Warisan (Sasaran Strategis asal)</div>

    <table class="data">
        <thead>
            <tr>
                <th style="width:6%">Kode</th>
                <th style="width:10%">Tahun Akademik</th>
                <th style="width:8%">Status</th>
                <th style="width:20%">Butir (IKU)</th>
                <th style="width:8%">Target</th>
                <th style="width:7%">Satuan</th>
                <th style="width:14%">Penanggung Jawab</th>
                <th style="width:23%">Warisan (Sasaran Strategis Asal)</th>
            </tr>
        </thead>
        <tbody>
            @php $lastRenop = null; @endphp
            @forelse($rows as $r)
                @if($lastRenop !== $r['renop']->id)
                    @php $lastRenop = $r['renop']->id; @endphp
                    <tr class="grp"><td colspan="8">{{ $r['renop']->nama }} — {{ ucfirst($r['renop']->status) }}</td></tr>
                @endif
                @php $b = $r['butir']; @endphp
                <tr>
                    <td><b>{{ $r['kode'] }}</b></td>
                    <td>{{ $r['renop']->tahunAkademik?->nama ?? '—' }}</td>
                    <td>{{ ucfirst($r['renop']->status) }}</td>
                    <td>{{ $b?->judul ?? '—' }}</td>
                    <td>{{ $b?->target_nilai ?? '—' }}</td>
                    <td>{{ $b?->satuan ?? '—' }}</td>
                    <td>{{ $r['pic'] }}</td>
                    <td class="war">{{ $r['warisan'] ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;color:#94a3b8;padding:20px;">Belum ada data Renop.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
