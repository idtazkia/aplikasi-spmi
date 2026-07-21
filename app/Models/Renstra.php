<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Renstra extends Model
{
    use LogsActivity;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $fillable = [
        'rip_id',
        'parent_renstra_id',
        'unit_kerja_id',
        'nama',
        'tahun_awal',
        'tahun_akhir',
        'deskripsi',
        'status',
        'created_by',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn ($e) => "Renstra {$e}");
    }

    public function rip()
    {
        return $this->belongsTo(Rip::class);
    }

    /** Renstra induk (Renstra Universitas) — untuk Renstra Fakultas. */
    public function parentRenstra()
    {
        return $this->belongsTo(Renstra::class, 'parent_renstra_id');
    }

    /** Renstra turunan (Renstra Fakultas) di bawah Renstra ini. */
    public function childRenstras()
    {
        return $this->hasMany(Renstra::class, 'parent_renstra_id');
    }

    /** Renstra Fakultas (menginduk ke Renstra Universitas), bukan Renstra induk yang merujuk RIP. */
    public function isFakultas(): bool
    {
        return ! is_null($this->parent_renstra_id);
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function sasaranStrategis()
    {
        return $this->hasMany(SasaranStrategis::class)->orderBy('urutan');
    }

    public function renops()
    {
        return $this->hasMany(Renop::class);
    }
}
