@extends('reports.ami-forms._form')
@section('kode', $kode ?? 'FM-AMI/06/00')
@section('judul', 'Monitoring Rencana Tindak Lanjut (RTL) AMI')

@section('content')
<style>
    table.data { table-layout: fixed; }
    table.data td { word-wrap: break-word; overflow-wrap: break-word; }
    table.data th { background: #f7c99b !important; color: #111827; }
    table.data td.nocol { vertical-align: middle; text-align: center; font-style: italic; font-size: 8pt; }
</style>
<table class="fld">
    <tr>
        <td class="lbl">Tahun Akademik</td><td>{{ $periode->tahunAkademik?->nama ?? '—' }}</td>
        <td class="lbl">Periode AMI</td><td>{{ $periode->nama }}</td>
    </tr>
    @if($unit)
    <tr><td class="lbl">Unit</td><td colspan="3">{{ $unit->nama_unit }}</td></tr>
    @endif
</table>

<table class="data">
    <thead>
        <tr>
            <th width="10%">No</th>
            <th>Lingkup RTL</th>
            <th width="4%">*M</th><th width="4%">*MP</th><th width="4%">*BM</th><th width="4%">*MY</th>
            <th width="9%">Status</th>
            <th width="10%">PIC</th>
            <th width="13%">Kode</th>
        </tr>
    </thead>
    <tbody>
    @forelse($rows as $i => $r)
        <tr>
            <td class="center">{{ $i + 1 }}</td>
            <td>{{ $r->lingkup }}</td>
            <td class="center">{{ $r->pemenuhan === 'memenuhi' ? 'V' : '' }}</td>
            <td class="center">{{ $r->pemenuhan === 'melampaui' ? 'V' : '' }}</td>
            <td class="center">{{ $r->pemenuhan === 'belum_memenuhi' ? 'V' : '' }}</td>
            <td class="center">{{ $r->pemenuhan === 'menyimpang' ? 'V' : '' }}</td>
            <td class="center">{{ $r->statusLabel }}</td>
            <td>{{ $r->pic ?? '…………' }}</td>
            <td class="small">{{ $r->kode }}</td>
        </tr>
    @empty
        <tr><td colspan="9" class="center muted">Belum ada temuan/RTL pada periode ini.</td></tr>
    @endforelse
    </tbody>
</table>
<p class="small muted">
    Kode: (kode semester)-(AMI)-(unit auditee)-(no urut).<br>
    Berikan tanda centang jika: *M = Memenuhi &nbsp;&nbsp; *MP = Melampaui &nbsp;&nbsp; *BM = Belum Memenuhi &nbsp;&nbsp; *MY = Menyimpang.
    Status: Open / Sedang Berjalan / Closed / Overdue.
</p>

<table class="sign">
    <tr>
        <td>
            <div class="role">Pengendali RTL,<br>SPMI/LPM</div>
            <div><strong>………………………………</strong></div>
        </td>
        <td>
            <div>Bogor, {{ now()->translatedFormat('d F Y') }}</div>
            <div class="role">Penanggung Jawab RTL,</div>
            <div><strong>………………………………</strong></div>
        </td>
    </tr>
</table>
@endsection
