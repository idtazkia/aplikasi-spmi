<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Template Lingkup Audit Mutu Internal (Tabel 1 Panduan AMI Tazkia 2025): dokumen → butir lingkup. */
return new class extends Migration {
    public function up(): void {
        Schema::create('ami_lingkup_referensis', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('no_dokumen');     // 1..11
            $t->string('dokumen');                       // mis. "Perkuliahan"
            $t->unsignedSmallInteger('no_lingkup');      // 1..69
            $t->text('lingkup');                         // butir lingkup audit
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('ami_lingkup_referensis'); }
};
