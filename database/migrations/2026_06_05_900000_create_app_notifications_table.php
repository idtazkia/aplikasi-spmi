<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tipe')->index(); // rtl_overdue, akreditasi_expired, monev_due, audit_upcoming, approval_pending, info
            $table->string('judul');
            $table->text('pesan');
            $table->enum('level', ['info', 'warning', 'critical'])->default('info');
            $table->string('aksi_url')->nullable();
            $table->string('aksi_label')->nullable();
            $table->string('related_type')->nullable(); // polymorphic
            $table->unsignedBigInteger('related_id')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at']);
            $table->index(['related_type', 'related_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
    }
};
