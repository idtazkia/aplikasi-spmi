<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Skala penilaian checklist AMI diganti:
 *   sesuai → memenuhi, sebagian → belum_memenuhi, tidak_sesuai → menyimpang,
 *   + nilai baru: melampaui. belum_dinilai tetap (status default sebelum dinilai).
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1) Superset enum (lama + baru) agar data bisa dipindah tanpa error.
        DB::statement("ALTER TABLE ami_checklists MODIFY status_pemenuhan
            ENUM('sesuai','sebagian','tidak_sesuai','belum_dinilai','memenuhi','melampaui','belum_memenuhi','menyimpang')
            NOT NULL DEFAULT 'belum_dinilai'");

        // 2) Remap data lama → baru.
        DB::table('ami_checklists')->where('status_pemenuhan', 'sesuai')->update(['status_pemenuhan' => 'memenuhi']);
        DB::table('ami_checklists')->where('status_pemenuhan', 'sebagian')->update(['status_pemenuhan' => 'belum_memenuhi']);
        DB::table('ami_checklists')->where('status_pemenuhan', 'tidak_sesuai')->update(['status_pemenuhan' => 'menyimpang']);

        // 3) Enum final (hanya nilai baru).
        DB::statement("ALTER TABLE ami_checklists MODIFY status_pemenuhan
            ENUM('belum_dinilai','memenuhi','melampaui','belum_memenuhi','menyimpang')
            NOT NULL DEFAULT 'belum_dinilai'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE ami_checklists MODIFY status_pemenuhan
            ENUM('sesuai','sebagian','tidak_sesuai','belum_dinilai','memenuhi','melampaui','belum_memenuhi','menyimpang')
            NOT NULL DEFAULT 'belum_dinilai'");

        DB::table('ami_checklists')->where('status_pemenuhan', 'memenuhi')->update(['status_pemenuhan' => 'sesuai']);
        DB::table('ami_checklists')->where('status_pemenuhan', 'melampaui')->update(['status_pemenuhan' => 'sesuai']); // best-effort
        DB::table('ami_checklists')->where('status_pemenuhan', 'belum_memenuhi')->update(['status_pemenuhan' => 'sebagian']);
        DB::table('ami_checklists')->where('status_pemenuhan', 'menyimpang')->update(['status_pemenuhan' => 'tidak_sesuai']);

        DB::statement("ALTER TABLE ami_checklists MODIFY status_pemenuhan
            ENUM('sesuai','sebagian','tidak_sesuai','belum_dinilai')
            NOT NULL DEFAULT 'belum_dinilai'");
    }
};
