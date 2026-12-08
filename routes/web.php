<?php

use Illuminate\Support\Facades\Route;

// Public survei (anonim, tidak perlu auth)
Route::get('/s/{slug}', \App\Livewire\Survei\PublicForm::class)->name('survei.public');

// Mode Dokumen Publik SPMI (Permen 39/2025) — verifikasi publik/LLDikti, tanpa login.
Route::get('/dokumen-publik', [\App\Http\Controllers\PublicSpmiController::class, 'index'])->name('publik.spmi');
Route::get('/dokumen-publik/{jenis}/{id}/unduh', [\App\Http\Controllers\PublicSpmiController::class, 'unduh'])
    ->whereIn('jenis', ['kebijakan', 'manual', 'formulir'])->whereNumber('id')->name('publik.spmi.unduh');

// Guest routes
Route::middleware('guest')->group(function () {
    Route::get('/login', \App\Livewire\Auth\Login::class)->name('login');
    Route::get('/lupa-password', \App\Livewire\Auth\ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', \App\Livewire\Auth\ResetPassword::class)->name('password.reset');

    // Login Google (Socialite)
    Route::get('/auth/google', [\App\Http\Controllers\Auth\GoogleController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [\App\Http\Controllers\Auth\GoogleController::class, 'callback'])->name('auth.google.callback');
});

// Logout
Route::post('/logout', function () {
    auth()->logout();
    session()->invalidate();
    session()->regenerateToken();
    return redirect()->route('login');
})->name('logout')->middleware('auth');

// Authenticated routes
Route::middleware(['auth'])->group(function () {

    // Konteks unit aktif (pengguna multi-unit)
    Route::get('/pilih-konteks', \App\Livewire\Auth\ChooseContext::class)->name('context.choose');
    Route::get('/konteks/auditor', [\App\Http\Controllers\ContextController::class, 'setAuditor'])->name('context.auditor');
    Route::get('/konteks/{unit}', [\App\Http\Controllers\ContextController::class, 'set'])->name('context.set');

    // Dashboard
    Route::get('/', \App\Livewire\Dashboard::class)->name('dashboard');

    // Disposisi — semua pengguna terautentikasi (staf butuh untuk melihat tugas disposisinya).
    Route::get('/disposisi', \App\Livewire\Disposisi\Index::class)->name('disposisi.index');

    // Visi Misi Tujuan
    Route::prefix('visi-misi')->name('visi-misi.')->middleware('permission:visi_misi.view')->group(function () {
        Route::get('/', \App\Livewire\VisiMisi\Index::class)->name('index');
    });

    // Dokumen (DMS)
    // Pusat Arsip — dibuka SEMUA role terautentikasi; visibilitas dokumen di-scope per unit
    // (unit sendiri + turunannya + yang dibagikan) di komponen/otorisasi. Upload tetap butuh dokumen.manage.
    Route::prefix('dokumen')->name('dokumen.')->group(function () {
        Route::get('/', \App\Livewire\Dokumen\Library::class)->name('library');
        Route::get('/{document}/download', [\App\Http\Controllers\DocumentController::class, 'download'])->name('download');
        Route::get('/{document}/preview', [\App\Http\Controllers\DocumentController::class, 'preview'])->name('preview');
        Route::get('/versi/{version}/download', [\App\Http\Controllers\DocumentController::class, 'downloadVersion'])->name('download.version');
    });

    // Master Referensi — rujukan (regulasi/jurnal/data) yang menjustifikasi Arah Strategis RIP.
    // Lihat: rip.view; kelola: rip.manage (dicek di komponen).
    Route::get('/master-referensi', \App\Livewire\Dokumen\Referensi::class)
        ->middleware('permission:rip.view')->name('referensi.index');

    // Dokumen Mutu SPMI (Kebijakan, Manual, Formulir)
    Route::prefix('dokumen-mutu')->name('dokumen-mutu.')->middleware('permission:dokumen.view')->group(function () {
        Route::get('/dokumen/{document}/download', [\App\Http\Controllers\ReportController::class, 'dokumenMutuDownload'])->name('dokumen.download');
        Route::get('/kebijakan', \App\Livewire\DokumenMutu\Kebijakan\Index::class)->name('kebijakan.index');
        Route::get('/kebijakan/{kebijakan}/edit', \App\Livewire\DokumenMutu\Kebijakan\Edit::class)->name('kebijakan.edit');
        Route::get('/kebijakan/{kebijakan}', \App\Livewire\DokumenMutu\Kebijakan\Show::class)->name('kebijakan.show');
        Route::get('/manual', \App\Livewire\DokumenMutu\Manual\Index::class)->name('manual.index');
        Route::get('/manual/{manual}/edit-meta', \App\Livewire\DokumenMutu\Manual\EditMeta::class)->name('manual.edit-meta');
        Route::get('/manual/{manual}/tahapan/{tahapan}/edit', \App\Livewire\DokumenMutu\Manual\EditTahapan::class)->name('manual.edit-tahapan');
        Route::get('/manual/{manual}', \App\Livewire\DokumenMutu\Manual\Show::class)->name('manual.show');
        Route::get('/formulir', \App\Livewire\DokumenMutu\Formulir\Index::class)->name('formulir.index');
        Route::get('/formulir/create', \App\Livewire\DokumenMutu\Formulir\Form::class)->name('formulir.create');
        Route::get('/formulir/{formulir}/edit', \App\Livewire\DokumenMutu\Formulir\Form::class)->name('formulir.edit');
    });

    // Perencanaan
    Route::prefix('perencanaan')->name('perencanaan.')->group(function () {
        Route::get('/rip', \App\Livewire\Perencanaan\Rip\Index::class)->name('rip.index')->middleware('permission:rip.view');
        Route::get('/rip/export-pdf', [\App\Http\Controllers\ReportController::class, 'ripPdf'])->name('rip.export-pdf')->middleware('permission:rip.view');
        Route::get('/rip/export-excel', [\App\Http\Controllers\ReportController::class, 'ripExcel'])->name('rip.export-excel')->middleware('permission:rip.view');
        Route::get('/rip/{rip}', \App\Livewire\Perencanaan\Rip\Show::class)->name('rip.show')->middleware('permission:rip.view');
        Route::get('/renstra', \App\Livewire\Perencanaan\Renstra\Index::class)->name('renstra.index')->middleware('permission:renstra.view');
        Route::get('/renstra/export-pdf', [\App\Http\Controllers\ReportController::class, 'renstraPdf'])->name('renstra.export-pdf')->middleware('permission:renstra.view');
        Route::get('/renstra/export-excel', [\App\Http\Controllers\ReportController::class, 'renstraExcel'])->name('renstra.export-excel')->middleware('permission:renstra.view');
        Route::get('/renstra/{renstra}', \App\Livewire\Perencanaan\Renstra\Show::class)->name('renstra.show')->middleware('permission:renstra.view');
        Route::get('/renop', \App\Livewire\Perencanaan\Renop\Index::class)->name('renop.index')->middleware('permission:renop.view');
        Route::get('/renop/export-pdf', [\App\Http\Controllers\ReportController::class, 'renopPdf'])->name('renop.export-pdf')->middleware('permission:renop.view');
        Route::get('/renop/export-excel', [\App\Http\Controllers\ReportController::class, 'renopExcel'])->name('renop.export-excel')->middleware('permission:renop.view');
        Route::get('/renop/{renop}', \App\Livewire\Perencanaan\Renop\Show::class)->name('renop.show')->middleware('permission:renop.view');
        Route::get('/roadmap', \App\Livewire\Perencanaan\Roadmap::class)->name('roadmap')->middleware('permission:renstra.view');
    });

    // Standar & Sasaran Mutu
    Route::prefix('mutu')->name('mutu.')->group(function () {
        // Standar Mutu stabil (daftar datar) → detail per standar. Dimensi tahunan ada di target indikator.
        Route::get('/standar', \App\Livewire\Mutu\StandarIndex::class)->name('standar.index')->middleware('permission:standar_mutu.view');
        Route::get('/standar/export-pdf/{kategori}', [\App\Http\Controllers\ReportController::class, 'standarMutuPdf'])->name('standar.export-pdf')->middleware('permission:standar_mutu.view');
        Route::get('/standar/export-excel/{kategori}', [\App\Http\Controllers\ReportController::class, 'standarMutuExcel'])->name('standar.export-excel')->middleware('permission:standar_mutu.view');
        Route::get('/standar/{standar}', \App\Livewire\Mutu\StandarShow::class)->name('standar.show')->middleware('permission:standar_mutu.view');
        Route::get('/sasaran', \App\Livewire\Mutu\SasaranIndex::class)->name('sasaran.index')->middleware('permission:sasaran_mutu.view');
    });

    // Akreditasi
    Route::prefix('akreditasi')->name('akreditasi.')->middleware('permission:akreditasi.view')->group(function () {
        Route::get('/prediksi', \App\Livewire\Akreditasi\Prediksi::class)->name('prediksi');
        Route::get('/capaian', \App\Livewire\Akreditasi\Capaian::class)->name('capaian');
        Route::get('/matriks', \App\Livewire\Akreditasi\Matriks\Editor::class)->name('matriks');
        Route::get('/dokumen/{document}/download', [\App\Http\Controllers\ReportController::class, 'akreditasiDokumen'])->name('dokumen.download');
        Route::get('/master', \App\Livewire\Akreditasi\Master\Index::class)->name('master.index');
        Route::get('/master/create', \App\Livewire\Akreditasi\Master\Form::class)->name('master.create');
        Route::get('/master/{akreditasi}/edit', \App\Livewire\Akreditasi\Master\Form::class)->name('master.edit');

        // Akreditasi Institusi (APT)
        Route::get('/institusi', \App\Livewire\Akreditasi\Institusi\Index::class)->name('institusi.index');

        Route::get('/lkps-dashboard', \App\Livewire\Akreditasi\Lkps\Dashboard::class)->name('lkps-dashboard');
        Route::get('/profil-dosen', \App\Livewire\Akreditasi\Lkps\ProfilDosen::class)->name('profil-dosen');
        Route::get('/dashboard-tridharma', \App\Livewire\Akreditasi\Lkps\DashboardTridharma::class)->name('dashboard-tridharma');
        Route::get('/lkpt', \App\Livewire\Akreditasi\Lkps\LkptDashboard::class)->name('lkpt-dashboard-page');
        Route::get('/lkpt-export', function (\Illuminate\Http\Request $r) {
            $ts = $r->integer('ts') ?: null;
            return app(\App\Services\Lkpt\LkptExportService::class, ['ts' => $ts])
                ->stream('LKPT-Tazkia-' . ($ts ?: 'TS') . '.xlsx');
        })->name('lkpt-export');
        Route::get('/lkps-dkps/{prodi}/excel', [\App\Http\Controllers\ReportController::class, 'lkpsDkpsExcel'])->name('lkps-dkps-excel');
        Route::get('/lkps-dkps/{prodi}/pdf', [\App\Http\Controllers\ReportController::class, 'lkpsDkpsPdf'])->name('lkps-dkps-pdf');
        Route::get('/lkps-data', \App\Livewire\Akreditasi\Lkps\DataMetrik::class)->name('lkps-data');
        Route::get('/lkps-rekap', \App\Livewire\Akreditasi\Lkps\RekapTs::class)->name('lkps-rekap');
        Route::get('/lkps-data/{prodi}/detail/{kode}', \App\Livewire\Akreditasi\Lkps\Detail::class)->name('lkps-detail');

        Route::get('/proses', \App\Livewire\Akreditasi\Proses\Index::class)->name('proses.index');
        Route::get('/proses/{proses}', \App\Livewire\Akreditasi\Proses\Show::class)->name('proses.show');
        Route::get('/proses/led/{section}/edit', \App\Livewire\Akreditasi\Proses\LedEditor::class)->name('proses.led-editor');
        Route::get('/proses/lkps/{tabel}/edit', \App\Livewire\Akreditasi\Proses\LkpsEditor::class)->name('proses.lkps-editor');
        Route::get('/dosen-sk/{nidn}/{jenis?}', [\App\Http\Controllers\DosenSkController::class, 'show'])->name('dosen-sk.show');
        Route::get('/dosen-foto/{idSdm}', [\App\Http\Controllers\DosenFotoController::class, 'show'])->name('dosen-foto.show');
    });

    // Master Data Institusi (profil PT) — masuk grup Administrasi, bukan Akreditasi.
    Route::get('/institusi/profil', \App\Livewire\Akreditasi\Institusi\Profil::class)
        ->middleware('permission:akreditasi.view')->name('institusi.profil');

    // AMI (Audit Mutu Internal)
    Route::prefix('ami')->name('ami.')->middleware('permission:ami.view|ami.tindak_lanjut|ami.audit')->group(function () {
        // Temuan & RTL — auditee (ami.tindak_lanjut) mengisi RTL atas temuan unitnya; manajer & auditor juga akses.
        Route::get('/temuan', \App\Livewire\Ami\Temuan\Index::class)->name('temuan.index');
        Route::get('/temuan/{temuan}', \App\Livewire\Ami\Temuan\Show::class)->name('temuan.show')->whereNumber('temuan');

        // Auditor (ami.audit) + pengelola (ami.view): plotting jadwal, pelaksanaan audit, buat/ubah temuan.
        // Pembatasan halus (Ketua vs Anggota vs penugasan jadwal) ditegakkan di komponen.
        Route::middleware('permission:ami.view|ami.audit')->group(function () {
            Route::get('/jadwal', \App\Livewire\Ami\Jadwal\Index::class)->name('jadwal.index');
            Route::get('/jadwal/export-pdf', [\App\Http\Controllers\ReportController::class, 'amiJadwalRekapPdf'])->name('jadwal.export-pdf');
            Route::get('/jadwal/export-excel', [\App\Http\Controllers\ReportController::class, 'amiJadwalRekapExcel'])->name('jadwal.export-excel');
            Route::get('/jadwal/create', \App\Livewire\Ami\Jadwal\Form::class)->name('jadwal.create');
            Route::get('/jadwal/{jadwal}/edit', \App\Livewire\Ami\Jadwal\Form::class)->name('jadwal.edit');
            Route::get('/pelaksanaan/{jadwal}', \App\Livewire\Ami\Pelaksanaan\Show::class)->name('pelaksanaan.show');
            Route::get('/pelaksanaan/{jadwal}/visit/create', \App\Livewire\Ami\Pelaksanaan\VisitForm::class)->name('pelaksanaan.visit.create');
            Route::get('/pelaksanaan/{jadwal}/visit/{visit}/edit', \App\Livewire\Ami\Pelaksanaan\VisitForm::class)->name('pelaksanaan.visit.edit');
            Route::get('/temuan/create', \App\Livewire\Ami\Temuan\Form::class)->name('temuan.create');
            Route::get('/temuan/{temuan}/edit', \App\Livewire\Ami\Temuan\Form::class)->name('temuan.edit');
            // Formulir resmi FM-AMI (PDF)
            Route::get('/jadwal/{jadwal}/form/surat-tugas', [\App\Http\Controllers\ReportController::class, 'amiSuratTugas'])->name('form.surat-tugas');
            Route::get('/jadwal/{jadwal}/form/rencana', [\App\Http\Controllers\ReportController::class, 'amiRencana'])->name('form.rencana');
            Route::get('/jadwal/{jadwal}/form/checklist', [\App\Http\Controllers\ReportController::class, 'amiChecklist'])->name('form.checklist');
            Route::get('/jadwal/{jadwal}/form/daftar-hadir', [\App\Http\Controllers\ReportController::class, 'amiDaftarHadir'])->name('form.daftar-hadir');
            Route::get('/jadwal/{jadwal}/form/ptk', [\App\Http\Controllers\ReportController::class, 'amiPtkJadwal'])->name('form.ptk-jadwal');
            Route::get('/temuan/{temuan}/form/ptk', [\App\Http\Controllers\ReportController::class, 'amiPtk'])->name('form.ptk');
            // Narasi/Kesimpulan Audit — pengelola (ami.view) & KETUA tim (ami.audit).
            // Pembatasan halus (isKetuaAuditor + scope unit yang dipimpin) ditegakkan di komponen Narasi.
            Route::get('/laporan/narasi', \App\Livewire\Ami\Laporan\Narasi::class)->name('laporan.narasi');
            // Cetak Laporan Jilid — sama seperti Narasi: pengelola (ami.view) & KETUA tim (ami.audit).
            // Pembatasan halus (isKetuaAuditor) ditegakkan di ReportController::amiLaporanJilid.
            Route::get('/periode/{periode}/laporan-jilid', [\App\Http\Controllers\ReportController::class, 'amiLaporanJilid'])->name('laporan.jilid');
            Route::get('/periode/{periode}/laporan-jilid-docx', [\App\Http\Controllers\ReportController::class, 'amiLaporanJilidDocx'])->name('laporan.jilid-docx');
            // Unduh SK / Korespondensi periode AMI — dapat diakses auditor (ami.audit) & pengelola.
            Route::get('/periode/{periode}/dokumen/{document}/download', [\App\Http\Controllers\ReportController::class, 'amiPeriodeDokumen'])->name('periode.dokumen.download');
            // Daftar Laporan AMI — pengelola & KETUA tim boleh lihat/unduh; generate/hapus tetap pengelola saja
            // (ditegakkan di komponen Index & blade @can('ami.view')).
            Route::get('/laporan', \App\Livewire\Ami\Laporan\Index::class)->name('laporan.index');
        });

        // Manajemen siklus AMI — hanya pengelola (ami.view): master auditor, periode, laporan.
        Route::middleware('permission:ami.view')->group(function () {
            Route::get('/auditor', \App\Livewire\Ami\Auditor\Index::class)->name('auditor.index');
            Route::get('/auditor/create', \App\Livewire\Ami\Auditor\Form::class)->name('auditor.create');
            Route::get('/auditor/{auditor}/edit', \App\Livewire\Ami\Auditor\Form::class)->name('auditor.edit');
            Route::get('/periode', \App\Livewire\Ami\Periode\Index::class)->name('periode.index');
            Route::get('/periode/{periode}/tim', \App\Livewire\Ami\Periode\Tim::class)->name('periode.tim');
            Route::get('/periode/{periode}/opening', \App\Livewire\Ami\Periode\Acara::class)->defaults('mode', 'opening')->name('periode.opening');
            Route::get('/periode/{periode}/closing', \App\Livewire\Ami\Periode\Acara::class)->defaults('mode', 'closing')->name('periode.closing');
            Route::get('/periode/{periode}/berita-acara/{mode}', [\App\Http\Controllers\ReportController::class, 'amiBeritaAcara'])->name('periode.berita-acara');
            Route::get('/periode/{periode}/sk', [\App\Http\Controllers\ReportController::class, 'amiSkTim'])->name('periode.sk');
            Route::get('/periode/{periode}/form/log-temuan', [\App\Http\Controllers\ReportController::class, 'amiLogTemuan'])->name('form.log-temuan');
        });
    });

    // Pengendalian & Peningkatan
    Route::prefix('pengendalian')->name('pengendalian.')->group(function () {
        // RTM Index: konten adaptif — pengelola (pengendalian.view) melihat semua RTM + kelola;
        // user lain hanya RTM tempat dirinya jadi peserta, read-only (lihat Index::render()).
        // Karena itu route ini SENGAJA tak digembok permission, agar tetap satu menu "RTM" saja.
        Route::get('/rtm', \App\Livewire\Pengendalian\Rtm\Index::class)->name('rtm.index');
        // /rtm/create HARUS terdaftar SEBELUM /rtm/{rtm} — segmen statis vs wildcard 2-segmen
        // yang sama, Laravel mencocokkan berdasar urutan registrasi, bukan spesifisitas.
        Route::get('/rtm/create', \App\Livewire\Pengendalian\Rtm\Form::class)->name('rtm.create')->middleware('permission:pengendalian.view');
        // RTM Show + formulir cetaknya: dibuka pengelola (pengendalian.view) MAUPUN peserta
        // terdaftar di RTM ybs meski tanpa permission tsb — pembatasan halus ditegakkan
        // di Show::mount() / ReportController (bandingkan pola isKetuaAuditor() di modul AMI).
        Route::get('/rtm/{rtm}', \App\Livewire\Pengendalian\Rtm\Show::class)->name('rtm.show');
        Route::get('/rtm/{rtm}/edit', \App\Livewire\Pengendalian\Rtm\Form::class)->name('rtm.edit')->middleware('permission:pengendalian.view');
        Route::get('/rtm/{rtm}/form/notulen', [\App\Http\Controllers\ReportController::class, 'rtmNotulen'])->name('rtm.form.notulen');
        Route::get('/rtm/{rtm}/form/monitoring-rtl', [\App\Http\Controllers\ReportController::class, 'rtmMonitoringRtl'])->name('rtm.form.monitoring-rtl');
    });
    Route::prefix('pengendalian')->name('pengendalian.')->middleware('permission:pengendalian.view')->group(function () {
        Route::get('/ci', \App\Livewire\Pengendalian\Ci\Index::class)->name('ci.index');
        Route::get('/ci/create', \App\Livewire\Pengendalian\Ci\Form::class)->name('ci.create');
        Route::get('/ci/{ci}/edit', \App\Livewire\Pengendalian\Ci\Form::class)->name('ci.edit');

        Route::get('/benchmarking', \App\Livewire\Pengendalian\Benchmarking\Index::class)->name('benchmarking.index');
        Route::get('/benchmarking/create', \App\Livewire\Pengendalian\Benchmarking\Form::class)->name('benchmarking.create');
        Route::get('/benchmarking/{benchmarking}/edit', \App\Livewire\Pengendalian\Benchmarking\Form::class)->name('benchmarking.edit');

        Route::get('/revisi-standar', \App\Livewire\Pengendalian\RevisiStandar\Index::class)->name('revisi-standar.index');
        Route::get('/revisi-standar/create', \App\Livewire\Pengendalian\RevisiStandar\Form::class)->name('revisi-standar.create');
        Route::get('/revisi-standar/{request}', \App\Livewire\Pengendalian\RevisiStandar\Show::class)->name('revisi-standar.show');
        Route::get('/revisi-standar/{request}/edit', \App\Livewire\Pengendalian\RevisiStandar\Form::class)->name('revisi-standar.edit');
    });

    // Monev (Monitoring & Evaluasi)
    Route::prefix('monev')->name('monev.')->middleware('permission:monev.view')->group(function () {
        Route::get('/periode', \App\Livewire\Monev\Periode\Index::class)->name('periode.index');
        Route::get('/pelaksanaan', \App\Livewire\Monev\Pelaksanaan\Index::class)->name('pelaksanaan.index');
        Route::get('/monitoring', \App\Livewire\Monev\Monitoring::class)->name('monitoring');
        Route::get('/pelaksanaan/create', \App\Livewire\Monev\Pelaksanaan\Form::class)->name('pelaksanaan.create')->middleware('permission:monev.manage');
        Route::get('/pelaksanaan/{pelaksanaan}/edit', \App\Livewire\Monev\Pelaksanaan\Form::class)->name('pelaksanaan.edit')->middleware('permission:monev.manage');
    });

    // Dampak Tridarma (Permen 39/2025) — laporan dampak pendidikan/penelitian/PkM per tahun & unit.
    Route::get('/dampak-tridarma', \App\Livewire\DampakTridarma\Index::class)->name('dampak-tridarma.index')->middleware('permission:monev.view');

    // Survei Kepuasan
    Route::prefix('survei')->name('survei.')->middleware('permission:survei.view')->group(function () {
        Route::get('/', \App\Livewire\Survei\Index::class)->name('index');
        Route::get('/buat', \App\Livewire\Survei\Builder::class)->name('builder.create');
        Route::get('/{template}/edit', \App\Livewire\Survei\Builder::class)->name('builder.edit');
        Route::get('/{survei}/analisis', \App\Livewire\Survei\Analisis::class)->name('analisis');
    });

    // Tracer Study Alumni
    Route::prefix('tracer')->name('tracer.')->middleware('permission:tracer.view')->group(function () {
        Route::get('/', \App\Livewire\Tracer\Index::class)->name('index');
        Route::get('/create', \App\Livewire\Tracer\Form::class)->name('create');
        Route::get('/{alumni}/edit', \App\Livewire\Tracer\Form::class)->name('edit');
    });

    // Notifikasi
    Route::prefix('notifikasi')->name('notifikasi.')->group(function () {
        Route::get('/', \App\Livewire\Notifikasi\Index::class)->name('index');
    });

    // Approval (workflow template + request inbox)
    Route::prefix('approval')->name('approval.')->group(function () {
        Route::middleware(['role:admin|lpm'])->group(function () {
            Route::get('/workflow', \App\Livewire\Approval\Workflow\Index::class)->name('workflow.index');
            Route::get('/workflow/create', \App\Livewire\Approval\Workflow\Form::class)->name('workflow.create');
            Route::get('/workflow/{workflow}/edit', \App\Livewire\Approval\Workflow\Form::class)->name('workflow.edit');
        });
        Route::get('/request', \App\Livewire\Approval\Request\Index::class)->name('request.index');
        Route::get('/request/{request}', \App\Livewire\Approval\Request\Show::class)->name('request.show');
    });

    // Histori Tahunan (arsip rekap per tahun akademik, hanya-baca)
    Route::get('/histori-tahunan', \App\Livewire\Histori\Tahunan::class)->name('histori.tahunan')->middleware('role:admin|lpm');

    // Kalender SPMI
    Route::get('/kalender', \App\Livewire\Calendar\Index::class)->name('calendar.index');
    Route::get('/api/calendar/events', [\App\Http\Controllers\CalendarController::class, 'events'])->name('calendar.events');

    // Report Generator (PDF + Excel)
    Route::get('/reports', \App\Livewire\Reports\Center::class)->name('reports.center')->middleware('permission:laporan.view');
    Route::prefix('reports')->name('reports.')->middleware('permission:laporan.export')->group(function () {
        Route::get('/monev/{periode}/pdf',   [\App\Http\Controllers\ReportController::class, 'monevPdf'])->name('monev.pdf');
        Route::get('/monev/{periode}/excel', [\App\Http\Controllers\ReportController::class, 'monevExcel'])->name('monev.excel');
        Route::get('/ami/{periode}/pdf',     [\App\Http\Controllers\ReportController::class, 'amiPdf'])->name('ami.pdf');
        Route::get('/ami/{periode}/excel',   [\App\Http\Controllers\ReportController::class, 'amiExcel'])->name('ami.excel');
        Route::get('/ami/{periode}/form/monitoring-rtl', [\App\Http\Controllers\ReportController::class, 'amiMonitoringRtl'])->name('ami.form.monitoring-rtl');
        Route::get('/ami/{periode}/form/monitoring-rtl-taz', [\App\Http\Controllers\ReportController::class, 'amiMonitoringRtlTaz'])->name('ami.form.monitoring-rtl-taz');
        Route::get('/ikm/{template}/pdf',    [\App\Http\Controllers\ReportController::class, 'ikmPdf'])->name('ikm.pdf');
        Route::get('/ikm/{template}/excel',  [\App\Http\Controllers\ReportController::class, 'ikmExcel'])->name('ikm.excel');
        Route::get('/tracer/pdf',            [\App\Http\Controllers\ReportController::class, 'tracerPdf'])->name('tracer.pdf');
        Route::get('/tracer/excel',          [\App\Http\Controllers\ReportController::class, 'tracerExcel'])->name('tracer.excel');
        Route::get('/led/{proses}/pdf',      [\App\Http\Controllers\ReportController::class, 'ledPdf'])->name('led.pdf');
        Route::get('/lkps/{proses}/excel',   [\App\Http\Controllers\ReportController::class, 'lkpsExcel'])->name('lkps.excel');
    });

    // Profil
    Route::get('/profil', \App\Livewire\Profile::class)->name('profile');

    // Admin
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/pengguna', \App\Livewire\Admin\Users\Index::class)->name('users.index')->middleware('permission:users.manage');
        Route::get('/master', \App\Livewire\Admin\Master\Index::class)->name('master.index')->middleware('permission:master.manage');
        Route::get('/log-aktivitas', \App\Livewire\Admin\ActivityLog\Index::class)->name('log-aktivitas')->middleware('role:admin');
    });
});
