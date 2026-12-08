<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Generate semua notifikasi (RTL overdue, akreditasi expired, audit upcoming, dll)
Artisan::command('notif:generate', function () {
    $service = app(\App\Services\NotificationService::class);
    $result = $service->generateAll();
    foreach ($result as $tipe => $count) {
        $this->info("  - {$tipe}: {$count} notifikasi");
    }
    $this->info('Selesai. Total: ' . array_sum($result) . ' notifikasi.');
})->purpose('Generate semua notifikasi sistem (RTL overdue, akreditasi expired, dll)');

// Schedule: jalankan setiap hari jam 7 pagi
Schedule::command('notif:generate')->dailyAt('07:00');

// Sinkronisasi metrik LKPS dari PDDikti Feeder.
//   php artisan pddikti:sync                 → semua prodi, tahun akademik aktif
//   php artisan pddikti:sync --tahun=ID      → tahun tertentu
Artisan::command('pddikti:sync {--tahun=}', function () {
    if (!config('pddikti.enabled')) {
        $this->warn('PDDikti belum diaktifkan (PDDIKTI_ENABLED=false). Lewati.');
        return;
    }
    $taId  = $this->option('tahun');
    $tahun = $taId
        ? \App\Models\TahunAkademik::find($taId)
        : \App\Models\TahunAkademik::aktif();
    if (!$tahun) { $this->error('Tahun akademik tidak ditemukan.'); return; }

    $svc = app(\App\Services\Pddikti\PddiktiSyncService::class);
    $hasil = $svc->syncSemua($tahun);
    if (empty($hasil)) {
        $this->warn('Tidak ada prodi dengan id_prodi_pddikti untuk disinkronkan.');
        return;
    }
    foreach ($hasil as $r) {
        $msg = "  - {$r['prodi']}: diisi {$r['diisi']}, dilewati {$r['dilewati']}";
        $r['error'] ? $this->error($msg . " ({$r['error']})") : $this->info($msg);
    }
    $this->info('Sinkronisasi PDDikti selesai untuk ' . $tahun->nama . '.');
})->purpose('Tarik metrik LKPS (mahasiswa, dosen) dari PDDikti Feeder');

// Hitung ulang skor akreditasi semua prodi dari data PPEPP + LKPS terbaru
//   php artisan akreditasi:recompute            → tahun akademik aktif
//   php artisan akreditasi:recompute --tahun=ID → satu tahun tertentu
//   php artisan akreditasi:recompute --all      → SEMUA tahun akademik
Artisan::command('akreditasi:recompute {--tahun=} {--all}', function () {
    if ($this->option('all')) {
        $tahuns = \App\Models\TahunAkademik::all();
    } else {
        $taId = $this->option('tahun');
        $t = $taId ? \App\Models\TahunAkademik::find($taId) : \App\Models\TahunAkademik::aktif();
        if (!$t) { $this->error('Tahun akademik tidak ditemukan.'); return; }
        $tahuns = collect([$t]);
    }

    $svc = app(\App\Services\AkreditasiScoreService::class);
    $prodis = \App\Models\ProgramStudi::where('is_active', true)->get();

    // Institusi: Universitas → BAN-PT IAPT
    $univId  = \App\Models\UnitKerja::where('tipe_unit', 'universitas')->value('id');
    $iaptId  = \App\Models\AkreditasiInstrument::where('level', 'institusi')->value('id');

    $total = 0;
    foreach ($tahuns as $tahun) {
        $sub = 0;
        foreach ($prodis as $prodi) {
            $sub += $svc->recomputeForProdi($prodi->id, $tahun->id)['dihitung'];
        }
        if ($univId && $iaptId) {
            $sub += $svc->recomputeForInstitusi($univId, $iaptId, $tahun->id)['dihitung'];
        }
        $this->info("  - {$tahun->nama}: {$sub} skor");
        $total += $sub;
    }
    $this->info("Selesai. {$total} skor indikator dihitung ulang ({$tahuns->count()} tahun, prodi + institusi).");
})->purpose('Hitung ulang skor akreditasi semua prodi (auto dari PPEPP+LKPS)');

