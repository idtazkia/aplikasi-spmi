<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Renop extends Model
{
    use LogsActivity;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $fillable = [
        'renstra_id',
        'unit_kerja_id',
        'tahun_akademik_id',
        'nama',
        'deskripsi',
        'status',
        'created_by',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn ($e) => "Renop {$e}");
    }

    public function renstra()
    {
        return $this->belongsTo(Renstra::class);
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function tahunAkademik()
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function sasaranMutus()
    {
        return $this->hasMany(SasaranMutu::class);
    }

    public function standarMutus()
    {
        return $this->hasMany(StandarMutu::class, 'unit_kerja_id', 'unit_kerja_id');
    }
}
