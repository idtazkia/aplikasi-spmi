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
        'related_standar_mutu_ids',
        'standar_indikator_id',
        'related_standar_indikator_ids',
        'sasaran_strategis_id',
        'iku_id',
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
            'target_nilai'                   => 'decimal:2',
            'tanggal_target'                 => 'date',
            'program_kerja'                  => 'array',
            'related_standar_indikator_ids'  => 'array',
            'related_standar_mutu_ids'       => 'array',
        ];
    }

    /** Indikator Standar Mutu sumber butir ini (peninggalan generate lama; tak dipakai lagi). */
    public function standarIndikator()
    {
        return $this->belongsTo(StandarIndikator::class, 'standar_indikator_id');
    }

    /** Indikator Standar Mutu yang dijodohkan MANUAL sbg referensi/konteks (bukan derivasi status). */
    public function relatedIndikators()
    {
        return StandarIndikator::whereIn('id', $this->related_standar_indikator_ids ?? [])->get();
    }

    /** Standar Mutu (level standar, bukan indikator) yang dijodohkan MANUAL sbg referensi/konteks. */
    public function relatedStandarMutus()
    {
        return StandarMutu::whereIn('id', $this->related_standar_mutu_ids ?? [])->get();
    }

    /** Sasaran Strategis Renstra induk butir ini (dipakai utk pengelompokan tampilan, bukan sumber generate lagi). */
    public function sasaranStrategis()
    {
        return $this->belongsTo(SasaranStrategis::class, 'sasaran_strategis_id');
    }

    /** IKU Renstra sumber butir ini — satu butir = satu IKU (target & satuan diwarisi dari sini). */
    public function iku()
    {
        return $this->belongsTo(Iku::class, 'iku_id');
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
