<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Narasi laporan AMI per auditi (Temuan Positif & Kesimpulan Audit) + Kesimpulan Umum periode,
 *  untuk Laporan AMI jilid (format resmi LPM). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ami_laporan_auditis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ami_periode_id')->constrained('ami_periodes')->cascadeOnDelete();
            $table->foreignId('auditi_unit_id')->constrained('unit_kerjas')->cascadeOnDelete();
            $table->longText('temuan_positif')->nullable();
            $table->longText('kesimpulan_audit')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['ami_periode_id', 'auditi_unit_id']);
        });

        Schema::table('ami_periodes', function (Blueprint $table) {
            $table->longText('kesimpulan_umum')->nullable()->after('deskripsi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ami_laporan_auditis');
        Schema::table('ami_periodes', function (Blueprint $table) {
            $table->dropColumn('kesimpulan_umum');
        });
    }
};
