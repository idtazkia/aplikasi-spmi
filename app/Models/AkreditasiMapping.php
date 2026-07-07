<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tautan fleksibel sumber mutu (Standar/Sasaran Mutu) → indikator akreditasi.
 */
class AkreditasiMapping extends Model
{
    protected $fillable = [
        'mappable_type', 'mappable_id', 'instrument_indicator_id',
        'bobot_kontribusi', 'catatan', 'created_by',
    ];

    protected function casts(): array
    {
        return ['bobot_kontribusi' => 'decimal:2'];
    }

    public function mappable()
    {
        return $this->morphTo();
    }

    public function indicator()
    {
        return $this->belongsTo(InstrumentIndicator::class, 'instrument_indicator_id');
    }
}
