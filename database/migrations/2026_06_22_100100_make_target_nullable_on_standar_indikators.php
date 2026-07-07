<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Indikator jenis 'dokumen' tidak punya target angka → target boleh null.
        Schema::table('standar_indikators', function (Blueprint $table) {
            $table->decimal('target', 14, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('standar_indikators', function (Blueprint $table) {
            $table->decimal('target', 14, 2)->default(0)->change();
        });
    }
};
