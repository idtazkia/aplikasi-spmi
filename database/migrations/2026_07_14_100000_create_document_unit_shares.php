<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Berbagi dokumen Pusat Arsip antar unit: pivot document_unit_shares (dibagikan ke unit tertentu)
 * + kolom shared_all (dibagikan ke SEMUA unit). Visibilitas: pemilik unit (rekursif ke bawah) +
 * unit tujuan share + shared_all; admin/LPM/pimpinan universitas melihat semua.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_unit_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerjas')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['document_id', 'unit_kerja_id']);
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->boolean('shared_all')->default(false)->after('is_public');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('shared_all');
        });
        Schema::dropIfExists('document_unit_shares');
    }
};
