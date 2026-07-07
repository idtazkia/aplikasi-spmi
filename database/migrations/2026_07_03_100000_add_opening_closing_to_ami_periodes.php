<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Berita acara Pembukaan & Penutupan periode AMI (satu siklus). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ami_periodes', function (Blueprint $table) {
            // Pembukaan (opening)
            $table->date('opening_tanggal')->nullable()->after('ruang_lingkup');
            $table->text('opening_agenda')->nullable()->after('opening_tanggal');
            $table->longText('opening_notulen')->nullable()->after('opening_agenda');
            $table->json('opening_peserta')->nullable()->after('opening_notulen');
            $table->timestamp('opening_at')->nullable()->after('opening_peserta');
            // Penutupan (closing)
            $table->date('closing_tanggal')->nullable()->after('opening_at');
            $table->text('closing_kesimpulan')->nullable()->after('closing_tanggal');
            $table->longText('closing_notulen')->nullable()->after('closing_kesimpulan');
            $table->json('closing_peserta')->nullable()->after('closing_notulen');
            $table->timestamp('closing_at')->nullable()->after('closing_peserta');
        });
    }

    public function down(): void
    {
        Schema::table('ami_periodes', function (Blueprint $table) {
            $table->dropColumn([
                'opening_tanggal', 'opening_agenda', 'opening_notulen', 'opening_peserta', 'opening_at',
                'closing_tanggal', 'closing_kesimpulan', 'closing_notulen', 'closing_peserta', 'closing_at',
            ]);
        });
    }
};
