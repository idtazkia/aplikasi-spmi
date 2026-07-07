@extends('reports.ami-forms._form')
@section('kode', 'FM-AMI/05/00')
@section('judul', 'Daftar Hadir Pelaksanaan Audit Mutu Internal')

@section('content')
@php $lead = $jadwal->auditors->firstWhere('pivot.role', 'lead'); @endphp

@forelse($jadwal->visitLogs as $v)
    <table class="fld">
        <tr>
            <td class="lbl">Bagian</td><td>{{ $jadwal->auditiUnit?->nama_unit ?? '—' }}</td>
            <td class="lbl">Agenda</td><td>{{ $v->jenisLabel() }}</td>
        </tr>
        <tr>
            <td class="lbl">Hari / Tanggal</td><td>{{ $v->tanggal_jam?->translatedFormat('l, d F Y') ?? '………' }}</td>
            <td class="lbl">Tempat</td><td>{{ $jadwal->ruangan ?: '—' }}</td>
        </tr>
    </table>
    <table class="data">
        <thead><tr><th width="5%">No</th><th width="42%">Nama</th><th width="33%">Jabatan</th><th>Tanda Tangan</th></tr></thead>
        <tbody>
        @forelse(collect($v->peserta ?? []) as $i => $p)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $p['nama'] ?? '' }} <span class="small muted">({{ ($p['pihak'] ?? '') === 'auditor' ? 'Auditor' : 'Auditi' }})</span></td>
                <td>{{ $p['jabatan'] ?? '' }}</td>
                <td>{{ ($i % 2 === 0) ? '' : '' }}</td>
            </tr>
        @empty
            @for($n = 1; $n <= 5; $n++)<tr><td>{{ $n }}</td><td></td><td></td><td></td></tr>@endfor
        @endforelse
        </tbody>
    </table>
    @if(!$loop->last)<div style="height:8px;"></div>@endif
@empty
    <table class="fld">
        <tr>
            <td class="lbl">Bagian</td><td>{{ $jadwal->auditiUnit?->nama_unit ?? '—' }}</td>
            <td class="lbl">Hari / Tanggal</td><td>{{ $jadwal->tanggal_pelaksanaan?->translatedFormat('l, d F Y') ?? '………' }}</td>
        </tr>
        <tr><td class="lbl">Tempat</td><td colspan="3">{{ $jadwal->ruangan ?: '—' }}</td></tr>
    </table>
    <table class="data">
        <thead><tr><th width="5%">No</th><th width="42%">Nama</th><th width="33%">Jabatan</th><th>Tanda Tangan</th></tr></thead>
        <tbody>@for($n = 1; $n <= 8; $n++)<tr><td>{{ $n }}</td><td></td><td></td><td></td></tr>@endfor</tbody>
    </table>
@endforelse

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
