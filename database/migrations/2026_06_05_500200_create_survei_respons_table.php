<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survei_respons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survei_template_id')->constrained()->cascadeOnDelete();
            $table->foreignId('responden_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('token_anonim', 60)->unique()->nullable();
            $table->string('nama_responden')->nullable();
            $table->string('email_responden')->nullable();
            $table->string('identifier_responden')->nullable(); // NIM/NIDN/dll
            $table->json('demografi')->nullable(); // {prodi, semester, dll}
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['survei_template_id', 'completed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survei_respons');
    }
};
