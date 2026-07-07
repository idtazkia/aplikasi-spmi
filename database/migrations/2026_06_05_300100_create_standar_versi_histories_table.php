<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('standar_versi_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standar_mutu_id')->constrained()->cascadeOnDelete();
            $table->string('versi', 20); // cth: 1.0, 1.1, 2.0
            $table->json('snapshot'); // semua field standar pada saat itu
            $table->foreignId('standar_revisi_request_id')->nullable()
                  ->constrained('standar_revisi_requests')->nullOnDelete();
            $table->text('changelog')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['standar_mutu_id', 'versi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standar_versi_histories');
    }
};
