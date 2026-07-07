@extends('reports._layout')

@section('title', 'Laporan IKM (Indeks Kepuasan Masyarakat)')
@section('header_section', 'Survei Kepuasan')
@section('meta', $template->nama . ' • Kode: ' . $template->kode)

@section('content')
    @php
        $mutuAggregat = $ikmAggregate === null ? '-' : match(true) {
            $ikmAggregate >= 88.31 => 'A (Sangat Baik)',
            $ikmAggregate >= 76.61 => 'B (Baik)',
            $ikmAggregate >= 65.00 => 'C (Kurang Baik)',
            default                => 'D (Tidak Baik)',
        };
    @endphp

    <table class="stat-grid">
        <tr>
            <td><div class="stat-label">IKM Agregat</div><div class="stat-value">{{ $ikmAggregate ? round($ikmAggregate, 2) : '-' }}</div></td>
            <td><div class="stat-label">Mutu Pelayanan</div><div class="stat-value" style="font-size:13pt;">{{ $mutuAggregat }}</div></td>
            <td><div class="stat-label">Total Pertanyaan</div><div class="stat-value">{{ $template->pertanyaans->count() }}</div></td>
        </tr>
    </table>

    <h2>Per-Pertanyaan</h2>
    <table>
        <thead>
            <tr>
                <th width="3%">No</th>
                <th>Pertanyaan</th>
                <th width="7%">N</th>
                <th width="10%">Mean (1-4)</th>
                <th width="10%">IKM</th>
                <th width="15%">Mutu</th>
            </tr>
        </thead>
        <tbody>
            @foreach($pertanyaanStats as $i => $stat)
                @php
                    $m = $stat['ikm'];
                    $mutu = $m === null ? '-' : match(true) {
                        $m >= 88.31 => 'A',
                        $m >= 76.61 => 'B',
                        $m >= 65.00 => 'C',
                        default     => 'D',
                    };
                    $cls = ['A'=>'green','B'=>'blue','C'=>'orange','D'=>'red'][$mutu] ?? 'gray';
                @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ strip_tags($stat['pertanyaan']->pertanyaan ?? '') }}</td>
                    <td>{{ $stat['count'] }}</td>
                    <td>{{ $stat['mean'] ?? '-' }}</td>
                    <td>{{ $stat['ikm'] ?? '-' }}</td>
                    <td><span class="badge badge-{{ $cls }}">{{ $mutu }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="margin-top:14px;font-size:9pt;color:#64748b;">
        <strong>Konversi PermenPAN-RB 14/2017:</strong> IKM = (Mean × 25). Skala mutu: A ≥ 88.31 • B ≥ 76.61 • C ≥ 65.00 • D &lt; 65.00.
    </div>
@endsection
