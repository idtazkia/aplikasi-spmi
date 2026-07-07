<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menyelaraskan status_capaian Monev Pelaksanaan ke 4 kategori (selaras checklist AMI):
 *   memenuhi | melampaui | belum_memenuhi | menyimpang  (+ belum_dinilai).
 * Status kini DIPILIH MANUAL oleh petugas, tidak lagi dihitung otomatis dari angka.
 *
 * Pemetaan data lama → baru (menyimpang TIDAK dihasilkan otomatis; itu pilihan manual baru):
 *   tercapai + capaian>target → melampaui;  tercapai lainnya → memenuhi
 *   sebagian / tidak_tercapai → belum_memenuhi
 *   belum_dinilai → belum_dinilai
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1) Perluas enum ke superset (lama + baru) agar data bisa dipindah tanpa error.
        DB::statement("ALTER TABLE monev_pelaksanaans MODIFY status_capaian
            ENUM('tercapai','sebagian','tidak_tercapai','belum_dinilai','memenuhi','melampaui','belum_memenuhi','menyimpang')
            NOT NULL DEFAULT 'belum_dinilai'");

        // 2) Remap data lama.
        DB::statement("UPDATE monev_pelaksanaans SET status_capaian='melampaui'
            WHERE status_capaian='tercapai' AND capaian IS NOT NULL AND target IS NOT NULL AND capaian > target");
        DB::statement("UPDATE monev_pelaksanaans SET status_capaian='memenuhi'       WHERE status_capaian='tercapai'");
        DB::statement("UPDATE monev_pelaksanaans SET status_capaian='belum_memenuhi' WHERE status_capaian IN ('sebagian','tidak_tercapai')");

        // 3) Kunci enum ke kategori final.
        DB::statement("ALTER TABLE monev_pelaksanaans MODIFY status_capaian
            ENUM('memenuhi','melampaui','belum_memenuhi','menyimpang','belum_dinilai')
            NOT NULL DEFAULT 'belum_dinilai'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE monev_pelaksanaans MODIFY status_capaian
            ENUM('tercapai','sebagian','tidak_tercapai','belum_dinilai','memenuhi','melampaui','belum_memenuhi','menyimpang')
            NOT NULL DEFAULT 'belum_dinilai'");

        DB::statement("UPDATE monev_pelaksanaans SET status_capaian='tercapai'       WHERE status_capaian IN ('memenuhi','melampaui')");
        DB::statement("UPDATE monev_pelaksanaans SET status_capaian='tidak_tercapai' WHERE status_capaian IN ('belum_memenuhi','menyimpang')");

        DB::statement("ALTER TABLE monev_pelaksanaans MODIFY status_capaian
            ENUM('tercapai','sebagian','tidak_tercapai','belum_dinilai')
            NOT NULL DEFAULT 'belum_dinilai'");
    }
};
