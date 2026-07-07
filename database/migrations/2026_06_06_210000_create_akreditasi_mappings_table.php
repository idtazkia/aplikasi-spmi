<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pivot polymorphic: menautkan Standar Mutu ATAU Sasaran Mutu ke
     * indikator akreditasi lembaga manapun (BAN-PT, LAMEMBA, LAMDIK, dst).
     * Satu sumber bisa memetakan banyak indikator, dan satu indikator bisa
     * disokong banyak sumber (many-to-many fleksibel).
     */
    public function up(): void
    {
        Schema::create('akreditasi_mappings', function (Blueprint $table) {
            $table->id();
            // Sumber mutu: StandarMutu atau SasaranMutu (polymorphic)
            $table->morphs('mappable'); // mappable_type, mappable_id
            // Target: indikator akreditasi lembaga
            $table->foreignId('instrument_indicator_id')
                ->constrained('instrument_indicators')
                ->cascadeOnDelete();
            // Bobot kontribusi sumber ini terhadap skor indikator (default 100%)
            $table->decimal('bobot_kontribusi', 5, 2)->default(100.00);
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['mappable_type', 'mappable_id', 'instrument_indicator_id'], 'akr_map_unik');
            $table->index('instrument_indicator_id', 'akr_map_indikator_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akreditasi_mappings');
    }
};
