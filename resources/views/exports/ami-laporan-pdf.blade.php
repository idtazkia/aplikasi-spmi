<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Laporan AMI - {{ $periode->nama }}</title>
<style>
  @page { margin: 1.5cm; }
  body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1e293b; line-height: 1.5; }
  h1 { font-size: 16px; color: #0E1F33; margin: 0 0 4px; }
  h2 { font-size: 13px; color: #2451a8; margin: 18px 0 8px; border-bottom: 2px solid #2451a8; padding-bottom: 4px; }
  h3 { font-size: 11px; color: #0E1F33; margin: 12px 0 6px; }
  .header { border-bottom: 3px solid #2451a8; padding-bottom: 12px; margin-bottom: 16px; }
  .header .label { font-size: 8px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #f07820; }
  .header .periode { color: #64748b; font-size: 10px; margin-top: 4px; }
  .stats-grid { width: 100%; margin: 8px 0; }
  .stats-grid td { padding: 6px 10px; border: 1px solid #e2e8f0; }
  .stats-grid .label { background: #f8fafc; font-weight: bold; width: 60%; }
  .stats-grid .value { text-align: right; font-weight: bold; color: #2451a8; }
  table.detail { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 9px; }
  table.detail th { background: #2451a8; color: #fff; padding: 6px 8px; text-align: left; font-size: 9px; }
  table.detail td { border: 1px solid #e2e8f0; padding: 5px 8px; vertical-align: top; }
  .kode { font-family: 'Courier New', monospace; font-weight: bold; }
  .badge { display: inline-block; padding: 2px 6px; border-radius: 8px; font-size: 8px; font-weight: bold; }
  .badge-major { background: #fee2e2; color: #dc2626; }
  .badge-minor { background: #fff4ec; color: #c2410c; }
  .badge-obs { background: #fef9c3; color: #a16207; }
  .badge-aoc { background: #cffafe; color: #0891b2; }
  .badge-ofi { background: #dcfce7; color: #15803d; }
  .badge-positif { background: #dcfce7; color: #15803d; }
  .badge-status-open { background: #f1f5f9; color: #64748b; }
  .badge-status-progress { background: #edf2fb; color: #1d4ed8; }
  .badge-status-closed { background: #dcfce7; color: #15803d; }
  .badge-status-overdue { background: #fee2e2; color: #dc2626; }
  .footer { margin-top: 20px; padding-top: 8px; border-top: 1px solid #e2e8f0; font-size: 8px; color: #94a3b8; }
  .summary-box { background: #f8faff; border: 1px solid #c7d7f5; padding: 10px 14px; border-radius: 4px; margin-bottom: 10px; }
</style>
</head>
<body>

<div class="header">
  <div class="label">Laporan Audit Mutu Internal</div>
  <h1>{{ $periode->nama }}</h1>
  <p class="periode">
    Periode: {{ $periode->tanggal_mulai?->translatedFormat('d F Y') }} – {{ $periode->tanggal_selesai?->translatedFormat('d F Y') }}<br>
    @if($periode->tahunAkademik) Tahun Akademik: {{ $periode->tahunAkademik->nama }}<br> @endif
    @if($periode->sk_no) No SK: {{ $periode->sk_no }} @endif
  </p>
</div>

@if($ringkasan)
<h2>I. Ringkasan Eksekutif</h2>
<div class="summary-box">{{ $ringkasan }}</div>
@endif

<h2>II. Statistik Pelaksanaan</h2>

<h3>A. Jadwal Audit</h3>
<table class="stats-grid">
  <tr><td class="label">Total Jadwal</td><td class="value">{{ $statistik['jadwal']['total'] }}</td></tr>
  <tr><td class="label">Selesai</td><td class="value">{{ $statistik['jadwal']['selesai'] }}</td></tr>
  <tr><td class="label">Berlangsung</td><td class="value">{{ $statistik['jadwal']['berlangsung'] }}</td></tr>
  <tr><td class="label">Terjadwal</td><td class="value">{{ $statistik['jadwal']['terjadwal'] }}</td></tr>
  <tr><td class="label">Ditunda</td><td class="value">{{ $statistik['jadwal']['ditunda'] }}</td></tr>
  <tr><td class="label">Dibatalkan</td><td class="value">{{ $statistik['jadwal']['dibatalkan'] }}</td></tr>
</table>

<h3>B. Klasifikasi Temuan</h3>
<table class="stats-grid">
  <tr><td class="label">Total Temuan</td><td class="value">{{ $statistik['temuan']['total'] }}</td></tr>
  <tr><td class="label">KTS Major</td><td class="value">{{ $statistik['temuan']['kts_major'] }}</td></tr>
  <tr><td class="label">KTS Minor</td><td class="value">{{ $statistik['temuan']['kts_minor'] }}</td></tr>
  <tr><td class="label">Observasi</td><td class="value">{{ $statistik['temuan']['observasi'] }}</td></tr>
  <tr><td class="label">Area of Concern (AOC)</td><td class="value">{{ $statistik['temuan']['aoc'] }}</td></tr>
  <tr><td class="label">Opportunity for Improvement (OFI)</td><td class="value">{{ $statistik['temuan']['ofi'] }}</td></tr>
  <tr><td class="label">Temuan Positif</td><td class="value">{{ $statistik['temuan']['positif'] }}</td></tr>
</table>

<h3>C. Status Tindak Lanjut</h3>
<table class="stats-grid">
  <tr><td class="label">Total RTL</td><td class="value">{{ $statistik['rtl']['total'] }}</td></tr>
  <tr><td class="label">Closed (Selesai)</td><td class="value">{{ $statistik['rtl']['closed'] }}</td></tr>
  <tr><td class="label">Overdue</td><td class="value">{{ $statistik['rtl']['overdue'] }}</td></tr>
  <tr><td class="label">Diterima Verifikasi</td><td class="value">{{ $statistik['rtl']['diterima'] }}</td></tr>
  <tr><td class="label">Ditolak Verifikasi</td><td class="value">{{ $statistik['rtl']['ditolak'] }}</td></tr>
  <tr><td class="label">Belum Diverifikasi</td><td class="value">{{ $statistik['rtl']['belum_diverifikasi'] }}</td></tr>
</table>

<h2>III. Detail Temuan</h2>
<table class="detail">
  <thead>
    <tr>
      <th>Kode</th>
      <th>Kategori</th>
      <th>Auditi</th>
      <th>Standar</th>
      <th>Deskripsi</th>
      <th>Status</th>
    </tr>
  </thead>
  <tbody>
  @forelse($temuans as $t)
    @php
      $badgeClass = match($t->kategori) {
        'kts_major' => 'badge-major',
        'kts_minor' => 'badge-minor',
        'observasi' => 'badge-obs',
        'aoc' => 'badge-aoc',
        'ofi' => 'badge-ofi',
        'positif' => 'badge-positif',
        default => '',
      };
      $statusBadge = match($t->status_tindak_lanjut) {
        'closed' => 'badge-status-closed',
        'in_progress' => 'badge-status-progress',
        'overdue' => 'badge-status-overdue',
        default => 'badge-status-open',
      };
    @endphp
    <tr>
      <td class="kode">{{ $t->nomorPtk() }}</td>
      <td><span class="badge {{ $badgeClass }}">{{ $t->kategoriLabel() }}</span></td>
      <td>{{ $t->jadwal?->auditiUnit?->nama_unit ?? '-' }}<br><span style="font-size:8px;color:#64748b">PJ: {{ $t->penanggungJawab() }}</span></td>
      <td>{{ $t->standarMutu?->kode ?? '-' }}</td>
      <td>{{ \Illuminate\Support\Str::limit($t->deskripsi_temuan, 150) }}</td>
      <td><span class="badge {{ $statusBadge }}">{{ $t->statusLabel() }}</span></td>
    </tr>
  @empty
    <tr><td colspan="6" style="text-align:center;color:#94a3b8">Tidak ada temuan pada periode ini.</td></tr>
  @endforelse
  </tbody>
</table>

@if($rekomendasi)
<h2>IV. Rekomendasi</h2>
<div class="summary-box">{{ $rekomendasi }}</div>
@endif

<div class="footer">
  Dokumen dibuat secara otomatis oleh sistem SPMI Universitas Islam Tazkia pada {{ now()->translatedFormat('d F Y, H:i') }}.
</div>

</body>
</html>
