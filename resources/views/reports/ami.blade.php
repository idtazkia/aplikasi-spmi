@extends('reports._layout')

@section('title', 'Laporan Audit Mutu Internal')
@section('header_section', 'AMI Periode')
@section('meta', $periode->nama.($unit ? ' &middot; Unit: '.$unit->nama_unit : ''))

@section('content')
    <table class="stat-grid">
        <tr>
            <td><div class="stat-label">Total Temuan</div><div class="stat-value">{{ $rekap['total'] }}</div></td>
            <td><div class="stat-label">KTS Major</div><div class="stat-value" style="color:#dc2626;">{{ $rekap['kts_major'] }}</div></td>
            <td><div class="stat-label">KTS Minor</div><div class="stat-value" style="color:#f07820;">{{ $rekap['kts_minor'] }}</div></td>
            <td><div class="stat-label">Observasi</div><div class="stat-value" style="color:#a16207;">{{ $rekap['observasi'] }}</div></td>
            <td><div class="stat-label">AOC</div><div class="stat-value" style="color:#0891b2;">{{ $rekap['aoc'] }}</div></td>
            <td><div class="stat-label">OFI</div><div class="stat-value" style="color:#16a34a;">{{ $rekap['ofi'] }}</div></td>
            <td><div class="stat-label">Positif</div><div class="stat-value" style="color:#16a34a;">{{ $rekap['positif'] }}</div></td>
            <td><div class="stat-label">Closed</div><div class="stat-value" style="color:#16a34a;">{{ $rekap['closed'] }}</div></td>
        </tr>
    </table>

    @forelse($perUnit as $unitNama => $rows)
        <h2>{{ $unitNama }} <span style="font-weight:normal;font-size:8pt;color:#64748b;">({{ $rows->count() }} temuan)</span></h2>
        <table>
            <thead>
                <tr>
                    <th width="4%">No</th>
                    <th width="8%">Kode</th>
                    <th width="10%">Lead Auditor</th>
                    <th width="12%">Standar</th>
                    <th width="7%">Kategori</th>
                    <th>Deskripsi Temuan</th>
                    <th width="15%">Rekomendasi</th>
                    <th width="8%">Status TL</th>
                </tr>
            </thead>
            <tbody>
                @php $no = 1; @endphp
                @foreach($rows as $r)
                    @php
                        $catCls = ['kts_major'=>'red','kts_minor'=>'orange','observasi'=>'gray','aoc'=>'blue','ofi'=>'green','positif'=>'green'][$r->kategori] ?? 'gray';
                        $statCls = ['closed'=>'green','open'=>'red','in_progress'=>'orange','overdue'=>'red'][$r->statusTl] ?? 'gray';
                    @endphp
                    <tr>
                        <td>{{ $no++ }}</td>
                        <td>{{ $r->kode }}</td>
                        <td>{{ $r->leadAuditor ?? '-' }}</td>
                        <td>{{ $r->standarNama ?? '-' }}</td>
                        <td><span class="badge badge-{{ $catCls }}">{{ $r->kategoriLabel }}</span></td>
                        <td>{!! nl2br(e(strip_tags($r->deskripsi ?? ''))) !!}</td>
                        <td>{!! nl2br(e(strip_tags($r->rekomendasi ?? ''))) !!}</td>
                        <td><span class="badge badge-{{ $statCls }}">{{ $r->statusLabel }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p style="text-align:center;color:#94a3b8;">Belum ada temuan.</p>
    @endforelse
@endsection
