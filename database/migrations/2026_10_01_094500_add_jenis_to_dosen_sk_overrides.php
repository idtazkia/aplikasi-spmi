<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Generalisasi dosen_sk_overrides utk >1 jenis SK per dosen (status, jabatan, dst). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dosen_sk_overrides', function (Blueprint $table) {
            $table->dropUnique(['nidn']);
            $table->string('jenis')->default('status')->after('nidn');
            $table->unique(['nidn', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::table('dosen_sk_overrides', function (Blueprint $table) {
            $table->dropUnique(['nidn', 'jenis']);
            $table->dropColumn('jenis');
            $table->unique(['nidn']);
        });
    }
};
