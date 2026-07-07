<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TahunAkademik extends Model
{
    protected $fillable = ['nama', 'tahun_mulai', 'tahun_selesai', 'semester', 'is_aktif'];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
        ];
    }

    public function renops()
    {
        return $this->hasMany(Renop::class);
    }

    public function ikuRealizations()
    {
        return $this->hasMany(IkuRealization::class);
    }

    public static function aktif(): ?self
    {
        return static::where('is_aktif', true)->first();
    }
}
