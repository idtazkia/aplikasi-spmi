<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bahan rapat RTM sekarang pakai model Document (sama seperti Pusat Arsip) agar dapat
        // visibilitas hierarki unit + tampil di daftar dokumen umum. Tabel lightweight ini
        // tak pernah terisi data nyata (dicek: 0 baris) — aman dihapus total.
        Schema::dropIfExists('rtm_agenda_bahans');
    }

    public function down(): void
    {
        Schema::create('rtm_agenda_bahans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rtm_id')->constrained('rtms')->cascadeOnDelete();
            $table->string('agenda_item_id')->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->string('nama_file');
            $table->string('file_path');
            $table->unsignedBigInteger('file_size');
            $table->string('mime_type', 100);
            $table->timestamps();
            $table->index(['rtm_id', 'agenda_item_id']);
        });
    }
};
