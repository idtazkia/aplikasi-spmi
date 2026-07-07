@extends('reports._layout')

@section('title', 'Laporan Monitoring & Evaluasi')
@section('header_section', 'Monev SPMI')
@section('meta', 'Periode: '.$periode->nama)

@section('content')
    <table class="stat-grid">
        <tr>
            <td><div class="stat-label">Total Sasaran</div><div class="stat-value">{{ $rekap['total'] }}</div></td>
            <td><div class="stat-label">Memenuhi</div><div class="stat-value" style="color:#16a34a;">{{ $rekap['memenuhi'] }}</div></td>
            <td><div class="stat-label">Melampaui</div><div class="stat-value" style="color:#0d9488;">{{ $rekap['melampaui'] }}</div></td>
            <td><div class="stat-label">Belum Memenuhi</div><div class="stat-value" style="color:#f07820;">{{ $rekap['belum_memenuhi'] }}</div></td>
            <td><div class="stat-label">Menyimpang</div><div class="stat-value" style="color:#dc2626;">{{ $rekap['menyimpang'] }}</div></td>
            <td><div class="stat-label">Rerata Capaian</div><div class="stat-value">{{ $rekap['avg_capaian'] }}%</div></td>
        </tr>
    </table>

    <h2>Detail Capaian Sasaran Mutu</h2>
    <table>
        <thead>
            <tr>
                <th width="3%">No</th>
                <th width="18%">Indikator</th>
                <th width="14%">Sasaran</th>
                <th width="12%">Standar</th>
                <th width="11%">Unit</th>
                <th width="7%">Target</th>
                <th width="7%">Capaian</th>
                <th width="7%">% Cap</th>
                <th width="8%">Status</th>
                <th>Analisis</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pelaksanaans as $i => $p)
                @php
                    $cls = ['memenuhi'=>'green','melampaui'=>'blue','belum_memenuhi'=>'orange','menyimpang'=>'red'][$p->status_capaian] ?? 'gray';
                @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $p->indikator }}</td>
                    <td>{{ $p->sasaranMutu?->nama ?? '-' }}</td>
                    <td>{{ $p->standarMutu?->nama ?? '-' }}</td>
                    <td>{{ $p->unitKerja?->nama ?? '-' }}</td>
                    <td>{{ $p->target }} {{ $p->satuan }}</td>
                    <td>{{ $p->capaian }} {{ $p->satuan }}</td>
                    <td>{{ $p->persen_capaian }}%</td>
                    <td><span class="badge badge-{{ $cls }}">{{ $p->statusLabel() }}</span></td>
                    <td>{{ strip_tags($p->analisis ?? '') }}</td>
                </tr>
            @empty
                <tr><td colspan="10" style="text-align:center;color:#94a3b8;">Belum ada data monev.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
