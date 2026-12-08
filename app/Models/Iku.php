<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Iku extends Model
{
    use LogsActivity;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'ikus';

    protected $fillable = [
        'sasaran_strategis_id',
        'klasifikasi',
        'nama',
        'formula',
        'satuan',
        'target',
        'target_tahunan',
        'baseline',
        'frekuensi',
        'urutan',
        'created_by',
    ];

    /** IKU = Indikator Kinerja Utama (tertaut langsung ke butir IAPT), IKT = Indikator Kinerja Tambahan. */
    public function klasifikasiLabel(): string
    {
        return $this->klasifikasi === 'ikt' ? 'IKT' : 'IKU';
    }

    protected function casts(): array
    {
        return [
            'target'         => 'decimal:2',
            'baseline'       => 'decimal:2',
            'target_tahunan' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty();
    }

    public function sasaranStrategis()
    {
        return $this->belongsTo(SasaranStrategis::class);
    }

    /** PIC unit indikator ini (boleh lebih dari satu, mis. "BAAK & Prodi"). */
    public function picUnits()
    {
        return $this->belongsToMany(UnitKerja::class, 'iku_pic_units')->withTimestamps();
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function realizations()
    {
        return $this->hasMany(IkuRealization::class)->latest();
    }

    public function getRealisasiTerakhir(): ?IkuRealization
    {
        return $this->realizations()->first();
    }

    public function getPersentasePencapaian(): ?float
    {
        $realisasi = $this->getRealisasiTerakhir();

        if (!$realisasi || !$this->target) {
            return null;
        }

        return round(($realisasi->nilai_aktual / $this->target) * 100, 2);
    }
}
