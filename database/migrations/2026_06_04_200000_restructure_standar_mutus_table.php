<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('standar_mutus', function (Blueprint $table) {
            $table->enum('kategori', ['sn_dikti', 'tambahan_pt', 'unit_kerja'])
                  ->default('unit_kerja')
                  ->after('unit_kerja_id');
            $table->enum('kelompok', [
                'pendidikan', 'penelitian', 'pkm',
                'tata_pamong', 'sdm', 'keuangan_sarpras',
                'mahasiswa', 'kerjasama', 'lainnya'
            ])->default('lainnya')->after('kategori');
            $table->foreignId('parent_id')->nullable()->after('kelompok')
                  ->constrained('standar_mutus')->nullOnDelete();
            $table->unsignedSmallInteger('urutan')->default(0)->after('parent_id');
            $table->text('pernyataan_standar')->nullable()->after('deskripsi');
            $table->text('strategi_pencapaian')->nullable()->after('pernyataan_standar');
            $table->foreignId('pic_unit_id')->nullable()->after('strategi_pencapaian')
                  ->constrained('unit_kerjas')->nullOnDelete();
            $table->softDeletes();

            $table->index(['kategori', 'kelompok']);
        });

        // Backfill data lama: copy deskripsi -> pernyataan_standar
        DB::statement('UPDATE standar_mutus SET pernyataan_standar = deskripsi WHERE pernyataan_standar IS NULL AND deskripsi IS NOT NULL');
    }

    public function down(): void
    {
        Schema::table('standar_mutus', function (Blueprint $table) {
            $table->dropForeign(['pic_unit_id']);
            $table->dropForeign(['parent_id']);
            $table->dropIndex(['kategori', 'kelompok']);
            $table->dropColumn([
                'kategori', 'kelompok', 'parent_id', 'urutan',
                'pernyataan_standar', 'strategi_pencapaian', 'pic_unit_id', 'deleted_at',
            ]);
        });
    }
};
