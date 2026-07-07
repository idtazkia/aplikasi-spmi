<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('led_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akreditasi_proses_id')->constrained('akreditasi_proses')->cascadeOnDelete();
            $table->string('bab'); // A, B, C, D, dst
            $table->string('sub_bab')->nullable(); // C.1, C.2, dst
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('judul');
            $table->longText('konten_rich_text')->nullable();
            $table->foreignId('document_id')->nullable()->constrained('documents')->nullOnDelete(); // export PDF
            $table->foreignId('last_edited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_edited_at')->nullable();
            $table->timestamps();

            $table->index(['akreditasi_proses_id', 'urutan'], 'led_sections_proses_urutan_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('led_sections');
    }
};
