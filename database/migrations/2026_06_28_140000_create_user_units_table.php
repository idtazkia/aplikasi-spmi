<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Relasi many-to-many user ↔ unit kerja (satu user bisa menjabat di >1 unit).
 * Kolom users.unit_kerja_id DIPERTAHANKAN sebagai unit utama/default (backward-compat).
 * Pivot ini diisi awal dari unit_kerja_id yang ada, lalu bisa ditambah lewat UI.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerjas')->cascadeOnDelete();
            $table->string('jabatan')->nullable();   // mis. "Kaprodi", "Kepala Biro" (opsional)
            $table->timestamps();

            $table->unique(['user_id', 'unit_kerja_id'], 'user_unit_unik');
            $table->index('unit_kerja_id');
        });

        // Seed dari unit utama yang ada → tiap user punya minimal 1 baris pivot.
        $now = now();
        $rows = DB::table('users')->whereNotNull('unit_kerja_id')->get(['id', 'unit_kerja_id']);
        foreach ($rows as $r) {
            DB::table('user_units')->insertOrIgnore([
                'user_id'       => $r->id,
                'unit_kerja_id' => $r->unit_kerja_id,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_units');
    }
};
