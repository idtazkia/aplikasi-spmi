<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstrumentCriteria extends Model
{
    protected $fillable = ['akreditasi_instrument_id', 'kode', 'nama', 'bobot', 'kategori', 'urutan', 'deskripsi'];

    protected function casts(): array
    {
        return [
            'bobot' => 'decimal:2',
        ];
    }

    public function instrument()
    {
        return $this->belongsTo(AkreditasiInstrument::class, 'akreditasi_instrument_id');
    }

    public function indicators()
    {
        return $this->hasMany(InstrumentIndicator::class)->orderBy('urutan');
    }
}
