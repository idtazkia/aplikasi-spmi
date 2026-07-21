<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Poin asesmen resmi LAMEMBA bisa panjang (>255 karakter) → lebarkan nama indikator ke TEXT.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instrument_indicators', function (Blueprint $table) {
            $table->text('nama')->change();
        });
    }

    public function down(): void
    {
        Schema::table('instrument_indicators', function (Blueprint $table) {
            $table->string('nama', 255)->change();
        });
    }
};
