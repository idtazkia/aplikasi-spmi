<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('visi_misi_tujuan_histories');
        Schema::dropIfExists('visi_misi_tujuans');

        Schema::create('visi_misi_dokumens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerjas')->cascadeOnDelete();
            $table->foreignId('visi_misi_periode_id')->constrained('visi_misi_periodes')->cascadeOnDelete();
            $table->text('visi')->nullable();
            $table->text('misi')->nullable();
            $table->text('tujuan')->nullable();
            $table->text('nilai')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['unit_kerja_id', 'visi_misi_periode_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visi_misi_dokumens');
    }
};
