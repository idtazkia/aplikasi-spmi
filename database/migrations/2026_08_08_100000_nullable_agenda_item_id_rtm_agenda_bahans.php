<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bahan rapat kini diunggah per-PESERTA (tab Peserta), bukan per-item agenda —
        // agenda_item_id jadi opsional (dibiarkan null utk unggahan baru).
        Schema::table('rtm_agenda_bahans', function (Blueprint $table) {
            $table->string('agenda_item_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('rtm_agenda_bahans', function (Blueprint $table) {
            $table->string('agenda_item_id')->nullable(false)->change();
        });
    }
};
