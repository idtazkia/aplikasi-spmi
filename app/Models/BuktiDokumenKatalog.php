<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuktiDokumenKatalog extends Model
{
    protected $fillable = [
        'kode', 'kelompok', 'nama', 'contoh_nama_file', 'bentuk', 'status_iso75',
        'pic_kode', 'pengesah', 'lokasi_simpan', 'frekuensi', 'rujukan_iso21001',
    ];

    public function standarBuktiDokumens()
    {
        return $this->hasMany(StandarBuktiDokumen::class);
    }
}
