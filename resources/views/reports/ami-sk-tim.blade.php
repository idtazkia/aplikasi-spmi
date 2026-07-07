@extends('reports._layout')

@section('title', 'Tim Auditor Mutu Internal')
@section('header_section', 'SK Tim Auditor AMI')
@section('meta', $periode->nama)

@section('content')
    <table style="width:100%; margin-bottom:14px;">
        <tr>
            <td style="border:none; padding:1px 0; width:22%;">Nomor SK</td>
            <td style="border:none; padding:1px 0;">: {{ $periode->sk_no ?: '………………………………' }}</td>
        </tr>
        <tr>
            <td style="border:none; padding:1px 0;">Tanggal</td>
            <td style="border:none; padding:1px 0;">: {{ $periode->sk_tanggal?->translatedFormat('d F Y') ?: '………………………………' }}</td>
        </tr>
        <tr>
            <td style="border:none; padding:1px 0;">Periode AMI</td>
            <td style="border:none; padding:1px 0;">: {{ $periode->nama }}{{ $periode->tahunAkademik ? ' — ' . $periode->tahunAkademik->nama : '' }}</td>
        </tr>
    </table>

    <p style="margin:0 0 10px 0; text-align:justify;">
        Dalam rangka pelaksanaan Audit Mutu Internal (AMI) pada periode tersebut, dengan ini ditetapkan
        susunan Tim Auditor Mutu Internal sebagai berikut:
    </p>

    <h2>Susunan Tim Auditor</h2>
    <table>
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="18%">Peran</th>
                <th>Nama</th>
                <th width="26%">Unit Kerja</th>
                <th width="16%">Kualifikasi</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @if($ketua)
            <tr>
                <td>{{ $no++ }}</td>
                <td><strong>Ketua</strong></td>
                <td>{{ $ketua->user?->nama_lengkap ?? '-' }}</td>
                <td>{{ $ketua->user?->unitKerja?->nama_unit ?? '-' }}</td>
                <td>{{ $ketua->statusLabel() }}</td>
            </tr>
            @endif
            @if($sekretaris)
            <tr>
                <td>{{ $no++ }}</td>
                <td><strong>Sekretaris</strong></td>
                <td>{{ $sekretaris->user?->nama_lengkap ?? '-' }}</td>
                <td>{{ $sekretaris->user?->unitKerja?->nama_unit ?? '-' }}</td>
                <td>{{ $sekretaris->statusLabel() }}</td>
            </tr>
            @endif
            @forelse($anggota as $a)
            <tr>
                <td>{{ $no++ }}</td>
                <td>Anggota</td>
                <td>{{ $a->user?->nama_lengkap ?? '-' }}</td>
                <td>{{ $a->user?->unitKerja?->nama_unit ?? '-' }}</td>
                <td>{{ $a->statusLabel() }}</td>
            </tr>
            @empty
            @if(!$ketua && !$sekretaris)
            <tr><td colspan="5" style="text-align:center; color:#888;">Tim auditor belum ditetapkan.</td></tr>
            @endif
            @endforelse
        </tbody>
    </table>

    <p style="margin:12px 0 0 0; text-align:justify; font-size:10px; color:#444;">
        Tim auditor bertugas menjalankan Audit Mutu Internal sesuai lingkup dan jadwal yang ditetapkan,
        dengan menjunjung prinsip independensi (auditor tidak mengaudit unit sendiri), objektivitas, dan kerahasiaan.
        Penetapan ini berlaku untuk satu kali masa penugasan audit pada periode di atas.
    </p>

    <table style="width:100%; margin-top:36px;">
        <tr>
            <td style="border:none; width:60%;"></td>
            <td style="border:none; text-align:center;">
                {{ $periode->sk_tanggal ? 'Tazkia, ' . $periode->sk_tanggal->translatedFormat('d F Y') : 'Tazkia, …………………………' }}<br>
                Ketua Lembaga Penjaminan Mutu<br><br><br><br>
                (……………………………………)
            </td>
        </tr>
    </table>
@endsection
