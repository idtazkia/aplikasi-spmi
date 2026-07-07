<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Tabel history generik untuk semua entitas perencanaan
        // Menyimpan snapshot lengkap setiap kali ada perubahan
        Schema::create('perencanaan_histories', function (Blueprint $table) {
            $table->id();
            $table->string('historiable_type'); // App\Models\Rip, App\Models\Renstra, dst
            $table->unsignedBigInteger('historiable_id');
            $table->string('aksi')->default('update'); // create, update, delete
            $table->json('data_snapshot'); // snapshot lengkap data sebelum perubahan
            $table->json('perubahan')->nullable(); // field-field yang berubah: {field: {lama:X, baru:Y}}
            $table->text('catatan')->nullable(); // alasan/catatan perubahan
            $table->foreignId('diubah_oleh')->constrained('users');
            $table->timestamp('waktu_perubahan')->useCurrent();
            $table->timestamps();

            $table->index(['historiable_type', 'historiable_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('perencanaan_histories');
    }
};
