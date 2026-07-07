@extends('reports.ami-forms._form')
@php
    $isOpening = $mode === 'opening';
    $judul   = $isOpening ? 'Pembukaan' : 'Penutupan';
    $tanggal = $isOpening ? $periode->opening_tanggal : $periode->closing_tanggal;
    $notulen = $isOpening ? $periode->opening_notulen : $periode->closing_notulen;
    $peserta = ($isOpening ? $periode->opening_peserta : $periode->closing_peserta) ?? [];
@endphp
@section('kode', $isOpening ? 'FM-AMI/06/00' : 'FM-AMI/07/00')
@section('judul', 'Berita Acara ' . $judul . ' Audit Mutu Internal')

@section('content')
<table class="fld">
    <tr>
        <td class="lbl">Periode AMI</td><td>{{ $periode->nama }}</td>
        <td class="lbl">Tahun Akademik</td><td>{{ $periode->tahunAkademik?->nama ?? '—' }}</td>
    </tr>
    <tr>
        <td class="lbl">Tanggal {{ $judul }}</td><td>{{ $tanggal?->translatedFormat('l, d F Y') ?? '………………' }}</td>
        <td class="lbl">No. SK Tim</td><td>{{ $periode->sk_no ?: '—' }}</td>
    </tr>
    <tr>
        <td class="lbl">Rentang Siklus</td><td colspan="3">{{ $periode->tanggal_mulai?->translatedFormat('d F Y') }} – {{ $periode->tanggal_selesai?->translatedFormat('d F Y') }}</td>
    </tr>
</table>

@if($isOpening && $periode->opening_agenda)
<h2 class="sec">Agenda Pembukaan</h2>
<p style="white-space:pre-line;">{{ $periode->opening_agenda }}</p>
@endif
@if(!$isOpening && $periode->closing_kesimpulan)
<h2 class="sec">Kesimpulan Penutupan</h2>
<p style="white-space:pre-line;">{{ $periode->closing_kesimpulan }}</p>
@endif

@if(!$isOpening && $rekap)
<h2 class="sec">Rekapitulasi Siklus</h2>
<table class="data">
    <thead><tr><th>Jadwal Audit</th><th>Jadwal Selesai</th><th>Total Temuan</th><th>KTS Major</th><th>KTS Minor</th><th>Observasi</th><th>AoC</th><th>OfI</th><th>Terbuka</th></tr></thead>
    <tbody><tr class="text-center" style="text-align:center;">
        <td>{{ $rekap['jadwal'] }}</td><td>{{ $rekap['jadwal_selesai'] }}</td><td>{{ $rekap['temuan_total'] }}</td>
        <td>{{ $rekap['per_kategori']['kts_major'] }}</td><td>{{ $rekap['per_kategori']['kts_minor'] }}</td>
        <td>{{ $rekap['per_kategori']['observasi'] }}</td><td>{{ $rekap['per_kategori']['aoc'] }}</td>
        <td>{{ $rekap['per_kategori']['ofi'] }}</td><td>{{ $rekap['temuan_open'] }}</td>
    </tr></tbody>
</table>
@endif

<h2 class="sec">Notulen</h2>
<div style="min-height:60px;white-space:pre-line;">{{ $notulen ?: '—' }}</div>

<h2 class="sec">Daftar Hadir</h2>
<table class="data">
    <thead><tr><th width="5%">No</th><th width="42%">Nama</th><th width="33%">Jabatan</th><th>Tanda Tangan</th></tr></thead>
    <tbody>
        @forelse(collect($peserta) as $i => $p)
        <tr><td>{{ $i + 1 }}</td><td>{{ $p['nama'] ?? '' }} <span class="small muted">({{ ($p['pihak'] ?? '') === 'auditor' ? 'Auditor' : (($p['pihak'] ?? '') === 'auditi' ? 'Auditi' : 'Lainnya') }})</span></td><td>{{ $p['jabatan'] ?? '' }}</td><td></td></tr>
        @empty
        @for($n = 1; $n <= 6; $n++)<tr><td>{{ $n }}</td><td></td><td></td><td></td></tr>@endfor
        @endforelse
    </tbody>
</table>

<table class="sign">
    <tr>
        <td>
            <div class="role">Kepala LPM,</div>
            <div><strong>{{ ($kepalaLpm ?? null)?->nama_lengkap ?? '………………………………' }}</strong></div>
        </td>
        <td>
            <div>Bogor, {{ ($tanggal ?? now())->translatedFormat('d F Y') }}</div>
            <div class="role">Ketua Tim Auditor,</div>
            <div><strong>{{ $periode->ketuaTim->first()?->user?->nama_lengkap ?? '………………………………' }}</strong></div>
        </td>
    </tr>
</table>
@endsection
