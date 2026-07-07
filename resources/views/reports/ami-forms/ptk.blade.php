@extends('reports.ami-forms._form')
@section('kode', 'FM-AMI/03/03')
@section('judul', 'Temuan Audit & Permintaan Tindakan Koreksi (PTK)')

@section('content')
@include('reports.ami-forms._ptk-isi', ['temuan' => $temuan])
@endsection
