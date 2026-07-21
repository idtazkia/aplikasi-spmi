<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pusat Arsip kini bisa menampung dokumen berupa TAUTAN (URL), bukan hanya file.
 * Tambah kolom `url`; buat `file_path`/`mime_type`/`hash` nullable karena dokumen-tautan
 * tidak punya berkas fisik.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('url', 2048)->nullable()->after('file_path');
            $table->string('file_path')->nullable()->change();
            $table->string('mime_type', 100)->nullable()->change();
            $table->string('hash', 64)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('url');
            // Catatan: kolom lain dibiarkan nullable (rollback aman; data lama tetap terisi).
        });
    }
};