// Jadwal harian: tarik data PDDikti (03:00) lalu hitung ulang skor SEMUA tahun (03:15)
Schedule::command('pddikti:sync')->dailyAt('03:00');
Schedule::command('akreditasi:recompute --all')->dailyAt('03:15');

// Tarik metrik portofolio dosen (publikasi, penelitian, PkM) dari SISTER
Artisan::command('sister:sync {--tahun=} {--all}', function () {
    if (!config('sister.enabled')) {
        $this->warn('SISTER belum diaktifkan (SISTER_ENABLED=false). Lewati.');
        return;
    }

    if ($this->option('all')) {
        // Semua tahun akademik — portofolio lifetime ditulis ke seluruh semester (API sekali/prodi)
        $target = \App\Models\TahunAkademik::all();
        $tahun  = \App\Models\TahunAkademik::aktif() ?? $target->first();
    } else {
        $taId  = $this->option('tahun');
        $tahun = $taId ? \App\Models\TahunAkademik::find($taId) : \App\Models\TahunAkademik::aktif();
        if (!$tahun) { $this->error('Tahun akademik tidak ditemukan.'); return; }
        // Tulis ke semester REPRESENTATIF (genap, konvensi LKPS) tahun TS.
        $target = \App\Models\TahunAkademik::where('tahun_mulai', $tahun->tahun_mulai)
            ->orderByRaw("CASE WHEN LOWER(semester)='genap' THEN 0 ELSE 1 END")->get();
    }

    $svc = app(\App\Services\Sister\SisterSyncService::class);
    $hasil = [];
    foreach (\App\Models\ProgramStudi::where('is_active', true)->whereNotNull('id_prodi_pddikti')->get() as $prodi) {
        $hasil[] = $svc->syncProdi($prodi, $target);
    }
    if (empty($hasil)) { $this->warn('Tidak ada prodi untuk disinkronkan.'); return; }
    foreach ($hasil as $r) {
        $msg = "  - {$r['prodi']}: diisi {$r['diisi']}, dilewati {$r['dilewati']}";
        $r['error'] ? $this->error($msg . " ({$r['error']})") : $this->info($msg);
    }

    // Skor akreditasi (indikator riset/publikasi/PkM) ikut diperbarui — utk semua tahun target
    $skor   = app(\App\Services\AkreditasiScoreService::class);
    $univId = \App\Models\UnitKerja::where('tipe_unit', 'universitas')->value('id');
    $iaptId = \App\Models\AkreditasiInstrument::where('level', 'institusi')->value('id');
    $prodis = \App\Models\ProgramStudi::where('is_active', true)->get();
    foreach ($target as $t) {
        foreach ($prodis as $prodi) {
            $skor->recomputeForProdi($prodi->id, $t->id);
        }
        if ($univId && $iaptId) $skor->recomputeForInstitusi($univId, $iaptId, $t->id);
    }

    $this->info('Sinkronisasi SISTER + hitung ulang skor selesai (' . $target->count() . ' semester).');
})->purpose('Tarik metrik portofolio dosen (publikasi/penelitian/PkM) dari SISTER');

// Jadwal harian SISTER (05:00) — semua tahun; hanya jalan bila SISTER_ENABLED=true
// Digeser dari 04:00 krn gagal ambil token PDDikti tiap hari persis jam 04:00 (17-19 Agt 2026),
// sementara pddikti:sync jam 03:00 (klien PDDikti sama) tak pernah gagal — indikasi jendela
// gangguan singkat di sisi feeder/PDDikti nasional pd jam itu, bukan masalah di server kita.
Schedule::command('sister:sync --all')->dailyAt('05:00');

