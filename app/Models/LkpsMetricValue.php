<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LkpsMetricValue extends Model
{
    protected $fillable = [
        'lkps_metric_id', 'program_studi_id', 'unit_kerja_id',
        'tahun_akademik_id', 'nilai', 'sumber_input', 'diimpor_at', 'created_by',
    ];

    protected function casts(): array
    {
        return ['nilai' => 'decimal:4', 'diimpor_at' => 'datetime'];
    }

    public function metric()
    {
        return $this->belongsTo(LkpsMetric::class, 'lkps_metric_id');
    }

    public function programStudi()
    {
        return $this->belongsTo(ProgramStudi::class);
    }

    public function tahunAkademik()
    {
        return $this->belongsTo(TahunAkademik::class);
    }
}
