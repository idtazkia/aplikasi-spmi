<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
@php
    $ta = $periode->tahunAkademik?->nama ?? '';
    $namaPT = $institusi?->nama_resmi ?? 'Universitas Islam Tazkia';
    $alamat = trim(($institusi?->alamat ?? '') . ($institusi?->kota ? ', ' . $institusi->kota : '') . ($institusi?->provinsi ? ', ' . $institusi->provinsi : '') . ($institusi?->kode_pos ? ' ' . $institusi->kode_pos : ''));
    $fmt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->translatedFormat('d F Y') : '-';
@endphp
<style>
    @page { margin: 2.2cm 2cm; }
    body { font-family: 'DejaVu Serif', 'Times New Roman', serif; font-size: 11.5px; color: #1a1a1a; line-height: 1.5; }
    h1, h2, h3 { font-family: 'DejaVu Sans', Arial, sans-serif; color: #14335f; }
    .page-break { page-break-before: always; }
    .center { text-align: center; }
    .just { text-align: justify; }
    table { width: 100%; border-collapse: collapse; margin: 6px 0 12px; }
    .tbl { table-layout: fixed; }
    .tbl th, .tbl td { border: 1px solid #555; padding: 5px 6px; vertical-align: top; font-size: 10.5px; word-wrap: break-word; overflow-wrap: break-word; }
    .tbl th { background: #e9eef6; font-family: 'DejaVu Sans', Arial, sans-serif; text-align: center; }
    .num { text-align: center; }
    .tick { text-align: center; font-family: 'DejaVu Sans', Arial, sans-serif; font-weight: bold; }
    .sec-title { font-size: 15px; font-weight: bold; margin: 4px 0 10px; }
    .sub-title { font-size: 12.5px; font-weight: bold; margin: 12px 0 4px; color: #14335f; }
    .unit-title { font-size: 13px; font-weight: bold; margin: 2px 0 6px; color: #14335f; }
    ol.mini, ul.mini { margin: 2px 0 8px 18px; padding: 0; }
    ol.mini li, ul.mini li { margin-bottom: 2px; }
    .muted { color: #555; }
    /* Daftar Isi */
    table.toc { width: 100%; border-collapse: collapse; margin-top: 10px; }
    table.toc td { padding: 3px 0; font-size: 11.5px; border-bottom: 1px dotted #b9b9b9; vertical-align: bottom; }
    table.toc td.pg { text-align: right; width: 42px; font-family: 'DejaVu Sans', Arial, sans-serif; }
    table.toc td.ind { padding-left: 22px; color: #333; }
    table.toc tr.bab td { font-weight: bold; color: #14335f; }
    /* Cover */
    .cover { text-align: center; height: 25cm; }
    .cover .bigtitle { font-size: 30px; font-weight: bold; color: #14335f; letter-spacing: .5px; margin-top: 30px; }
    .cover .ta { font-size: 24px; font-weight: bold; color: #F47920; margin-top: 6px; }
    .kts-box { display: inline-block; border: 1px solid #555; padding: 6px 14px; margin: 3px; font-family: 'DejaVu Sans', Arial, sans-serif; }
    /* ── Lampiran PTK (FM-AMI/03) ── */
    .ptk-lampiran { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 9.5pt; color: #111827; }
    .ptk-lampiran .kop { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    .ptk-lampiran .kop td { border: 1.2px solid #111827; padding: 5px 7px; vertical-align: middle; }
    .ptk-lampiran .kop .logo { width: 18%; text-align: center; padding: 2px; }
    .ptk-lampiran .kop .logo img { max-height: 74px; max-width: 100%; }
    .ptk-lampiran .kop .inst { text-align: center; }
    .ptk-lampiran .kop .inst .nm { font-size: 12pt; font-weight: bold; letter-spacing: .5px; }
    .ptk-lampiran .kop .inst .ttl { font-size: 10.5pt; font-weight: bold; text-transform: uppercase; margin-top: 2px; }
    .ptk-lampiran .kop .meta { width: 22%; font-size: 8pt; }
    .ptk-lampiran .kop .meta div { padding: 1px 0; }
    .ptk-lampiran table.fld { width: 100%; border-collapse: collapse; margin: 4px 0; }
    .ptk-lampiran table.fld td { border: 1px solid #111827; padding: 4px 6px; vertical-align: top; font-size: 9.5pt; }
    .ptk-lampiran table.fld td.lbl { background: #f3f4f6; font-weight: bold; width: 18%; }
    .ptk-lampiran h2.sec { font-size: 10pt; margin: 10px 0 4px; border-bottom: 1px solid #9ca3af; padding-bottom: 2px; }
    .ptk-lampiran .sign { width: 100%; margin-top: 22px; page-break-inside: avoid; }
    .ptk-lampiran .sign td { border: none; text-align: center; font-size: 9pt; vertical-align: top; padding: 0 8px; }
    .ptk-lampiran .sign .role { margin-bottom: 48px; }
    .ptk-lampiran .small { font-size: 8pt; }
</style>
</head>
<body>

{{-- ══════════ SAMPUL ══════════ --}}
<div class="cover">
    @if($logoSrc)<img src="{{ $logoSrc }}" style="height:90px;" alt="logo"><br>@endif
    <div style="font-size:16px;font-weight:bold;letter-spacing:2px;color:#14335f;margin-top:6px;">{{ strtoupper($namaPT) }}</div>
    <div class="bigtitle">LAPORAN<br>AUDIT MUTU INTERNAL</div>
    <div class="ta">{{ $ta ?: $periode->nama }}</div>
    <div style="margin-top:120px;font-size:13px;">Disusun oleh</div>
    <div style="font-size:15px;font-weight:bold;color:#14335f;">TIM AUDITOR MUTU INTERNAL</div>
    <div style="margin-top:150px;font-size:11px;color:#333;">
        @if($institusi?->email){{ $institusi->email }}@endif @if($institusi?->website) | {{ $institusi->website }}@endif<br>
        {{ $alamat }}
    </div>
</div>

{{-- ══════════ HALAMAN JUDUL ══════════ --}}
<div class="page-break center">
    <div style="font-weight:bold;font-size:15px;margin-top:20px;line-height:1.6;">
        LAPORAN AUDIT MUTU INTERNAL<br>
        LEMBAGA PENJAMINAN MUTU<br>
        {{ strtoupper($namaPT) }}<br>
        Tahun Akademik {{ $ta ?: $periode->nama }}
    </div>
    @if($logoSrc)<img src="{{ $logoSrc }}" style="height:80px;margin:18px 0;" alt="logo"><br>@endif

    <div class="sub-title center" style="margin-top:6px;">Auditi</div>
    @php
        $half  = (int) ceil($auditiUnits->count() / 2);
        $left  = $auditiUnits->take($half)->values();
        $right = $auditiUnits->slice($half)->values();
    @endphp
    <table style="width:88%;margin:0 auto;border:none;">
        @for($i = 0; $i < $half; $i++)
        <tr>
            <td style="border:none;text-align:left;width:50%;padding:1px 6px;">{{ $i + 1 }}. {{ $left[$i]->nama_unit }}</td>
            <td style="border:none;text-align:left;width:50%;padding:1px 6px;">@if($right->has($i)){{ $half + $i + 1 }}. {{ $right[$i]->nama_unit }}@endif</td>
        </tr>
        @endfor
    </table>

    <div class="sub-title center" style="margin-top:20px;text-decoration:underline;">Tim Auditor Mutu Internal</div>
    <div style="font-size:12px;line-height:1.7;">
        @if($ketua?->user){{ $ketua->user->nama_lengkap }}<br>@endif
        @foreach($anggota as $a)@if($a->user){{ $a->user->nama_lengkap }}<br>@endif @endforeach
    </div>
</div>

{{-- ══════════ DAFTAR ISI ══════════ --}}
@php
    $tp = fn ($k) => (isset($tocPages) && isset($tocPages[$k])) ? ($tocPages[$k] - ($frontMatter ?? 0)) : null;
@endphp
<div class="page-break">
    <div class="sec-title center">DAFTAR ISI</div>
    <table class="toc">
        <tr class="bab"><td>I. PENDAHULUAN</td><td class="pg">{{ $tp('pendahuluan') }}</td></tr>
        <tr><td class="ind">1.1. Tujuan AMI</td><td class="pg">{{ $tp('p_1_1') }}</td></tr>
        <tr><td class="ind">1.2. Lingkup AMI</td><td class="pg">{{ $tp('p_1_2') }}</td></tr>
        <tr><td class="ind">1.3. Batasan AMI</td><td class="pg">{{ $tp('p_1_3') }}</td></tr>
        <tr><td class="ind">1.4. Tahapan AMI</td><td class="pg">{{ $tp('p_1_4') }}</td></tr>
        <tr><td class="ind">1.5. Kesimpulan Umum</td><td class="pg">{{ $tp('p_1_5') }}</td></tr>
        <tr class="bab"><td>II. LAPORAN AUDIT MUTU INTERNAL (AMI)</td><td class="pg">{{ $tp('bab2') }}</td></tr>
        @foreach($auditiUnits as $u)
        <tr><td class="ind">2.{{ $loop->iteration }}. {{ $u->nama_unit }}</td><td class="pg">{{ $tp('auditi_' . $u->id) }}</td></tr>
        @endforeach
        <tr class="bab"><td>LAMPIRAN — PTK (FM-AMI/03)</td><td class="pg">{{ $tp('lampiran') }}</td></tr>
    </table>
</div>

{{-- ══════════ I. PENDAHULUAN ══════════ --}}
<div class="page-break">
    <div class="sec-title center">I. PENDAHULUAN</div>
    <script type="text/php">if(isset($pdf)){$GLOBALS['ami_toc']['pendahuluan']=$pdf->get_page_number();}</script>

    <div class="sub-title">1.1. Tujuan AMI</div>
    <script type="text/php">if(isset($pdf)){$GLOBALS['ami_toc']['p_1_1']=$pdf->get_page_number();}</script>
    <div class="just">
        Mengevaluasi kesesuaian arah dan pelaksanaan penjaminan mutu akademik internal pada Unit Pengelola Program Studi dan Unit Penunjang terhadap kebijakan akademik, standar dan sasaran mutu, serta manual mutu internal; dan memastikan konsistensi pelaksanaan proses terhadap pencapaian kompetensi lulusan.
    </div>

    <div class="sub-title">1.2. Lingkup AMI</div>
    <script type="text/php">if(isset($pdf)){$GLOBALS['ami_toc']['p_1_2']=$pdf->get_page_number();}</script>
    <div class="just">Evaluasi dilakukan berdasarkan laporan kinerja Tahun Akademik {{ $ta ?: $periode->nama }} pada {{ $auditiUnits->count() }} unit auditi berikut:</div>
    <ol class="mini">
        @foreach($auditiUnits as $u)<li>{{ $u->nama_unit }}</li>@endforeach
    </ol>

    <div class="sub-title">1.3. Batasan AMI</div>
    <script type="text/php">if(isset($pdf)){$GLOBALS['ami_toc']['p_1_3']=$pdf->get_page_number();}</script>
    <div class="just">Pemeriksaan meliputi ketercapaian standar mutu dan program kerja, serta deteksi ketidaksesuaian pelaksanaan yang berpengaruh terhadap mutu layanan akademik dan non-akademik, disertai perencanaan perbaikan.</div>

    <div class="sub-title">1.4. Tahapan AMI</div>
    <script type="text/php">if(isset($pdf)){$GLOBALS['ami_toc']['p_1_4']=$pdf->get_page_number();}</script>
    <div class="just">Pelaksanaan audit periode <strong>{{ $periode->nama }}</strong> berlangsung {{ $fmt($periode->tanggal_mulai) }} s.d. {{ $fmt($periode->tanggal_selesai) }}, meliputi persiapan, desk evaluation, visitasi lapangan, pembahasan/verifikasi temuan, hingga penyampaian Laporan Akhir kepada RTM.</div>

    <div class="sub-title">1.5. Kesimpulan Umum</div>
    <script type="text/php">if(isset($pdf)){$GLOBALS['ami_toc']['p_1_5']=$pdf->get_page_number();}</script>
    <div style="margin:4px 0 8px;">
        <span class="kts-box">Observasi: <strong>{{ $rekap['observasi'] }}</strong></span>
        <span class="kts-box">Minor: <strong>{{ $rekap['minor'] }}</strong></span>
        <span class="kts-box">Mayor: <strong>{{ $rekap['mayor'] }}</strong></span>
        <span class="kts-box">Total Temuan: <strong>{{ $rekap['total'] }}</strong></span>
        <span class="kts-box" style="border-color:#bbf7d0;background:#f0fdf4;color:#15803d;">Temuan Positif: <strong>{{ $rekap['positif'] }}</strong></span>
    </div>
    <div class="just">
        @if(trim((string) $periode->kesimpulan_umum) !== '')
            {!! nl2br(e($periode->kesimpulan_umum)) !!}
        @else
            <span class="muted">[Kesimpulan Umum belum diisi. Lengkapi di menu Laporan AMI &rarr; Narasi Laporan.]</span>
        @endif
    </div>
</div>

{{-- ══════════ II. LAPORAN AMI PER-AUDITI ══════════ --}}
<div class="page-break">
    <div class="sec-title center">II. LAPORAN AUDIT MUTU INTERNAL (AMI)</div>
    <script type="text/php">if(isset($pdf)){$GLOBALS['ami_toc']['bab2']=$pdf->get_page_number();}</script>
    <div class="just" style="margin-bottom:8px;">Laporan AMI disusun per auditi berdasarkan evaluasi laporan kinerja Tahun Akademik {{ $ta ?: $periode->nama }}.</div>

    @foreach($auditiUnits as $u)
    @php
        $items = ($temuanByUnit[$u->id] ?? collect())->values();
        $itemsPositif = ($temuanPositifByUnit[$u->id] ?? collect())->values();
        $nr = $narasi->get($u->id);
        $positifNarasi = collect(preg_split('/\r\n|\r|\n/', (string) ($nr?->temuan_positif)))->map(fn ($x) => trim($x))->filter();
    @endphp
    <div style="margin-top:14px; page-break-inside: avoid;">
        <div class="unit-title">2.{{ $loop->iteration }}. {{ strtoupper($u->nama_unit) }}</div>
        <script type="text/php">if(isset($pdf)){$GLOBALS['ami_toc']['auditi_{{ $u->id }}']=$pdf->get_page_number();}</script>

        <div class="sub-title" style="margin-top:4px;">1. Temuan Positif</div>
        @if($itemsPositif->isNotEmpty() || $positifNarasi->isNotEmpty())
        <ol class="mini">
            @foreach($itemsPositif as $tp)<li>{{ $tp->checklist?->temuan_auditor ?: $tp->deskripsi_temuan }}</li>@endforeach
            @foreach($positifNarasi as $p)<li>{{ $p }}</li>@endforeach
        </ol>
        @else
        <div class="muted" style="margin:2px 0 8px;">—</div>
        @endif

        <div class="sub-title">2. Ringkasan Temuan Audit</div>
    </div>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:4%;">No</th>
                <th style="width:15%;">No. PTK</th>
                <th style="width:19%;">Sub-area (Standar)</th>
                <th style="width:41%;">Deskripsi / Uraian Temuan</th>
                <th style="width:7%;">OB</th>
                <th style="width:7%;">Minor</th>
                <th style="width:7%;">Mayor</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $t)
            @php
                $ob = in_array($t->kategori, ['observasi', 'aoc', 'ofi'], true);
                $minor = $t->kategori === 'kts_minor';
                $mayor = $t->kategori === 'kts_major';
            @endphp
            <tr>
                <td class="num">{{ $loop->iteration }}</td>
                <td class="num" style="font-family:'DejaVu Sans',Arial,sans-serif;font-size:9px;">{{ $t->nomorPtk() }}</td>
                <td>{{ $t->standarMutu?->kode }}@if($t->standarMutu?->nama)<br><span class="muted">{{ $t->standarMutu->nama }}</span>@endif
                    @php $renopRef = $renopByStandar->get($t->standar_mutu_id); @endphp
                    @if($renopRef && $renopRef->isNotEmpty())
                    <br><span class="muted" style="font-size:8px;">Renop: {{ $renopRef->pluck('judul')->implode('; ') }}</span>
                    @endif
                </td>
                <td class="just">{{ $t->checklist?->temuan_auditor ?: $t->deskripsi_temuan }}</td>
                <td class="num tick">{!! $ob ? '&#10003;' : '' !!}</td>
                <td class="num tick">{!! $minor ? '&#10003;' : '' !!}</td>
                <td class="num tick">{!! $mayor ? '&#10003;' : '' !!}</td>
            </tr>
            @empty
            <tr><td colspan="7" class="center muted">Tidak ada temuan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="sub-title">3. Kesimpulan Audit</div>
    <div class="just" style="margin-bottom:6px;">
        @if(trim((string) ($nr?->kesimpulan_audit)) !== '')
            {!! nl2br(e($nr->kesimpulan_audit)) !!}
        @else
            <span class="muted">Secara umum, pengelolaan pada unit {{ $u->nama_unit }} periode {{ $ta ?: $periode->nama }} telah dilaksanakan. [Kesimpulan rinci belum diisi.]</span>
        @endif
    </div>
    @endforeach
</div>

{{-- ══════════ LAMPIRAN: PTK (FM-AMI/03) ══════════ --}}
@php $adaTemuan = $auditiUnits->contains(fn ($u) => ($temuanByUnit[$u->id] ?? collect())->isNotEmpty()); @endphp
<div class="page-break center" style="padding-top:8cm;">
    <script type="text/php">if(isset($pdf)){$GLOBALS['ami_toc']['lampiran']=$pdf->get_page_number();}</script>
    <div class="sec-title">LAMPIRAN</div>
    <div class="sub-title" style="text-align:center;">Permintaan Tindakan Koreksi (PTK) — FM-AMI/03</div>
    <div class="muted" style="margin-top:6px;">Formulir Temuan Audit &amp; Permintaan Tindakan Koreksi per temuan.</div>
</div>

@if($adaTemuan)
<div class="ptk-lampiran">
    @php $noPtk = 0; $totalPtk = $auditiUnits->sum(fn ($u) => ($temuanByUnit[$u->id] ?? collect())->count()); @endphp
    @foreach($auditiUnits as $u)
        @foreach(($temuanByUnit[$u->id] ?? collect())->values() as $temuan)
        @php $noPtk++; @endphp
        <div class="ptk-page page-break">
            <table class="kop">
                <tr>
                    <td class="logo">@if($logoSrc)<img src="{{ $logoSrc }}" alt="Logo">@else<strong>{{ $institusi?->nama_singkat ?? 'TAZKIA' }}</strong>@endif</td>
                    <td class="inst">
                        <div class="nm">{{ strtoupper($namaPT) }}</div>
                        <div class="ttl">Temuan Audit &amp; Permintaan Tindakan Koreksi (PTK)</div>
                    </td>
                    <td class="meta">
                        <div><strong>FM-AMI/03/03</strong></div>
                        <div>PTK {{ $noPtk }} dari {{ $totalPtk }}</div>
                    </td>
                </tr>
            </table>
            <div class="muted small" style="margin:2px 0 6px;">Auditi: {{ $u->nama_unit }}</div>
            @include('reports.ami-forms._ptk-isi', ['temuan' => $temuan])
        </div>
        @endforeach
    @endforeach
</div>
@else
<div class="page-break center muted" style="padding-top:4cm;">Tidak ada temuan untuk dilampirkan sebagai PTK.</div>
@endif

{{-- Nomor halaman (offset front-matter): tidak dicetak pada sampul/judul/daftar isi --}}
<script type="text/php">
    if (isset($pdf)) {
        $fm = {{ (int) ($frontMatter ?? 0) }};
        $pdf->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) use ($fm) {
            if ($pageNumber > $fm) {
                $font = $fontMetrics->getFont("DejaVu Serif", "normal");
                $txt = (string) ($pageNumber - $fm);
                $canvas->text(($canvas->get_width() / 2) - 4, $canvas->get_height() - 26, $txt, $font, 10);
            }
        });
    }
</script>

</body>
</html>
