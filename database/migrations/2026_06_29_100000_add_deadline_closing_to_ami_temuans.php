<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Batas waktu closing temuan — ditetapkan AUDITOR saat membuat temuan
 * (mis. KTS Major 30 hari, Minor 60, Observasi 90). Temuan yang lewat tenggat
 * & belum closed ditandai overdue.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ami_temuans', function (Blueprint $table) {
            $table->date('deadline_closing')->nullable()->after('status_tindak_lanjut');
        });
    }

    public function down(): void
    {
        Schema::table('ami_temuans', function (Blueprint $table) {
            $table->dropColumn('deadline_closing');
        });
    }
};
