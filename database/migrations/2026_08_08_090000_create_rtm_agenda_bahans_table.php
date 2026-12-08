<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rtm_agenda_bahans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rtm_id')->constrained('rtms')->cascadeOnDelete();
            $table->string('agenda_item_id'); // cocok dgn key 'id' pada item array Rtm::agenda
            $table->foreignId('user_id')->constrained('users'); // pengunggah (peserta)
            $table->string('nama_file');
            $table->string('file_path');
            $table->unsignedBigInteger('file_size');
            $table->string('mime_type', 100);
            $table->timestamps();

            $table->index(['rtm_id', 'agenda_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rtm_agenda_bahans');
    }
};
