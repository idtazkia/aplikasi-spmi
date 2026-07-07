<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LkpsMetric extends Model
{
    protected $fillable = [
        'kode', 'nama', 'satuan', 'kategori', 'sumber',
        'referensi_pddikti', 'deskripsi', 'urutan', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function values()
    {
        return $this->hasMany(LkpsMetricValue::class);
    }

    public function kategoriLabel(): string
    {
        return match ($this->kategori) {
            'dosen'      => 'Dosen',
            'mahasiswa'  => 'Mahasiswa',
            'penelitian' => 'Penelitian',
            'pkm'        => 'Pengabdian',
            'keuangan'   => 'Keuangan',
            'lulusan'    => 'Lulusan',
            'kerjasama'  => 'Kerjasama',
            default      => ucfirst($this->kategori),
        };
    }
}
