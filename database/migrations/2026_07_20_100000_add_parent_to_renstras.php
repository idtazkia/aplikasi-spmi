<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('renstras', function (Blueprint $table) {
            // Renstra Fakultas MENGINDUK ke Renstra Universitas (bukan ke RIP).
            // RIP hanya dirujuk oleh Renstra Universitas (induk teratas).
            $table->foreignId('rip_id')->nullable()->change();
            $table->foreignId('parent_renstra_id')->nullable()->after('rip_id')
                ->constrained('renstras')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('renstras', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_renstra_id');
            // rip_id dikembalikan wajib (asumsi tak ada baris null saat rollback).
            $table->foreignId('rip_id')->nullable(false)->change();
        });
    }
};
