{{-- Isi PTK satu temuan (dipakai oleh ptk.blade.php & ptk-jadwal.blade.php). Var: $temuan --}}
@php
    $jadwal = $temuan->jadwal;
    $auditiUnit = $jadwal?->auditiUnit;
    $lead = $jadwal?->auditors->firstWhere('pivot.role', 'lead');
    $anggota = $jadwal?->auditors->where('pivot.role', 'member') ?? collect();
    $pimpinanAuditi = $auditiUnit?->pimpinan();
    $jabatanAuditi = $auditiUnit?->jabatanPimpinan() ?? '—';
    $rtl = $temuan->carRtls->sortByDesc('id')->first();
    $kat = $temuan->kategori;
    $ta = $jadwal?->periode?->tahunAkademik;
    $periodeAudit = $ta ? 'Tahun Akademik ' . $ta->nama : '—';

    // Ruang lingkup PTK = standar mutu yang menjadi objek temuan ini (bukan seluruh lingkup jadwal).
    $scope = $temuan->standarMutu ? collect([$temuan->standarMutu]) : collect();

    // Standar/Kriteria/Referensi baku institusi.
    $referensi = [
        'Permendiktisaintek Nomor 39 Tahun 2025',
        'Standar SPMI Universitas Islam Tazkia',
        'Manual PPEPP',
        'Renstra Fakultas',
        'Renstra Program Studi',
        'SOP Akademik',
        'IKU Perguruan Tinggi',
    ];
@endphp
<table class="fld">
    <tr>
        <td class="lbl">Area Audit</td><td>{{ $auditiUnit?->nama_unit ?? '—' }}</td>
        <td class="lbl">Tanggal Audit</td><td>{{ $jadwal?->tanggal_pelaksanaan?->translatedFormat('d F Y') ?? '………' }}</td>
    </tr>
    <tr>
        <td class="lbl">Auditi</td><td>{{ $jabatanAuditi }}</td>
        <td class="lbl">No. PTK</td><td><strong>{{ $temuan->nomorPtk() }}</strong></td>
    </tr>
    <tr>
        <td class="lbl">Periode Audit</td><td>{{ $periodeAudit }}</td>
        <td class="lbl">Ketua Auditor</td><td>{{ $lead?->user?->nama_lengkap ?? '—' }}</td>
    </tr>
    <tr>
        <td class="lbl">Ruang Lingkup</td>
        <td colspan="3">@forelse($scope as $s){{ $s->kode }} — {{ $s->nama }}@if(!$loop->last)<br>@endif @empty—@endforelse</td>
    </tr>
    <tr>
        <td class="lbl">Anggota Auditor</td><td colspan="3">@forelse($anggota as $a){{ $a->user?->nama_lengkap }}@if(!$loop->last), @endif @empty—@endforelse</td>
    </tr>
    <tr>
        <td class="lbl">Distribusi</td>
        <td colspan="3">[ ✓ ] Auditi &nbsp;&nbsp; [ ✓ ] Auditor &nbsp;&nbsp; [ ✓ ] LPM &nbsp;&nbsp; [ ✓ ] Arsip</td>
    </tr>
</table>

<table class="fld">
    <tr><td class="lbl">Standar / Kriteria / Referensi</td><td>
        <strong>{{ $temuan->klausul_dilanggar ?: ($temuan->standarMutu ? $temuan->standarMutu->kode . ' — ' . $temuan->standarMutu->nama : '—') }}</strong>
        <div class="small" style="margin-top:3px;">Referensi: {{ implode(' · ', $referensi) }}</div>
    </td></tr>
    <tr><td class="lbl">Deskripsi Kondisi</td><td>{{ $temuan->checklist?->temuan_auditor ?: ($temuan->deskripsi_temuan ?: '—') }}</td></tr>
    <tr><td class="lbl">Akar Penyebab</td><td>{{ $temuan->akar_masalah ?: '—' }}</td></tr>
    <tr><td class="lbl">Akibat</td><td>{{ $temuan->dampak ?: '—' }}</td></tr>
    <tr><td class="lbl">Rekomendasi</td><td>{{ $temuan->rekomendasi ?: '—' }}</td></tr>
    <tr><td class="lbl">Kategori</td><td>
        [{!! $kat === 'observasi' ? '✓' : '&nbsp;&nbsp;' !!}] Observasi &nbsp;&nbsp;
        [{!! $kat === 'kts_minor' ? '✓' : '&nbsp;&nbsp;' !!}] KTS Minor &nbsp;&nbsp;
        [{!! $kat === 'kts_major' ? '✓' : '&nbsp;&nbsp;' !!}] KTS Major
        @if(in_array($kat, ['aoc','ofi']))&nbsp;&nbsp; [✓] {{ $temuan->kategoriLabel() }}@endif
    </td></tr>
</table>

<h2 class="sec">Rencana Tindakan Koreksi (diisi Auditi)</h2>
<table class="fld">
    <tr><td class="lbl">Rencana Perbaikan</td><td colspan="3">{{ $rtl?->rencana_tindak_lanjut ?: '………………………………………………………………' }}</td></tr>
    <tr>
        <td class="lbl">Jadwal Perbaikan</td><td>{{ $rtl?->target_selesai?->translatedFormat('d F Y') ?? '………………' }}</td>
        <td class="lbl">Penanggung Jawab</td><td>{{ $jabatanAuditi }}</td>
    </tr>
    <tr>
        <td class="lbl">Batas Waktu Closing<br><span class="small muted">(ditetapkan auditor)</span></td>
        <td>{{ $temuan->deadline_closing?->translatedFormat('d F Y') ?? '………………' }}</td>
        <td class="lbl">Status</td><td>{{ $rtl?->statusLabel() ?? $temuan->statusLabel() }}</td>
    </tr>
</table>

{{-- Bagian persetujuan dijaga tetap satu halaman (judul + semua tanda tangan). --}}
<div style="page-break-inside: avoid;">
<h2 class="sec">Tempat Persetujuan</h2>
<table class="sign">
    <tr>
        <td>
            <div class="role">Pimpinan Auditi,</div>
            <div><strong>{{ $pimpinanAuditi?->nama_lengkap ?? '………………………………' }}</strong></div>
            <div class="small muted">{{ $jabatanAuditi }}</div>
        </td>
        <td>
            <div>Bogor, {{ ($jadwal?->tanggal_pelaksanaan ?? now())->translatedFormat('d F Y') }}</div>
            <div class="role">Ketua Auditor,</div>
            <div><strong>{{ $lead?->user?->nama_lengkap ?? '………………………………' }}</strong></div>
        </td>
    </tr>
</table>
<table class="sign" style="margin-top:14px;">
    <tr>
        <td width="55%">&nbsp;</td>
        <td>
            <div class="role">Direview oleh, Kepala LPM,</div>
            <div><strong>{{ ($kepalaLpm ?? null)?->nama_lengkap ?? '………………………………' }}</strong></div>
        </td>
    </tr>
</table>
</div>
