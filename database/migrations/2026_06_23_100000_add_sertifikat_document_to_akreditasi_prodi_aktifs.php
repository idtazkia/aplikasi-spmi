<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('akreditasi_prodi_aktifs', function (Blueprint $table) {
            $table->foreignId('sertifikat_document_id')->nullable()->after('sk_document_id')
                ->constrained('documents')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('akreditasi_prodi_aktifs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sertifikat_document_id');
        });
    }
};
