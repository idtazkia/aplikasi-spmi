<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formulir_spmis', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('kode')->unique(); // FORM-AMI-001, FORM-MONEV-001
            $table->enum('kategori', [
                'penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan',
                'audit', 'monitoring', 'survei', 'rtm', 'umum'
            ]);
            $table->text('deskripsi')->nullable();
            $table->text('cara_pengisian')->nullable();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete(); // template file
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->boolean('aktif')->default(true);
            $table->string('versi', 20)->default('1.0');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['kategori', 'aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formulir_spmis');
    }
};
