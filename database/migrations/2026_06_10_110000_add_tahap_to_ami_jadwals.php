<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tahap AMI (Permendiktisaintek/Panduan AMI Tazkia): kecukupan (desk) → kepatuhan (visitasi). */
return new class extends Migration {
    public function up(): void {
        Schema::table('ami_jadwals', function (Blueprint $t) {
            $t->string('tahap', 20)->default('kecukupan')->after('ami_periode_id'); // kecukupan|kepatuhan
        });
    }
    public function down(): void {
        Schema::table('ami_jadwals', fn (Blueprint $t) => $t->dropColumn('tahap'));
    }
};