// Tarik mahasiswa diterima per prodi/tahun dari sistem PMB Tazkia → JML_DITERIMA
Artisan::command('pmb:sync', function () {
    if (!config('pmb.enabled')) {
        $this->warn('PMB belum diaktifkan (PMB_ENABLED=false). Lewati.');
        return;
    }
    $hasil = app(\App\Services\Pmb\PmbSyncService::class)->sync();
    if ($hasil['error']) { $this->error('PMB: ' . $hasil['error']); return; }

    $this->info("PMB: {$hasil['diisi']} entri (prodi×tahun) diisi.");
    if (!empty($hasil['tak_cocok'])) {
        $this->warn('Prodi PMB tak ter-map (sesuaikan config pmb.prodi_map): ' . implode('; ', $hasil['tak_cocok']));
    }

    // Hitung ulang skor (indikator keketatan/daya tarik PS) semua tahun
    $svc = app(\App\Services\AkreditasiScoreService::class);
    foreach (\App\Models\ProgramStudi::where('is_active', true)->get() as $p) {
        foreach (\App\Models\TahunAkademik::all() as $t) { $svc->recomputeForProdi($p->id, $t->id); }
    }
    $this->info('PMB: sinkron + hitung ulang skor selesai.');
})->purpose('Tarik mahasiswa diterima per prodi/tahun dari PMB Tazkia (JML_DITERIMA)');

// Jadwal harian PMB (04:30) — hanya jalan bila PMB_ENABLED=true
Schedule::command('pmb:sync')->dailyAt('04:30');

// Sinkronkan prestasi mahasiswa (akademik & non-akademik) dari SIAKAD — sumber Tabel 7 DKPS.
// Berkas bukti baru disalin permanen ke Pusat Arsip (lihat SiakadPrestasiSyncService).
Artisan::command('siakad:sync-prestasi {--tahun-mulai=} {--tahun-akhir=}', function () {
    if (!config('siakad.enabled')) {
        $this->warn('SIAKAD belum diaktifkan (SIAKAD_ENABLED=false). Lewati.');
        return;
    }
    // Tanpa filter prodiId: tarik SEMUA prestasi sekaligus, lalu cocokkan ke prodi
    // lokal via prodiKode di sisi kita (SiakadPrestasiSyncService) — aman krn tak
    // perlu tahu UUID prodi versi SIAKAD.
    $hasil = app(\App\Services\Siakad\SiakadPrestasiSyncService::class)->sync(
        null,
        $this->option('tahun-mulai') ? (int) $this->option('tahun-mulai') : null,
        $this->option('tahun-akhir') ? (int) $this->option('tahun-akhir') : null,
    );

    if ($hasil['error']) { $this->error('SIAKAD: ' . $hasil['error']); return; }
    $this->info("SIAKAD: {$hasil['diisi']} prestasi diisi/diperbarui, {$hasil['bukti_baru']} bukti baru disalin ke Pusat Arsip, {$hasil['dilewati']} dilewati.");
})->purpose('Tarik prestasi mahasiswa dari SIAKAD + salin bukti ke Pusat Arsip');

// Jadwal harian SIAKAD (05:30) — hanya jalan bila SIAKAD_ENABLED=true
Schedule::command('siakad:sync-prestasi')->dailyAt('05:30');

// Auto-isi id_prodi_pddikti dengan mencocokkan prodi lokal ↔ Feeder (by nama+jenjang)
Artisan::command('pddikti:map-prodi', function () {
    if (!config('pddikti.enabled')) {
        $this->warn('PDDikti belum diaktifkan (PDDIKTI_ENABLED=false).');
        return;
    }
    $hasil = app(\App\Services\Pddikti\PddiktiSyncService::class)->mapProdiIds();
    if ($hasil['error']) { $this->error($hasil['error']); return; }

    foreach ($hasil['cocok'] as $c) {
        $this->info("  ✓ {$c['prodi']} → {$c['id_prodi']}");
    }
    foreach ($hasil['tak_cocok'] as $nama) {
        $this->warn("  ⊘ tak cocok: {$nama} (isi id_prodi_pddikti manual)");
    }
    $this->info('Pemetaan selesai: ' . count($hasil['cocok']) . ' cocok, ' . count($hasil['tak_cocok']) . ' belum.');
})->purpose('Auto-isi id_prodi_pddikti dari daftar prodi Feeder');
