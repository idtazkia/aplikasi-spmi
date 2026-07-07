<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ami_visit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ami_jadwal_id')->constrained('ami_jadwals')->cascadeOnDelete();
            $table->enum('jenis', ['opening', 'audit_visit', 'closing']);
            $table->timestamp('tanggal_jam');
            $table->json('peserta')->nullable(); // [{nama, jabatan, pihak}]
            $table->longText('notulen')->nullable(); // rich text
            $table->foreignId('notulen_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->foreignId('dicatat_oleh')->constrained('users');
            $table->timestamps();

            $table->index(['ami_jadwal_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ami_visit_logs');
    }
};
