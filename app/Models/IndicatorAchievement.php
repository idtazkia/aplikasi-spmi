<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IndicatorAchievement extends Model
{
    protected $fillable = [
        'instrument_indicator_id', 'program_studi_id', 'unit_kerja_id',
        'tahun_akademik_id', 'nilai', 'skor', 'metode', 'sumber_detail',
        'dihitung_at', 'keterangan', 'created_by',
    ];

    protected function casts(): array
    {
        return ['nilai' => 'decimal:4', 'skor' => 'decimal:2'];
    }

    public function indicator() { return $this->belongsTo(InstrumentIndicator::class, 'instrument_indicator_id'); }
    public function programStudi() { return $this->belongsTo(ProgramStudi::class); }
    public function unitKerja() { return $this->belongsTo(UnitKerja::class); }
    public function tahunAkademik() { return $this->belongsTo(TahunAkademik::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
