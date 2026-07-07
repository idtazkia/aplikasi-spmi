<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('instrument_criterias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akreditasi_instrument_id')->constrained()->cascadeOnDelete();
            $table->string('kode'); // C1, C2, dst
            $table->string('nama');
            $table->decimal('bobot', 5, 2)->default(0); // bobot dalam persen
            $table->enum('kategori', ['input', 'proses', 'output', 'umum'])->default('umum');
            $table->integer('urutan')->default(0);
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('instrument_criterias');
    }
};
