@extends('reports.ami-forms._form')
@section('kode', 'FM-AMI/04/00')
@section('judul', 'Log Temuan Audit')

@section('content')
<table class="fld">
    <tr>
        <td class="lbl">Periode AMI</td><td>{{ $periode->labelPeriode() }}</td>
        <td class="lbl">Tanggal</td><td>{{ optional($periode->tanggal_mulai)->translatedFormat('d M Y') }} s.d. {{ optional($periode->tanggal_selesai)->translatedFormat('d M Y') }}</td>
    </tr>
</table>

<table class="data">
    <thead><tr>
        <th width="4%">No</th><th width="22%">Sub-area (Unit Kerja)</th><th>Deskripsi / Uraian Temuan</th>
        <th width="7%">OB</th><th width="8%">Minor</th><th width="8%">Mayor</th>
    </tr></thead>
    <tbody>
    @forelse($temuans as $i => $t)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $t->jadwal?->auditiUnit?->nama_unit ?? '—' }}</td>
            <td>{{ $t->kode_temuan ? '['.$t->kode_temuan.'] ' : '' }}{{ $t->deskripsi_temuan }}</td>
            <td class="center">{{ in_array($t->kategori, ['observasi','aoc','ofi']) ? '✓' : '' }}</td>
            <td class="center">{{ $t->kategori === 'kts_minor' ? '✓' : '' }}</td>
            <td class="center">{{ $t->kategori === 'kts_major' ? '✓' : '' }}</td>
        </tr>
    @empty
        <tr><td colspan="6" class="center muted">Belum ada temuan pada periode ini.</td></tr>
    @endforelse
    </tbody>
</table>
<p class="small muted">Keterangan: OB = Observasi/Area of Concern/OFI · Minor = KTS Minor · Mayor = KTS Major. Total temuan: {{ count($temuans) }}.</p>

<table class="sign">
    <tr>
        <td>
            <div class="role">Pimpinan Auditi,</div>
            <div><strong>………………………………</strong></div>
        </td>
        <td>
            <div>Bogor, {{ now()->translatedFormat('d F Y') }}</div>
            <div class="role">Ketua Auditor,</div>
            <div><strong>{{ $periode->ketuaTim->first()?->user?->nama_lengkap ?? '………………………………' }}</strong></div>
        </td>
    </tr>
</table>
@endsection
