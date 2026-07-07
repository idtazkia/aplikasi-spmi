<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisiMisiTujuanHistory extends Model
{
    protected $fillable = [
        'visi_misi_tujuan_id',
        'konten_lama',
        'diubah_oleh',
        'alasan_perubahan',
        'waktu_perubahan',
    ];

    protected function casts(): array
    {
        return [
            'waktu_perubahan' => 'datetime',
        ];
    }

    public function visiMisiTujuan()
    {
        return $this->belongsTo(VisiMisiTujuan::class);
    }

    public function pengubah()
    {
        return $this->belongsTo(\App\Models\User::class, 'diubah_oleh');
    }
}
