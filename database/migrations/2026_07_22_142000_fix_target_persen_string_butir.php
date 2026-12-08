<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Perbaikan migrasi sebelumnya (2026_07_22_141000): target_tahunan IKU tersimpan sbg string
 * berimbuhan satuan (mis. "60%"), bukan angka murni — is_numeric("60%") = false, jadi 21 dari
 * 24 butir gagal terisi target_nilai (dapat NULL). Cast (float) mengekstrak bagian numerik di
 * depan string dgn benar ("60%" -> 60.0), konsisten dgn cara AkreditasiScoreService::dariIku().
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
                'target_nilai' => $target !== null && $target !== '' ? (float) $target : null,
            ]);
        }
    }

    public function down(): void
    {
        // Tak dipulihkan — cuma perbaikan pengisian, tidak menimpa data yg sudah ada.
    }
};
