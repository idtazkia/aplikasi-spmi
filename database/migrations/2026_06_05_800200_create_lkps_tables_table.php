<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lkps_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akreditasi_proses_id')->constrained('akreditasi_proses')->cascadeOnDelete();
            $table->string('nomor_tabel'); // cth: Tabel 2.a, Tabel 3.b.1
            $table->string('nama');
            $table->text('keterangan')->nullable();
            $table->json('headers')->nullable(); // [{nama, lebar}]
            $table->json('data_baris')->nullable(); // [[col1, col2, ...], ...]
            $table->foreignId('file_pendukung_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->foreignId('last_edited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('akreditasi_proses_id', 'lkps_proses_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lkps_tables');
    }
};
