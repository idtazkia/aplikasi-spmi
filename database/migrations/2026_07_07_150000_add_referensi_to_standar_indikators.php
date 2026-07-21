<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Referensi/landasan aturan per indikator (UU, Permendiktisaintek, BAN-PT, LAM, RIP, Renstra, dll)
 *  — dipakai juga sebagai saran/rujukan di penilaian auditor AMI. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('standar_indikators', function (Blueprint $table) {
            $table->json('referensi')->nullable()->after('strategi');
        });
    }

    public function down(): void
    {
        Schema::table('standar_indikators', function (Blueprint $table) {
            $table->dropColumn('referensi');
        });
    }
};
