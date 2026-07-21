<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sasaran_strategis', function (Blueprint $table) {
            // Tautan ke Arah Strategis RIP (key stabil, boleh >1). Bila terisi → justifikasi warisan (read-only).
            $table->json('rip_arah_keys')->nullable()->after('deskripsi');
            // Justifikasi manual (butir tanpa kaitan RIP): [{referensi_id, catatan}]
            $table->json('justifikasi')->nullable()->after('rip_arah_keys');
        });

        // PIC multi unit.
        Schema::create('sasaran_strategis_pic_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sasaran_strategis_id')->constrained('sasaran_strategis')->cascadeOnDelete();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerjas')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['sasaran_strategis_id', 'unit_kerja_id'], 'ss_pic_unit_unique');
        });

        // Backfill pivot dari kolom pic_unit_id lama.
        $rows = \Illuminate\Support\Facades\DB::table('sasaran_strategis')
            ->whereNotNull('pic_unit_id')->get(['id', 'pic_unit_id']);
        foreach ($rows as $r) {
            \Illuminate\Support\Facades\DB::table('sasaran_strategis_pic_units')->insertOrIgnore([
                'sasaran_strategis_id' => $r->id,
                'unit_kerja_id'        => $r->pic_unit_id,
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sasaran_strategis_pic_units');
        Schema::table('sasaran_strategis', function (Blueprint $table) {
            $table->dropColumn(['rip_arah_keys', 'justifikasi']);
        });
    }
};
