<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Butir Renop (Renstra-derived) digenerate per IKU, bukan per Sasaran Strategis — satu Sasaran
 * Strategis bisa punya >1 IKU dengan target/satuan berbeda, sehingga field target_nilai/satuan
 * di butir (satu nilai) ambigu kalau butir mewakili seluruh Sasaran. IKU sudah py satu
 * target+satuan yang jelas → pas dgn granularitas butir. sasaran_strategis_id TETAP disimpan
 * (denormalized) utk pengelompokan tampilan per Renstra/Sasaran.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sasaran_mutus', function (Blueprint $table) {
            $table->foreignId('iku_id')->nullable()->after('sasaran_strategis_id')
                ->constrained('ikus')->nullOnDelete();
        });

        // Backfill data lama: tiap butir Renstra-derived existing, sasaran-nya py TEPAT 1 IKU
        // (sudah diverifikasi manual sebelum migrasi ini: seluruh 24 butir FEBS memang 1:1).
        $butirs = DB::table('sasaran_mutus')->whereNotNull('sasaran_strategis_id')->whereNull('iku_id')->get();
        foreach ($butirs as $b) {
            $ikuIds = DB::table('ikus')->where('sasaran_strategis_id', $b->sasaran_strategis_id)->pluck('id');
            if ($ikuIds->count() === 1) {
                DB::table('sasaran_mutus')->where('id', $b->id)->update([
                    'iku_id' => $ikuIds->first(),
                    'judul'  => DB::table('ikus')->where('id', $ikuIds->first())->value('nama'),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('sasaran_mutus', function (Blueprint $table) {
            $table->dropConstrainedForeignId('iku_id');
        });
    }
};
