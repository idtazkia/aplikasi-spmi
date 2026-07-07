@extends('reports.ami-forms._form')
@section('kode', 'FM-AMI/02/00')
@section('judul', 'Checklist Audit Mutu Internal')

@section('content')
@php
    $lead = $jadwal->auditors->firstWhere('pivot.role', 'lead');
    $anggota = $jadwal->auditors->where('pivot.role', 'member');
    $standars = $jadwal->scopeStandars();
@endphp
<table class="fld">
    <tr>
        <td class="lbl">Auditi</td><td>{{ $jadwal->auditiUnit?->nama_unit ?? '—' }}</td>
        <td class="lbl">Tanggal</td><td>{{ $jadwal->tanggal_pelaksanaan?->translatedFormat('d F Y') ?? '………………' }}</td>
    </tr>
    <tr>
        <td class="lbl">Standar</td><td>@forelse($standars as $s){{ $s->kode }}@if(!$loop->last), @endif @empty Seluruh standar lingkup @endforelse</td>
        <td class="lbl">Lokasi</td><td>{{ $jadwal->ruangan ?: '—' }}</td>
    </tr>
    <tr>
        <td class="lbl">Auditor</td><td colspan="3">{{ $lead?->user?->nama_lengkap ?? '—' }} (Ketua){{ $anggota->count() ? ', '.$anggota->pluck('user.nama_lengkap')->implode(', ') : '' }}</td>
    </tr>
</table>

<table class="data">
    <thead><tr>
        <th width="4%">No</th><th width="44%">Pertanyaan</th><th width="22%">Referensi</th><th>Bukti / Keterangan</th>
    </tr></thead>
    <tbody>
    @forelse($jadwal->checklists as $c)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ $c->pertanyaan }}</td>
            <td>{{ $c->standarMutu?->kode ?? '' }}@if($c->kriteria_pemenuhan)<br><span class="small muted">{{ $c->kriteria_pemenuhan }}</span>@endif</td>
            <td>{{ $c->jawaban_auditi ?: '' }}@if($c->temuan_auditor)<br><span class="small">Catatan auditor: {{ $c->temuan_auditor }}</span>@endif</td>
        </tr>
    @empty
        <tr><td colspan="4" class="center muted">Belum ada butir checklist.</td></tr>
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
