<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Surat Tugas Pelaksanaan AMI</title>
    <style>
        @page { margin: 14mm 16mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5pt; color: #111827; line-height: 1.45; }
        .kop { width: 100%; border-collapse: collapse; margin-bottom: 2px; }
        .kop td { border: none; vertical-align: middle; padding: 0; }
        .kop .logo { width: 84px; text-align: center; }
        .kop .logo img { max-height: 76px; max-width: 100%; }
        .kop .inst { text-align: center; }
        .kop .inst .u { font-size: 17pt; font-weight: bold; letter-spacing: .5px; }
        .kop .inst .l { font-size: 12pt; font-weight: bold; }
        .kop .inst .a { font-size: 8pt; color: #374151; margin-top: 1px; }
        .garis { border: none; border-top: 2.5px solid #111827; margin: 3px 0 12px; }
        .judul { text-align: center; font-weight: bold; text-decoration: underline; font-size: 12pt; margin: 4px 0 2px; }
        .nomor { text-align: center; font-size: 10pt; margin-bottom: 12px; }
        table.info { width: 100%; border-collapse: collapse; }
        table.info td { border: none; padding: 1px 0; vertical-align: top; }
        table.data { width: 100%; border-collapse: collapse; margin: 6px 0; }
        table.data th { border: 1px solid #111827; background: #e5e7eb; padding: 5px; font-size: 9pt; text-align: left; }
        table.data td { border: 1px solid #111827; padding: 4px 6px; font-size: 9.5pt; vertical-align: top; }
        h2 { font-size: 10.5pt; margin: 12px 0 4px; }
        p { text-align: justify; margin: 8px 0; }
        .ttd { width: 100%; margin-top: 26px; page-break-inside: avoid; }
        .ttd td { border: none; text-align: center; vertical-align: top; }
        .footer { text-align: center; font-size: 8pt; color: #94a3b8; margin-top: 18px; }
    </style>
</head>
<body>
@php
    $lead = $jadwal->auditors->firstWhere('pivot.role', 'lead') ?? $jadwal->leadAuditor;
    $anggota = $jadwal->auditors->where('pivot.role', 'member');
    $logo = \App\Models\InstitusiProfil::logoSrc();
    $jabatanAuditi = $jadwal->auditiUnit?->jabatanPimpinan();
    $inst = $institusi ?? null;
    $namaInst = $inst?->nama_resmi ?: 'UNIVERSITAS ISLAM TAZKIA';
    $alamat = collect([$inst?->alamat, $inst?->kota, $inst?->provinsi, $inst?->kode_pos])->filter()->implode(', ');
    $kontak = collect([$inst?->telepon ? 'Telp. '.$inst->telepon : null, $inst?->email, $inst?->website])->filter()->implode(' · ');
@endphp

<table class="kop">
    <tr>
        <td class="logo">@if($logo)<img src="{{ $logo }}" alt="Logo">@else<strong>TAZKIA</strong>@endif</td>
        <td class="inst">
            <div class="u">{{ strtoupper($namaInst) }}</div>
            <div class="l">Lembaga Penjaminan Mutu (LPM)</div>
            @if($alamat)<div class="a">{{ $alamat }}</div>@endif
            @if($kontak)<div class="a">{{ $kontak }}</div>@endif
        </td>
    </tr>
</table>
<hr class="garis">

<div class="judul">SURAT TUGAS</div>
<div class="nomor">Nomor: {{ $nomorSurat ?? '………/AMI/LPM/' . now()->format('m/Y') }}</div>

<table class="info" style="margin-bottom:10px;">
    <tr><td style="width:22%;">Lampiran</td><td>: 1 (satu) berkas rencana audit</td></tr>
    <tr><td>Perihal</td><td>: <strong>Pelaksanaan Audit Mutu Internal</strong></td></tr>
</table>

<div style="margin-bottom:8px;">
    Yth. {{ $jabatanAuditi ?: ('Pimpinan ' . ($jadwal->auditiUnit?->nama_unit ?? 'Unit Auditi')) }}<br>
    @if($pimpinanAuditi){{ $pimpinanAuditi->nama_lengkap }}<br>@endif
    {{ $namaInst }}<br>
    di Tempat
</div>

<p>Dengan hormat, dalam rangka pelaksanaan Audit Mutu Internal (AMI) periode
    <strong>{{ $jadwal->periode?->labelPeriode() }}</strong>, dengan ini kami menugaskan Tim Auditor untuk
    melaksanakan audit pada unit kerja Bapak/Ibu (sebagai <strong>auditi</strong>) dengan rincian sebagai berikut:</p>

<table class="info" style="margin:6px 0;">
    <tr>
        <td style="width:26%;">Hari / Tanggal</td>
        <td>: {{ $jadwal->tanggal_pelaksanaan?->translatedFormat('l, d F Y') ?? '………………………………' }}</td>
    </tr>
    <tr>
        <td>Waktu</td>
        <td>: @if($jadwal->jam_mulai){{ substr($jadwal->jam_mulai,0,5) }}@if($jadwal->jam_selesai) – {{ substr($jadwal->jam_selesai,0,5) }} WIB @else WIB @endif @else menyesuaikan @endif</td>
    </tr>
    <tr>
        <td>Tempat</td>
        <td>: {{ $jadwal->ruangan ?: 'menyesuaikan' }}</td>
    </tr>
    <tr>
        <td>Tahap Audit</td>
        <td>: {{ $jadwal->tahap === 'kepatuhan' ? 'Kepatuhan (Visitasi)' : 'Kecukupan (Desk Evaluation)' }}</td>
    </tr>
</table>

<h2>Tim Auditor yang Ditugaskan</h2>
<table class="data">
    <thead><tr><th width="5%">No</th><th width="26%">Peran</th><th>Nama</th></tr></thead>
    <tbody>
        @php $no = 1; @endphp
        @if($lead)
        <tr><td>{{ $no++ }}</td><td><strong>Ketua Auditor</strong></td><td>{{ $lead->user?->nama_lengkap ?? '-' }}</td></tr>
        @endif
        @forelse($anggota as $a)
        <tr><td>{{ $no++ }}</td><td>Anggota Auditor</td><td>{{ $a->user?->nama_lengkap ?? '-' }}</td></tr>
        @empty
        @unless($lead)<tr><td colspan="3" style="text-align:center;color:#888;">Tim auditor belum ditetapkan.</td></tr>@endunless
        @endforelse
    </tbody>
</table>

<h2>Lingkup Audit (Standar Mutu)</h2>
<table class="data">
    <thead><tr><th width="18%">Kode</th><th>Standar Mutu</th></tr></thead>
    <tbody>
        @forelse($scopeStandars as $s)
        <tr><td>{{ $s->kode ?? '-' }}</td><td>{{ $s->nama }}</td></tr>
        @empty
        <tr><td colspan="2" style="text-align:center;color:#888;">Seluruh standar dalam lingkup unit auditi.</td></tr>
        @endforelse
    </tbody>
</table>

<p>Sehubungan dengan hal tersebut, kami mohon kesediaan Bapak/Ibu beserta jajaran untuk menyiapkan dokumen mutu,
    bukti pelaksanaan, dan data pendukung yang relevan, serta hadir pada waktu yang telah ditetapkan.
    Atas perhatian dan kerja samanya, kami ucapkan terima kasih.</p>

<table class="ttd">
    <tr>
        <td style="width:58%;">&nbsp;</td>
        <td>
            Tazkia, {{ now()->translatedFormat('d F Y') }}<br>
            Ketua Lembaga Penjaminan Mutu,<br><br><br><br>
            <strong>{{ ($kepalaLpm ?? null)?->nama_lengkap ?? '(……………………………………)' }}</strong>
        </td>
    </tr>
</table>

<div class="footer">Dicetak {{ now()->translatedFormat('d F Y, H:i') }} WIB • SPMI {{ $namaInst }}</div>
</body>
</html>
