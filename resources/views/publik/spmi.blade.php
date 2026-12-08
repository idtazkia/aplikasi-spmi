<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="index,follow">
@php
    $namaPT = $institusi?->nama_resmi ?? 'Universitas Islam Tazkia';
    $logoUrl = $institusi?->logoDocument?->file_path
        ? asset('storage/' . $institusi->logoDocument->file_path)
        : asset('logo.png');
    $alamat = collect([$institusi?->alamat, $institusi?->kota, $institusi?->provinsi, $institusi?->kode_pos])->filter()->implode(', ');
    $totalDok = $kebijakan->count() + $manual->count() + $formulir->count();
    $fmt = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->translatedFormat('d F Y') : '-';
    $kategoriLabel = ['sn_dikti' => 'Standar Nasional Dikti', 'tambahan_pt' => 'Standar Tambahan Perguruan Tinggi', 'unit_kerja' => 'Standar Unit Kerja'];
@endphp
<title>Dokumen SPMI — {{ $namaPT }}</title>
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
<link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
<style>
    :root { --blue:#2451a8; --dark:#0E1F33; --orange:#f07820; --cream:#E4E2DB; --muted:#5B6B7E; }
    * { box-sizing: border-box; }
    body { margin:0; font-family:'Lexend Deca',system-ui,-apple-system,Segoe UI,Roboto,sans-serif; color:var(--dark); background:#FAFAF7; line-height:1.55; }
    a { color:var(--blue); text-decoration:none; }
    .wrap { max-width:1000px; margin:0 auto; padding:0 20px; }
    header.top { background:#fff; border-bottom:1px solid var(--cream); }
    .top .wrap { display:flex; align-items:center; gap:16px; padding:18px 20px; }
    .top img { height:56px; }
    .top .t1 { font-size:12px; letter-spacing:.14em; text-transform:uppercase; color:var(--orange); font-weight:700; }
    .top .t2 { font-size:20px; font-weight:700; color:var(--dark); }
    .hero { background:linear-gradient(180deg,#fff, #FBFAF7); border-bottom:1px solid var(--cream); }
    .hero .wrap { padding:26px 20px; }
    .hero h1 { margin:0 0 6px; font-size:26px; color:var(--dark); }
    .hero p { margin:0; color:var(--muted); max-width:70ch; }
    .badge { display:inline-block; background:#eff4ff; color:var(--blue); border:1px solid #c7d7f5; border-radius:999px; padding:3px 12px; font-size:12px; font-weight:600; margin-top:12px; }
    section { padding:26px 0; }
    h2.sec { font-size:18px; color:var(--blue); margin:0 0 4px; display:flex; align-items:center; gap:8px; }
    h2.sec span.n { background:var(--blue); color:#fff; font-size:12px; border-radius:6px; padding:2px 8px; }
    .sub { color:var(--muted); font-size:13px; margin:0 0 14px; }
    .card { background:#fff; border:1px solid var(--cream); border-radius:12px; padding:16px 18px; margin-bottom:12px; display:flex; justify-content:space-between; gap:16px; align-items:flex-start; flex-wrap:wrap; }
    .card .meta { min-width:0; }
    .card .judul { font-weight:600; font-size:15px; color:var(--dark); }
    .card .info { font-size:12.5px; color:var(--muted); margin-top:3px; }
    .btn { flex-shrink:0; display:inline-flex; align-items:center; gap:6px; background:var(--blue); color:#fff; border-radius:8px; padding:8px 14px; font-size:13px; font-weight:600; }
    .btn.disabled { background:#e2e8f0; color:#94a3b8; cursor:not-allowed; }
    .empty { color:var(--muted); font-size:14px; background:#fff; border:1px dashed var(--cream); border-radius:12px; padding:22px; text-align:center; }
    .std-grp { margin-bottom:18px; }
    .std-grp h3 { font-size:14px; color:var(--dark); margin:0 0 8px; border-left:3px solid var(--orange); padding-left:8px; }
    .std { background:#fff; border:1px solid var(--cream); border-radius:10px; padding:12px 14px; margin-bottom:8px; }
    .std .kode { font-family:ui-monospace,monospace; font-size:12px; color:var(--blue); font-weight:700; }
    .std .nm { font-weight:600; font-size:14px; }
    .std .pern { font-size:13px; color:#374151; margin-top:4px; }
    .std ul { margin:6px 0 0; padding-left:18px; font-size:12.5px; color:var(--muted); }
    footer { border-top:1px solid var(--cream); background:#fff; margin-top:20px; }
    footer .wrap { padding:22px 20px; color:var(--muted); font-size:12.5px; }
    .divider { height:1px; background:var(--cream); margin:0; }
</style>
</head>
<body>
<header class="top">
    <div class="wrap">
        <img src="{{ $logoUrl }}" alt="Logo {{ $namaPT }}">
        <div>
            <div class="t1">Sistem Penjaminan Mutu Internal</div>
            <div class="t2">{{ $namaPT }}</div>
        </div>
    </div>
</header>

<div class="hero">
    <div class="wrap">
        <h1>Dokumen SPMI — Verifikasi Publik</h1>
        <p>Halaman ini menyajikan dokumen Sistem Penjaminan Mutu Internal (SPMI) yang dipublikasikan untuk transparansi dan verifikasi publik sesuai Permendiktisaintek Nomor 39 Tahun 2025.</p>
        <span class="badge">{{ $totalDok }} dokumen dipublikasikan @if($institusi?->standar_mutu_publik) · katalog standar mutu tersedia @endif</span>
    </div>
</div>

<div class="wrap">
    {{-- Kebijakan --}}
    <section>
        <h2 class="sec"><span class="n">1</span> Kebijakan SPMI</h2>
        <p class="sub">Dokumen kebijakan yang menjadi payung pelaksanaan SPMI.</p>
        @forelse($kebijakan as $k)
        <div class="card">
            <div class="meta">
                <div class="judul">{{ $k->judul }}</div>
                <div class="info">{{ $k->no_dokumen }} · Versi {{ $k->versi ?: '1.0' }} · Berlaku {{ $fmt($k->tanggal_berlaku) }}</div>
            </div>
            @if($k->document)
            <a class="btn" href="{{ route('publik.spmi.unduh', ['jenis' => 'kebijakan', 'id' => $k->id]) }}">Unduh PDF</a>
            @else<span class="btn disabled">Tanpa berkas</span>@endif
        </div>
        @empty
        <div class="empty">Belum ada Kebijakan SPMI yang dipublikasikan.</div>
        @endforelse
    </section>
    <div class="divider"></div>

    {{-- Manual --}}
    <section>
        <h2 class="sec"><span class="n">2</span> Manual SPMI</h2>
        <p class="sub">Manual/prosedur pelaksanaan siklus PPEPP (Penetapan, Pelaksanaan, Evaluasi, Pengendalian, Peningkatan).</p>
        @forelse($manual as $m)
        <div class="card">
            <div class="meta">
                <div class="judul">{{ $m->judul }}</div>
                <div class="info">{{ $m->no_dokumen }} · Versi {{ $m->versi ?: '1.0' }} · Berlaku {{ $fmt($m->tanggal_berlaku) }}</div>
            </div>
            @if($m->document)
            <a class="btn" href="{{ route('publik.spmi.unduh', ['jenis' => 'manual', 'id' => $m->id]) }}">Unduh PDF</a>
            @else<span class="btn disabled">Tanpa berkas</span>@endif
        </div>
        @empty
        <div class="empty">Belum ada Manual SPMI yang dipublikasikan.</div>
        @endforelse
    </section>
    <div class="divider"></div>

    {{-- Formulir --}}
    <section>
        <h2 class="sec"><span class="n">3</span> Formulir Mutu</h2>
        <p class="sub">Formulir baku pendukung pelaksanaan SPMI.</p>
        @forelse($formulir as $f)
        <div class="card">
            <div class="meta">
                <div class="judul">{{ $f->nama }}</div>
                <div class="info">{{ $f->kode }} @if($f->kategori) · {{ $f->kategori }} @endif · Versi {{ $f->versi ?: '1.0' }}</div>
            </div>
            @if($f->document)
            <a class="btn" href="{{ route('publik.spmi.unduh', ['jenis' => 'formulir', 'id' => $f->id]) }}">Unduh</a>
            @else<span class="btn disabled">Tanpa berkas</span>@endif
        </div>
        @empty
        <div class="empty">Belum ada Formulir Mutu yang dipublikasikan.</div>
        @endforelse
    </section>

    {{-- Katalog Standar Mutu --}}
    @if($institusi?->standar_mutu_publik)
    <div class="divider"></div>
    <section>
        <h2 class="sec"><span class="n">4</span> Katalog Standar Mutu</h2>
        <p class="sub">Daftar standar mutu beserta pernyataan dan indikator/target.</p>
        @forelse($standars as $kategori => $grup)
        <div class="std-grp">
            <h3>{{ $kategoriLabel[$kategori] ?? \Illuminate\Support\Str::headline($kategori) }} ({{ $grup->count() }})</h3>
            @foreach($grup as $s)
            <div class="std">
                <div><span class="kode">{{ $s->kode }}</span> — <span class="nm">{{ $s->nama }}</span></div>
                @if($s->pernyataan_standar)<div class="pern">{{ $s->pernyataan_standar }}</div>@endif
                @if($s->indikators->isNotEmpty())
                <ul>
                    @foreach($s->indikators as $ind)
                    <li>{{ $ind->nama }}@if($ind->target_teks || $ind->target !== null) — target: {{ $ind->target_teks ?: rtrim(rtrim((string) $ind->target, '0'), '.') }}@endif</li>
                    @endforeach
                </ul>
                @endif
            </div>
            @endforeach
        </div>
        @empty
        <div class="empty">Katalog standar mutu belum tersedia.</div>
        @endforelse
    </section>
    @endif
</div>

<footer>
    <div class="wrap">
        <strong>{{ $namaPT }}</strong><br>
        @if($alamat){{ $alamat }}<br>@endif
        @if($institusi?->email){{ $institusi->email }} @endif @if($institusi?->website) · {{ $institusi->website }} @endif
        <div style="margin-top:8px;">Diperbarui otomatis dari data SPMI. Dokumen dipublikasikan sesuai Permendiktisaintek No. 39 Tahun 2025 untuk keperluan verifikasi publik/LLDikti.</div>
    </div>
</footer>
</body>
</html>
