<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - Akreditasi tingkat INSTITUSI memakai tabel akreditasi_prodi_aktifs (program_studi_id NULL,
 *   unit_kerja_id = unit Universitas). Maka program_studi_id dibuat nullable.
 * - Master Data Institusi: profil perguruan tinggi (singleton).
 */
return new class extends Migration
{
    public function up(): void
    {
        // program_studi_id boleh NULL untuk record akreditasi institusi.
        DB::statement('ALTER TABLE akreditasi_prodi_aktifs MODIFY program_studi_id BIGINT UNSIGNED NULL');

        if (! Schema::hasTable('institusi_profils')) {
            Schema::create('institusi_profils', function (Blueprint $table) {
                $table->id();
                $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
                $table->string('nama_resmi');
                $table->string('nama_singkat')->nullable();
                $table->string('kode_pt')->nullable();         // Kode PT (PDDikti)
                $table->string('npsn')->nullable();
                $table->string('badan_penyelenggara')->nullable();
                $table->text('alamat')->nullable();
                $table->string('kota')->nullable();
                $table->string('provinsi')->nullable();
                $table->string('kode_pos')->nullable();
                $table->string('telepon')->nullable();
                $table->string('email')->nullable();
                $table->string('website')->nullable();
                $table->string('nama_pimpinan')->nullable();   // Rektor
                $table->string('jabatan_pimpinan')->nullable()->default('Rektor');
                $table->year('tahun_berdiri')->nullable();
                $table->string('no_sk_pendirian')->nullable();
                $table->date('tanggal_sk_pendirian')->nullable();
                $table->foreignId('logo_document_id')->nullable()->constrained('documents')->nullOnDelete();
                $table->text('catatan')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('institusi_profils');
        // Kembalikan NOT NULL (abaikan bila ada record institusi ber-NULL).
        DB::statement('ALTER TABLE akreditasi_prodi_aktifs MODIFY program_studi_id BIGINT UNSIGNED NOT NULL');
    }
};
