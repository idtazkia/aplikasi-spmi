<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom `tema` fase RIP bersifat OPSIONAL di form CRUD → jadikan nullable
 * agar fase tanpa tema bisa disimpan (sebelumnya NOT NULL → gagal insert).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rip_fases', function (Blueprint $table) {
            $table->string('tema')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('rip_fases', function (Blueprint $table) {
            $table->string('tema')->nullable(false)->default('')->change();
        });
    }
};
