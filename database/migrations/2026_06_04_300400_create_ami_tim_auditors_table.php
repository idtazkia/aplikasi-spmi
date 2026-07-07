<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ami_tim_auditors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ami_jadwal_id')->constrained('ami_jadwals')->cascadeOnDelete();
            $table->foreignId('auditor_id')->constrained('auditors')->cascadeOnDelete();
            $table->enum('role', ['lead', 'member', 'observer'])->default('member');
            $table->timestamps();

            $table->unique(['ami_jadwal_id', 'auditor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ami_tim_auditors');
    }
};
