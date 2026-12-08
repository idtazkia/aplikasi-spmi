<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Bersihkan standar_indikators yatim piatu: StandarMutu punya SoftDeletes, tapi
 * StandarIndikator tidak — jadi saat 8 standar SN-Dikti versi lama (kode SND-DIK-*,
 * katalog klasik sebelum direstrukturisasi ke 17-standar resmi TAZ-* Permendiktisaintek
 * 39/2025) di-soft-delete 2026-06-23, 33 indikator anaknya tertinggal tanpa induk aktif.
 * Ditemukan saat membangun picker "indikator Standar terkait" di Renop — picker sempat
 * menampilkan indikator ini karena query tak memfilter whereHas('standarMutu').
 *
 * 7 baris ami_checklists (jadwal#1, periode "AMI 2025/2026" aktif) ikut menunjuk indikator
 * yatim piatu ini — semuanya status_pemenuhan=belum_dinilai (checklist jadwal itu belum
 * disegarkan sejak restrukturisasi Standar 23 Juni), jadi aman dihapus sebelum indikatornya.
 */
return new class extends Migration
{
    public function up(): void
    {
        $orphanIds = DB::table('standar_indikators')
            ->whereNotIn('standar_mutu_id', DB::table('standar_mutus')->whereNull('deleted_at')->pluck('id'))
            ->pluck('id');

        DB::table('ami_checklists')->whereIn('standar_indikator_id', $orphanIds)->delete();
        DB::table('standar_indikators')->whereIn('id', $orphanIds)->delete();
    }

    public function down(): void
    {
        // Tak dipulihkan — data yatim piatu dari standar yang sudah diarsipkan, tak ada snapshot di sini.
    }
};
