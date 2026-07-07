<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * offset_tahun: jumlah tahun jendela data digeser MUNDUR dari TS.
 * Jendela = [TS-offset-(rentang-1) … TS-offset].
 *   offset 0 (umum)        → TS-2 … TS        (LAMEMBA, BAN-PT)
 *   offset 2 (tracer LAMDIK)→ TS-4 … TS-2     (lulusan butuh waktu terlacak/bekerja)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instrument_indicators', function (Blueprint $table) {
            $table->unsignedTinyInteger('offset_tahun')->default(0)->after('rentang_tahun');
        });
    }

    public function down(): void
    {
        Schema::table('instrument_indicators', fn (Blueprint $t) => $t->dropColumn('offset_tahun'));
    }
};
