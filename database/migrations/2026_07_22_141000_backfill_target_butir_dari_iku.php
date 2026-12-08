<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Susulan migrasi sebelumnya (2026_07_22_140000): backfill iku_id/judul sudah jalan, tapi
 * target_nilai/satuan butir lama belum ikut diisi dari IKU-nya (padahal IKU-nya sudah py
 * target+satuan jelas). Isi sekarang, hormati target_tahunan (override tahun berjalan Renop)
 * bila ada, jatuh ke target dasar — sama seperti resolusi di Renop::generateButirDariSasaranStrategis().
 * Hanya menyentuh butir yang target_nilai-nya masih kosong (tidak menimpa isian manual user).
 */
return new class extends Migration
{
    public function up(): void
    {
        $butirs = DB::table('sasaran_mutus')
            ->whereNotNull('iku_id')
            ->whereNull('target_nilai')
            ->get();

        foreach ($butirs as $b) {
            $iku = DB::table('ikus')->where('id', $b->iku_id)->first();
            if (!$iku) continue;

            $tahun = DB::table('renops')->where('renops.id', $b->renop_id)
                ->join('tahun_akademiks', 'renops.tahun_akademik_id', '=', 'tahun_akademiks.id')
                ->value('tahun_akademiks.tahun_mulai');

            $targetTahunan = $iku->target_tahunan ? json_decode($iku->target_tahunan, true) : [];
            $target = $targetTahunan[(string) $tahun] ?? $iku->target;

            DB::table('sasaran_mutus')->where('id', $b->id)->update([
                'target_nilai' => is_numeric($target) ? $target : null,
                'satuan'       => $iku->satuan,
            ]);
        }
    }

    public function down(): void
    {
        // Tak dipulihkan — cuma mengisi kekosongan, tidak menimpa data yg sudah ada.
    }
};
