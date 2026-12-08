<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jam sesi bisa beda tiap hari pada RTM multi-hari (mis. hari terakhir cuma setengah
        // hari) — 'jam_mulai'/'jam_selesai' RTM tetap dipakai utk RTM 1 hari (tak berubah).
        // jadwal_harian: [{tanggal: 'Y-m-d', jam_mulai: 'H:i', jam_selesai: 'H:i'}, ...]
        Schema::table('rtms', function (Blueprint $table) {
            $table->json('jadwal_harian')->nullable()->after('tanggal_selesai');
        });
    }

    public function down(): void
    {
        Schema::table('rtms', function (Blueprint $table) {
            $table->dropColumn('jadwal_harian');
        });
    }
};
