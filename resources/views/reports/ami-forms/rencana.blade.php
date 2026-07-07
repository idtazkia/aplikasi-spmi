@extends('reports.ami-forms._form')
@section('kode', 'FM-AMI/01/00')
@section('judul', 'Rencana Audit Mutu Internal')

@section('content')
@php
    $lead = $jadwal->auditors->firstWhere('pivot.role', 'lead');
    $anggota = $jadwal->auditors->where('pivot.role', 'member');
    $standars = $jadwal->scopeStandars();
@endphp
<table class="fld">
    <tr><td class="lbl">Tujuan</td><td>{{ $jadwal->periode->deskripsi ?: 'Menilai pemenuhan dan efektivitas penerapan standar mutu pada unit auditi sesuai siklus PPEPP.' }}</td></tr>
    <tr><td class="lbl">Ruang Lingkup</td><td>{{ $jadwal->periode->ruang_lingkup ?: '—' }}</td></tr>
    <tr><td class="lbl">Area Audit</td><td>{{ $jadwal->auditiUnit?->nama_unit ?? '—' }}</td></tr>
    <tr><td class="lbl">Standar / Kriteria / Reff</td><td>
        @forelse($standars as $s){{ $s->kode }} — {{ $s->nama }}@if(!$loop->last)<br>@endif @empty<span class="muted">Seluruh standar lingkup auditi</span>@endforelse
    </td></tr>
</table>

<table class="fld">
    <tr>
        <td class="lbl">Auditi</td><td>{{ $jadwal->auditiUnit?->nama_unit ?? '—' }}</td>
        <td class="lbl">Periode Audit</td><td>{{ $jadwal->periode->labelPeriode() }}</td>
    </tr>
    <tr>
        <td class="lbl">Tanggal Audit</td><td>{{ $jadwal->tanggal_pelaksanaan?->translatedFormat('d F Y') ?? '………………' }} @if($jadwal->jam_mulai)({{ substr($jadwal->jam_mulai,0,5) }}–{{ substr($jadwal->jam_selesai ?? '',0,5) }})@endif</td>
        <td class="lbl">Ketua Auditor</td><td>{{ $lead?->user?->nama_lengkap ?? $jadwal->leadAuditor?->user?->nama_lengkap ?? '………………' }}</td>
    </tr>
    <tr>
        <td class="lbl">Ruangan</td><td>{{ $jadwal->ruangan ?: '—' }}</td>
        <td class="lbl">Anggota Auditor</td><td>@forelse($anggota as $a){{ $a->user?->nama_lengkap }}@if(!$loop->last), @endif @empty—@endforelse</td>
    </tr>
</table>

<h2 class="sec">Jadwal Pelaksanaan</h2>
<table class="data">
    <thead><tr>
        <th width="20%">Tgl / Jam</th><th width="26%">Unit Kerja / Proses</th><th width="22%">Auditor</th><th width="16%">Auditi</th><th>Ruang Lingkup</th>
    </tr></thead>
    <tbody>
    @forelse($jadwal->visitLogs->sortBy('tanggal_jam') as $v)
        <tr>
            <td>{{ $v->tanggal_jam?->translatedFormat('d/m/Y H:i') }}</td>
            <td>{{ $jadwal->auditiUnit?->nama_unit }} — {{ $v->jenisLabel() }}</td>
            <td>{{ collect($v->peserta ?? [])->where('pihak','auditor')->pluck('nama')->implode(', ') ?: '—' }}</td>
            <td>{{ $jadwal->auditiUnit?->kode ?? $jadwal->auditiUnit?->nama_unit }}</td>
            <td>{{ $jadwal->periode->ruang_lingkup ?: '—' }}</td>
        </tr>
    @empty
        <tr>
            <td>{{ $jadwal->tanggal_pelaksanaan?->translatedFormat('d/m/Y') }} {{ substr($jadwal->jam_mulai ?? '',0,5) }}</td>
            <td>{{ $jadwal->auditiUnit?->nama_unit }}</td>
            <td>{{ $lead?->user?->nama_lengkap ?? '—' }}{{ $anggota->count() ? ', '.$anggota->pluck('user.nama_lengkap')->implode(', ') : '' }}</td>
            <td>{{ $jadwal->auditiUnit?->kode ?? '—' }}</td>
            <td>{{ $jadwal->periode->ruang_lingkup ?: '—' }}</td>
        </tr>
    @endforelse
    </tbody>
</table>

<table class="sign">
    <tr>
        <td>
            <div>&nbsp;</div>
            <div class="role">Pimpinan Auditi,</div>
            <div><strong>{{ $jadwal->auditiUnit?->pimpinan()?->nama_lengkap ?? '………………………………' }}</strong></div>
            <div class="small muted">{{ $jadwal->auditiUnit?->jabatanPimpinan() }}</div>
        </td>
        <td>
            <div>Bogor, {{ ($jadwal->tanggal_pelaksanaan ?? now())->translatedFormat('d F Y') }}</div>
            <div class="role">Ketua Auditor,</div>
            <div><strong>{{ $lead?->user?->nama_lengkap ?? '………………………………' }}</strong></div>
        </td>
    </tr>
</table>
@endsection
