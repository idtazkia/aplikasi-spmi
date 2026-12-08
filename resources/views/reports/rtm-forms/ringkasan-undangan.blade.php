@extends('reports.ami-forms._form')
@section('kode', 'TAZ.RTM/Undangan')
@section('judul', 'Agenda Rapat Tinjauan Manajemen (RTM)')

@section('content')
<table class="fld">
    <tr>
        <td class="lbl">Nama Rapat</td><td>{{ $rtm->nama }}</td>
        <td class="lbl">Hari / Tanggal</td><td>{{ $rtm->tanggal ? $rtm->rentangTanggalLabel() : '………' }}</td>
    </tr>
    <tr>
        <td class="lbl">Waktu</td><td>{{ $rtm->jamSeragamLabel() ? $rtm->jamSeragamLabel() . ' WIB' : ($rtm->isMultiHari() ? 'beda tiap hari (lihat kolom Tanggal)' : '………') }}</td>
        <td class="lbl">Tempat</td><td>{{ $rtm->tempat ?: '—' }}</td>
    </tr>
</table>

<h2 class="sec">Agenda Rapat</h2>
<table class="data">
    <thead><tr>
        <th width="6%">No</th>
        @if($rtm->isMultiHari())<th width="16%">Tanggal</th>@endif
        <th>Topik</th><th width="20%">Presenter</th><th width="12%">Durasi</th>
    </tr></thead>
    <tbody>
    @forelse(collect($rtm->agenda ?? []) as $i => $ag)
        <tr>
            <td>{{ $ag['nomor'] ?? $i + 1 }}</td>
            @if($rtm->isMultiHari())
            @php $tglAgenda = ($ag['tanggal'] ?? $rtm->tanggal->format('Y-m-d')); @endphp
            <td>
                {{ \Illuminate\Support\Carbon::parse($tglAgenda)->translatedFormat('d M Y') }}
                @if($jamAgenda = $rtm->jamLabelUntukTanggal($tglAgenda))
                <br><span class="small muted">{{ $jamAgenda }}</span>
                @endif
            </td>
            @endif
            <td>{{ is_array($ag) ? ($ag['topik'] ?? '') : $ag }}</td>
            <td>{{ $ag['presenter'] ?? '—' }}</td>
            <td>{{ !empty($ag['durasi_menit']) ? $ag['durasi_menit'] . ' menit' : '—' }}</td>
        </tr>
    @empty
        <tr><td colspan="{{ $rtm->isMultiHari() ? 5 : 4 }}" class="center muted">Belum ada agenda.</td></tr>
    @endforelse
    </tbody>
</table>

<h2 class="sec">Deskripsi &amp; Input Review</h2>
<table class="fld">
    @if($rtm->deskripsi)
    <tr><td class="lbl">Deskripsi</td><td>{!! nl2br(e($rtm->deskripsi)) !!}</td></tr>
    @endif
    <tr>
        <td class="lbl">Input Review SPMI</td>
        <td>
            Hasil AMI periode sebelumnya; Hasil monitoring &amp; evaluasi; Pencapaian sasaran mutu;
            Status RTL temuan audit; Survei kepuasan stakeholder.
        </td>
    </tr>
</table>

@if($rtm->notaDinas->isNotEmpty())
<h2 class="sec">Surat/Nota Dinas</h2>
<p class="small muted">{{ $rtm->notaDinas->count() }} berkas surat/nota dinas dilampirkan terpisah pada email ini: {{ $rtm->notaDinas->map(fn ($d) => $d->namaFileTampil())->implode(', ') }}.</p>
@endif
@endsection
