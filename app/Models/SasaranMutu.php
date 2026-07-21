<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class SasaranMutu extends Model
{
    use LogsActivity;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'sasaran_mutus';

    protected $fillable = [
        'renop_id',
        'standar_mutu_id',
        'standar_indikator_id',
        'sasaran_strategis_id',
        'instrument_indicator_id',
        'judul',
        'deskripsi',
        'target_nilai',
        'satuan',
        'kriteria_pengukuran',
        'program_kerja',
        'tanggal_target',
        'pic_user_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'target_nilai'   => 'decimal:2',
            'tanggal_target' => 'date',
            'program_kerja'  => 'array',
        ];
    }

    /** Indikator Standar Mutu sumber butir ini (target & strategi warisan). */
    public function standarIndikator()
    {
        return $this->belongsTo(StandarIndikator::class, 'standar_indikator_id');
    }

    /** Sasaran Strategis Renstra sumber butir ini (program kerja tahunan pendukung sasaran 5-tahunan). */
    public function sasaranStrategis()
    {
        return $this->belongsTo(SasaranStrategis::class, 'sasaran_strategis_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty();
    }

    public function renop()
    {
        return $this->belongsTo(Renop::class);
    }

    public function standarMutu()
    {
        return $this->belongsTo(StandarMutu::class);
    }

    public function indicator()
    {
        return $this->belongsTo(InstrumentIndicator::class, 'instrument_indicator_id');
    }

    public function pic()
    {
        return $this->belongsTo(\App\Models\User::class, 'pic_user_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function realizations()
    {
        return $this->hasMany(SasaranMutuRealization::class)->latest('tanggal_realisasi');
    }

    public function getRealisasiTerakhir(): ?SasaranMutuRealization
    {
        return $this->realizations()->first();
    }

    public function getPersentasePencapaian(): ?float
    {
        $r = $this->getRealisasiTerakhir();

        if (!$r || !$this->target_nilai) {
            return null;
        }

        return round(($r->nilai_aktual / $this->target_nilai) * 100, 2);
    }

    public function akreditasiMappings()
    {
        return $this->morphMany(AkreditasiMapping::class, 'mappable');
    }
}
