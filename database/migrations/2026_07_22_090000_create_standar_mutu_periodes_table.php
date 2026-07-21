<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Master edisi Standar Mutu (per tahun akademik) — pola Master→Detail seperti Renop.
        Schema::create('standar_mutu_periodes', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();     // tahun mulai akademik (2025 = TA 2025/2026)
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->enum('status', ['draft', 'aktif', 'selesai'])->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Seed edisi 2025 (menaungi 18 standar existing yang sudah bertahun 2025).
        $adminId = DB::table('users')->min('id');
        if (DB::table('standar_mutus')->where('tahun', 2025)->exists()) {
            DB::table('standar_mutu_periodes')->insert([
                'tahun'      => 2025,
                'nama'       => 'Standar Mutu 2025/2026',
                'status'     => 'aktif',
                'created_by' => $adminId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('standar_mutu_periodes');
    }
};
