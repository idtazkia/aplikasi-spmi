<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Template Lingkup Audit Mutu Internal (Tabel 1 Panduan AMI Tazkia 2025).
 * Dipakai untuk memuat butir daftar tilik (checklist) saat audit kecukupan.
 */
class AmiLingkupReferensi extends Model
{
    protected $table = 'ami_lingkup_referensis';

    protected $fillable = ['no_dokumen', 'dokumen', 'no_lingkup', 'lingkup', 'is_active'];
}
