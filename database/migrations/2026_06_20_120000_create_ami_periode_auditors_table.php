<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ami_periode_auditors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ami_periode_id')->constrained('ami_periodes')->cascadeOnDelete();
            $table->foreignId('auditor_id')->constrained('auditors')->cascadeOnDelete();
            $table->enum('peran', ['ketua', 'sekretaris', 'anggota'])->default('anggota');
            $table->timestamps();

            $table->unique(['ami_periode_id', 'auditor_id'], 'ami_periode_auditor_unik');
            $table->index(['ami_periode_id', 'peran']);
        });

        Schema::table('ami_periodes', function (Blueprint $table) {
            if (! Schema::hasColumn('ami_periodes', 'sk_tanggal')) {
                $table->date('sk_tanggal')->nullable()->after('sk_no');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ami_periode_auditors');
        Schema::table('ami_periodes', function (Blueprint $table) {
            if (Schema::hasColumn('ami_periodes', 'sk_tanggal')) {
                $table->dropColumn('sk_tanggal');
            }
        });
    }
};
