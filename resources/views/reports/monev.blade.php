@extends('reports._layout')

@section('title', 'Laporan Monitoring & Evaluasi')
@section('header_section', 'Monev SPMI')
@section('meta', 'Periode: '.$periode->nama.($unit ? ' &middot; Unit: '.$unit->nama_unit : ''))

@section('content')
    <table class="stat-grid">
        <tr>
            <td><div class="stat-label">Total Indikator</div><div class="stat-value">{{ $rekap['total'] }}</div></td>
            <td><div class="stat-label">Memenuhi</div><div class="stat-value" style="color:#16a34a;">{{ $rekap['memenuhi'] }}</div></td>
            <td><div class="stat-label">Melampaui</div><div class="stat-value" style="color:#0d9488;">{{ $rekap['melampaui'] }}</div></td>
            <td><div class="stat-label">Belum Memenuhi</div><div class="stat-value" style="color:#f07820;">{{ $rekap['belum_memenuhi'] }}</div></td>
            <td><div class="stat-label">Menyimpang</div><div class="stat-value" style="color:#dc2626;">{{ $rekap['menyimpang'] }}</div></td>
            <td><div class="stat-label">Belum Dinilai</div><div class="stat-value" style="color:#64748b;">{{ $rekap['belum_dinilai'] }}</div></td>
            <td><div class="stat-label">Belum Diisi</div><div class="stat-value" style="color:#94a3b8;">{{ $rekap['belum_diisi'] }}</div></td>
            <td><div class="stat-label">Rerata Capaian</div><div class="stat-value">{{ $rekap['avg_capaian'] }}%</div></td>
        </tr>
    </table>

    @forelse($perUnit as $unitNama => $rows)
        <h2>{{ $unitNama }} <span style="font-weight:normal;font-size:8pt;color:#64748b;">({{ $rows->count() }} indikator)</span></h2>
        <table>
            <thead>
                <tr>
                    <th width="4%">No</th>
                    <th width="20%">Indikator</th>
                    <th width="16%">Sasaran</th>
                    <th width="14%">Standar</th>
                    <th width="8%">Target</th>
                    <th width="8%">Capaian</th>
                    <th width="8%">% Cap</th>
                    <th width="9%">Status</th>
                    <th>Analisis</th>
                </tr>
            </thead>
            <tbody>
                @php $no = 1; @endphp
                @foreach($rows as $r)
                    @php
                        $cls = !$r->terisi ? 'gray' : (['memenuhi'=>'green','melampaui'=>'blue','belum_memenuhi'=>'orange','menyimpang'=>'red'][$r->status_capaian] ?? 'gray');
                    @endphp
                    <tr @style(['color:#94a3b8;font-style:italic;' => !$r->terisi])>
                        <td>{{ $no++ }}</td>
                        <td>{{ $r->indikator }}</td>
                        <td>{{ $r->sasaran ?? '-' }}</td>
                        <td>{{ $r->standarNama ?? '-' }}</td>
                        <td>{{ $r->target }} {{ $r->terisi ? $r->satuan : '' }}</td>
                        <td>{{ $r->capaian }} {{ $r->terisi ? $r->satuan : '' }}</td>
                        <td>{{ $r->persen_capaian !== null ? $r->persen_capaian.'%' : '-' }}</td>
                        <td><span class="badge badge-{{ $cls }}">{{ $r->statusLabel }}</span></td>
                        <td>{{ strip_tags($r->analisis ?? '') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p style="text-align:center;color:#94a3b8;">Belum ada indikator utk unit ini.</p>
    @endforelse
@endsection
