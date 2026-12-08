<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // RTM bisa berupa rangkaian acara lebih dari 1 hari (mis. rapat kerja tahunan) —
        // 'tanggal' tetap jadi hari mulai, 'tanggal_selesai' opsional (null = acara 1 hari).
        // Tiap butir agenda (kolom 'agenda' JSON, sudah ada) ikut dapat field 'tanggal'
        // opsional per item agar bisa ditandai jatuh di hari keberapa dalam rentang ini.
        Schema::table('rtms', function (Blueprint $table) {
            $table->date('tanggal_selesai')->nullable()->after('tanggal');
        });
    }

    public function down(): void
    {
        Schema::table('rtms', function (Blueprint $table) {
            $table->dropColumn('tanggal_selesai');
        });
    }
};
