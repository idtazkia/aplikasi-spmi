@extends('reports.ami-forms._form')
@section('kode', 'TAZ.RTM/FM.01')
@section('judul', 'Notulen Rapat Tinjauan Manajemen (RTM)')

@section('content')
@php
    $hadir = $rtm->pesertas->where('status_kehadiran', 'hadir');
    $absen = $rtm->pesertas->whereIn('status_kehadiran', ['tidak_hadir', 'izin']);
@endphp
<table class="fld">
    <tr>
        <td class="lbl">Nomor</td><td>{{ $rtm->nama }}</td>
        <td class="lbl">Hari / Tanggal</td><td>{{ $rtm->tanggal ? ($rtm->isMultiHari() ? $rtm->rentangTanggalLabel() : $rtm->tanggal->translatedFormat('l, d F Y')) : '………' }}</td>
    </tr>
    <tr>
        <td class="lbl">Waktu</td><td>{{ $rtm->jamSeragamLabel() ? $rtm->jamSeragamLabel() . ' WIB' : ($rtm->isMultiHari() ? 'beda tiap hari' : '………') }}</td>
        <td class="lbl">Tempat</td><td>{{ $rtm->tempat ?: '—' }}</td>
    </tr>
    <tr>
        <td class="lbl">Tahun Akademik</td><td>{{ $rtm->tahunAkademik?->nama ?? '—' }}</td>
        <td class="lbl">Pemimpin Rapat</td><td>{{ $rtm->pemimpinRapat?->nama_lengkap ?? '—' }}</td>
    </tr>
</table>

<table class="fld">
    <tr><td class="lbl">Peserta Hadir</td><td>@forelse($hadir as $p){{ $p->nama ?: $p->user?->nama_lengkap }}@if($p->jabatan) ({{ $p->jabatan }})@endif @if(!$loop->last); @endif @empty—@endforelse</td></tr>
    <tr><td class="lbl">Tidak Hadir / Izin</td><td>@forelse($absen as $p){{ $p->nama ?: $p->user?->nama_lengkap }} ({{ $p->statusLabel() }})@if(!$loop->last); @endif @empty—@endforelse</td></tr>
    <tr><td class="lbl">Agenda</td><td>
        @forelse(collect($rtm->agenda ?? []) as $i => $ag)
            {{ ($ag['nomor'] ?? $i + 1) }}. {{ is_array($ag) ? ($ag['topik'] ?? '') : $ag }}@if(!empty($ag['presenter'])) — {{ $ag['presenter'] }}@endif @if(!empty($ag['durasi_menit'])) ({{ $ag['durasi_menit'] }}')@endif @if(!$loop->last)<br>@endif
        @empty — @endforelse
    </td></tr>
    @if($rtm->deskripsi)<tr><td class="lbl">Hasil / Pembahasan</td><td>{!! nl2br(e($rtm->deskripsi)) !!}</td></tr>@endif
</table>

<h2 class="sec">Keputusan & Rencana Tindak Lanjut</h2>
<table class="data">
    <thead><tr>
        <th width="4%">No</th><th width="22%">Topik</th><th>Keputusan</th><th width="16%">PIC</th><th width="11%">Tenggat</th><th width="11%">Status</th>
    </tr></thead>
    <tbody>
    @forelse($rtm->keputusans->sortBy('nomor') as $i => $k)
        <tr>
            <td>{{ $k->nomor ?: $i + 1 }}</td>
            <td>{{ $k->topik }}</td>
            <td>{{ $k->keputusan }}</td>
            <td>{{ $k->picUser?->nama_lengkap ?? $k->picUnit?->nama_unit ?? '—' }}</td>
            <td>{{ $k->target_selesai?->translatedFormat('d M Y') ?? '—' }}</td>
            <td>{{ $k->statusLabel() }}</td>
        </tr>
    @empty
        <tr><td colspan="6" class="center muted">Belum ada keputusan.</td></tr>
    @endforelse
    </tbody>
</table>

<table class="sign">
    <tr>
        <td>
            <div class="role">Notulis,</div>
            <div><strong>{{ $rtm->creator?->nama_lengkap ?? '………………………………' }}</strong></div>
        </td>
        <td>
            <div>Bogor, {{ ($rtm->tanggal ?? now())->translatedFormat('d F Y') }}</div>
            <div class="role">Pemimpin Rapat,</div>
            <div><strong>{{ $rtm->pemimpinRapat?->nama_lengkap ?? '………………………………' }}</strong></div>
        </td>
    </tr>
</table>
@endsection
