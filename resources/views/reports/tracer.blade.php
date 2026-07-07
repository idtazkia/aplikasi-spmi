@extends('reports._layout')

@section('title', 'Laporan Tracer Study Alumni')
@section('header_section', 'Tracer Study')
@section('meta', 'Tahun Lulus: '.$tahun)

@section('content')
    <table class="stat-grid">
        <tr>
            <td><div class="stat-label">Total Alumni</div><div class="stat-value">{{ $rekap['total'] }}</div></td>
            <td><div class="stat-label">Bekerja</div><div class="stat-value" style="color:#16a34a;">{{ $rekap['bekerja'] }}</div></td>
            <td><div class="stat-label">Wirausaha</div><div class="stat-value" style="color:#7c3aed;">{{ $rekap['wirausaha'] }}</div></td>
            <td><div class="stat-label">Studi Lanjut</div><div class="stat-value" style="color:#0ea5e9;">{{ $rekap['studi_lanjut'] }}</div></td>
            <td><div class="stat-label">Belum Bekerja</div><div class="stat-value" style="color:#dc2626;">{{ $rekap['belum'] }}</div></td>
        </tr>
        <tr>
            <td colspan="2"><div class="stat-label">Rerata Masa Tunggu</div><div class="stat-value">{{ $rekap['avg_masa'] }} bulan</div></td>
            <td colspan="3"><div class="stat-label">Rerata Gaji Pertama</div><div class="stat-value">Rp {{ number_format($rekap['avg_gaji'], 0, ',', '.') }}</div></td>
        </tr>
    </table>

    <h2>Daftar Alumni</h2>
    <table>
        <thead>
            <tr>
                <th width="3%">No</th>
                <th width="9%">NIM</th>
                <th>Nama</th>
                <th>Prodi</th>
                <th width="6%">IPK</th>
                <th width="11%">Status</th>
                <th>Posisi</th>
                <th>Perusahaan</th>
                <th width="7%">Masa Tunggu</th>
                <th width="11%">Gaji</th>
            </tr>
        </thead>
        <tbody>
            @forelse($alumni as $i => $a)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $a->nim }}</td>
                    <td>{{ $a->nama_lengkap }}</td>
                    <td>{{ $a->programStudi?->nama ?? '-' }}</td>
                    <td>{{ $a->ipk }}</td>
                    <td>{{ $a->status_pekerjaan }}</td>
                    <td>{{ $a->posisi_pekerjaan }}</td>
                    <td>{{ $a->nama_perusahaan }}</td>
                    <td>{{ $a->masa_tunggu_bulan ? $a->masa_tunggu_bulan.' bln' : '-' }}</td>
                    <td>{{ $a->gaji_pertama ? 'Rp '.number_format($a->gaji_pertama, 0, ',', '.') : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="10" style="text-align:center;color:#94a3b8;">Belum ada data alumni untuk tahun {{ $tahun }}.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
