<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Edisi Standar Mutu = 1 per periode (tahun, institusi) yang MENGINDUK ke Renstra Universitas (tunggal).
        Schema::table('standar_mutu_periodes', function (Blueprint $table) {
            $table->foreignId('renstra_id')->nullable()->after('tahun')->constrained('renstras')->nullOnDelete();
        });

        // Backfill: edisi existing → induk Renstra Universitas (renstra teratas / parent null) yg periodenya cocok.
        $univRenstra = DB::table('renstras')->whereNull('parent_renstra_id')->orderByDesc('tahun_awal')->value('id');
        if ($univRenstra) {
            DB::table('standar_mutu_periodes')->whereNull('renstra_id')->update([
                'renstra_id' => $univRenstra,
                'updated_at' => now(),
            ]);
        }
        // Kembalikan nama edisi existing (2025) ke label institusi.
        DB::table('standar_mutu_periodes')->where('tahun', 2025)
            ->update(['nama' => 'Standar Mutu 2025/2026']);

        // Pivot M:N periode↔renstra fakultas (revisi lalu) tak dipakai lagi.
        Schema::dropIfExists('standar_mutu_periode_renstra');
    }

    public function down(): void
    {
        Schema::table('standar_mutu_periodes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('renstra_id');
        });
    }
};
