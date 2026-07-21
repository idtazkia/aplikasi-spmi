@extends('reports._layout')

@section('title', 'Laporan Audit Mutu Internal')
@section('header_section', 'AMI Periode')
@section('meta', $periode->nama)

@section('content')
    <table class="stat-grid">
        <tr>
            <td><div class="stat-label">Total Temuan</div><div class="stat-value">{{ $rekap['total'] }}</div></td>
            <td><div class="stat-label">Major</div><div class="stat-value" style="color:#dc2626;">{{ $rekap['major'] }}</div></td>
            <td><div class="stat-label">Minor</div><div class="stat-value" style="color:#f07820;">{{ $rekap['minor'] }}</div></td>
            <td><div class="stat-label">Observasi</div><div class="stat-value" style="color:#0ea5e9;">{{ $rekap['observasi'] }}</div></td>
            <td><div class="stat-label">Open / Sedang Berjalan</div><div class="stat-value" style="color:#f07820;">{{ $rekap['open'] }}</div></td>
            <td><div class="stat-label">Closed</div><div class="stat-value" style="color:#16a34a;">{{ $rekap['closed'] }}</div></td>
        </tr>
    </table>

    <h2>Daftar Temuan Audit</h2>
    <table>
        <thead>
            <tr>
                <th width="3%">No</th>
                <th width="8%">Kode</th>
                <th width="11%">Auditee</th>
                <th width="10%">Lead Auditor</th>
                <th width="10%">Standar</th>
                <th width="6%">Kategori</th>
                <th>Deskripsi Temuan</th>
                <th width="16%">Rekomendasi</th>
                <th width="7%">Status TL</th>
            </tr>
        </thead>
        <tbody>
            @forelse($temuans as $i => $t)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $t->nomorPtk() }}</td>
                    <td>{{ $t->jadwal?->auditiUnit?->nama_unit ?? '-' }}<br><span style="font-size:8px;color:#64748b">PJ: {{ $t->penanggungJawab() }}</span></td>
                    <td>{{ $t->jadwal?->leadAuditor?->nama_lengkap ?? '-' }}</td>
                    <td>{{ $t->standarMutu?->nama ?? '-' }}</td>
                    <td>
                        <span class="badge badge-{{ ['major'=>'red','minor'=>'orange','observasi'=>'blue'][$t->kategori] ?? 'gray' }}">
                            {{ strtoupper($t->kategori) }}
                        </span>
                    </td>
                    <td>{!! nl2br(e(strip_tags($t->deskripsi_temuan ?? ''))) !!}</td>
                    <td>{!! nl2br(e(strip_tags($t->rekomendasi ?? ''))) !!}</td>
                    <td>
                        <span class="badge badge-{{ ['closed'=>'green','open'=>'red','in_progress'=>'orange'][$t->status_tindak_lanjut] ?? 'gray' }}">
                            {{ $t->status_tindak_lanjut }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center;color:#94a3b8;">Belum ada temuan.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
