@extends('reports.ami-forms._form')
@section('kode', 'TAZ.RTM/FM.02')
@section('judul', 'Monitoring Rencana Tindak Lanjut (RTL) RTM')

@section('content')
<table class="fld">
    <tr>
        <td class="lbl">RTM</td><td>{{ $rtm->nama }}</td>
        <td class="lbl">Tahun Akademik</td><td>{{ $rtm->tahunAkademik?->nama ?? '—' }}</td>
    </tr>
    <tr>
        <td class="lbl">Tanggal RTM</td><td>{{ $rtm->tanggal?->translatedFormat('d F Y') ?? '—' }}</td>
        <td class="lbl">Pemimpin Rapat</td><td>{{ $rtm->pemimpinRapat?->nama_lengkap ?? '—' }}</td>
    </tr>
</table>

<table class="data">
    <thead><tr>
        <th width="4%">No</th><th width="30%">Lingkup RTL</th>
        <th width="6%" class="center">*M</th><th width="6%" class="center">*ML</th><th width="6%" class="center">*BM</th><th width="6%" class="center">*MY</th>
        <th width="11%" class="center">Status</th><th width="13%">PIC</th><th>Kode</th>
    </tr></thead>
    <tbody>
    @forelse($rtm->keputusans->sortBy('nomor') as $i => $k)
        @php
            $st = $k->status_tindak_lanjut;
            $m  = $st === 'closed';                    // Memenuhi — RTL terpenuhi/selesai
            $ml = false;                               // Melampaui — kolom cadangan (jarang untuk RTL)
            $bm = in_array($st, ['open', 'in_progress']); // Belum Memenuhi — belum/masih proses
            $my = $st === 'overdue';                   // Menyimpang — melewati tenggat (menyimpang dari rencana)
            $status = $st === 'closed' ? 'CLOSE' : ($st === 'overdue' ? 'TOLERAN' : 'OPEN');
            $unitKode = $k->picUnit?->kode ?? $k->picUnit?->nama_unit ?? 'UNIT';
            $kode = ($rtm->tahunAkademik?->nama ?? 'TA') . '-RTM-' . $unitKode . '-' . ($k->nomor ?: $i + 1);
        @endphp
        <tr>
            <td>{{ $k->nomor ?: $i + 1 }}</td>
            <td>{{ $k->topik }}@if($k->keputusan)<br><span class="small muted">{{ $k->keputusan }}</span>@endif</td>
            <td class="center">{{ $m ? 'V' : '' }}</td>
            <td class="center">{{ $ml ? 'V' : '' }}</td>
            <td class="center">{{ $bm ? 'V' : '' }}</td>
            <td class="center">{{ $my ? 'V' : '' }}</td>
            <td class="center">{{ $status }}</td>
            <td>{{ $k->picUser?->nama_lengkap ?? $k->picUnit?->nama_unit ?? '—' }}</td>
            <td class="small">{{ $kode }}</td>
        </tr>
    @empty
        <tr><td colspan="9" class="center muted">Belum ada RTL.</td></tr>
    @endforelse
    </tbody>
</table>
<p class="small muted">
    Keterangan: <strong>*M</strong> = Memenuhi · <strong>*ML</strong> = Melampaui ·
    <strong>*BM</strong> = Belum Memenuhi (termasuk masih proses) · <strong>*MY</strong> = Menyimpang (lewat tenggat).
    Status: OPEN / TOLERAN / CLOSE.
    Kode: (Tahun Akademik)-(RTM)-(unit)-(no urut).
</p>

<table class="sign">
    <tr>
        <td width="55%">&nbsp;</td>
        <td>
            <div>Bogor, {{ now()->translatedFormat('d F Y') }}</div>
            <div class="role">Mengetahui, Ketua LPM/SPMI,</div>
            <div><strong>………………………………</strong></div>
        </td>
    </tr>
</table>
@endsection
