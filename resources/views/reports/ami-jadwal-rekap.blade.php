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
        .muted { color: #94a3b8; }
        .badge { font-size: 7.5px; font-weight: bold; padding: 1px 5px; border-radius: 3px; }
        .badge.selesai { background: #dcfce7; color: #15803d; }
        .badge.berlangsung { background: #fef1e6; color: #c65a0c; }
        .badge.terjadwal { background: #eef3fe; color: #1d4ed8; }
        .badge.ditunda, .badge.dibatalkan { background: #fef2f2; color: #b91c1c; }
        .badge.kepatuhan { background: #efeaf7; color: #5a3dbf; }
        .badge.kecukupan { background: #e1f5e8; color: #137a3a; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td class="logo">@php $logo = public_path('logo.png'); @endphp @if(file_exists($logo))<img src="{{ $logo }}" alt="">@endif</td>
            <td class="inst">
                <div class="nm">UNIVERSITAS ISLAM TAZKIA</div>
                <div class="sub">Audit Mutu Internal (AMI) — Rekap Jadwal Audit</div>
            </td>
            <td style="text-align:right;font-size:8px;color:#5B6B7E;">Dicetak {{ now()->translatedFormat('d F Y H:i') }}</td>
        </tr>
    </table>

    <h1>REKAP JADWAL AUDIT — {{ $periode?->nama ?? 'Seluruh Periode' }}</h1>
    <div class="meta">Total {{ count($rows) }} jadwal audit</div>

    <table class="data">
        <thead>
            <tr>
                <th style="width:2.5%">No</th>
                <th style="width:12%">Unit Auditi</th>
                <th style="width:7%">Tipe</th>
                <th style="width:7%">Tanggal</th>
                <th style="width:6%">Jam</th>
                <th style="width:7%">Ruangan</th>
                <th style="width:6%">Status</th>
                <th style="width:11%">Lead Auditor</th>
                <th style="width:16%">Anggota Auditor</th>
                <th style="width:5%">Tim</th>
                <th style="width:6%">Scope</th>
                <th style="width:5%">Checklist</th>
                <th style="width:4%">Temuan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $i => $r)
                @php $j = $r['jadwal']; @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $j->auditiUnit?->nama_unit ?? '—' }}</td>
                    <td><span class="badge {{ $j->tahap }}">{{ $j->tahap === 'kepatuhan' ? 'Kepatuhan' : 'Kecukupan' }}</span></td>
                    <td>{{ $j->tanggal_pelaksanaan?->translatedFormat('d M Y') ?? '—' }}</td>
                    <td>{{ trim(($j->jam_mulai ?? '').'–'.($j->jam_selesai ?? '')) ?: '—' }}</td>
                    <td>{{ $j->ruangan ?? '—' }}</td>
                    <td><span class="badge {{ $j->status }}">{{ $j->statusLabel() }}</span></td>
                    <td>{{ $j->leadAuditor?->user?->nama_lengkap ?? '—' }}</td>
                    <td>{{ $r['anggota'] }}</td>
                    <td>{{ $j->auditors->count() }}</td>
                    <td>{{ $r['scope_n'] }}</td>
                    <td>{{ $r['pct'] }}%</td>
                    <td>{{ $j->temuans_count }}</td>
                </tr>
            @empty
                <tr><td colspan="13" style="text-align:center;color:#94a3b8;padding:20px;">Belum ada jadwal audit.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
