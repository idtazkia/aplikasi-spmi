<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('standar_mutu_pics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standar_mutu_id')->constrained('standar_mutus')->cascadeOnDelete();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerjas')->cascadeOnDelete();
            $table->enum('peran', ['penetapan', 'pelaksanaan']);
            $table->timestamps();

            $table->unique(['standar_mutu_id', 'unit_kerja_id', 'peran'], 'standar_mutu_pic_unik');
            $table->index(['unit_kerja_id', 'peran']);
        });

        // Migrasi data lama: pic_unit_id tunggal → peran 'pelaksanaan'
        // (peran yang menggerakkan MONEV & auditi AMI). Kolom pic_unit_id dipertahankan.
        $rows = DB::table('standar_mutus')->whereNotNull('pic_unit_id')->get(['id', 'pic_unit_id']);
        $now = now();
        foreach ($rows as $r) {
            DB::table('standar_mutu_pics')->insertOrIgnore([
                'standar_mutu_id' => $r->id,
                'unit_kerja_id'   => $r->pic_unit_id,
                'peran'           => 'pelaksanaan',
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('standar_mutu_pics');
    }
};
