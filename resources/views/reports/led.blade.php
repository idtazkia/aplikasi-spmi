@extends('reports._layout')

@section('title', 'Laporan Evaluasi Diri (LED)')
@section('header_section', 'Akreditasi — LED')
@section('meta', $proses->programStudi?->nama . ' • ' . $proses->instrument?->nama)

@section('content')
    <h2>Informasi Proses</h2>
    <table>
        <tr><td width="25%"><strong>Nama Proses</strong></td><td>{{ $proses->nama }}</td></tr>
        <tr><td><strong>Tahap</strong></td><td>{{ $proses->tahapLabel() }}</td></tr>
        <tr><td><strong>Pengajuan</strong></td><td>{{ $proses->tanggal_pengajuan?->translatedFormat('d F Y') ?? '-' }}</td></tr>
        <tr><td><strong>Target Selesai</strong></td><td>{{ $proses->target_selesai?->translatedFormat('d F Y') ?? '-' }}</td></tr>
    </table>

    @foreach($proses->ledSections as $section)
        <h2>{{ $section->urutan }}. {{ $section->judul }}</h2>
        @if($section->subjudul)
            <h3 style="color:#64748b;">{{ $section->subjudul }}</h3>
        @endif
        <div style="text-align:justify;line-height:1.5;">
            {!! $section->konten_rich_text !!}
        </div>
    @endforeach

    @if($proses->ledSections->isEmpty())
        <p style="color:#94a3b8;text-align:center;padding:30px;">Belum ada section LED.</p>
    @endif
@endsection
