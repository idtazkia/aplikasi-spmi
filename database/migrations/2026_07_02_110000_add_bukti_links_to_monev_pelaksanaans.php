<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bukti berupa tautan website (selain unggah dokumen & pilih dari pustaka). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monev_pelaksanaans', function (Blueprint $table) {
            $table->json('bukti_links')->nullable()->after('bukti_document_id');
        });
    }

    public function down(): void
    {
        Schema::table('monev_pelaksanaans', function (Blueprint $table) {
            $table->dropColumn('bukti_links');
        });
    }
};
