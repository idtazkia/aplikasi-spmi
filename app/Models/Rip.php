<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Rip extends Model
{
    use LogsActivity;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'rips';

    protected $fillable = [
        'nama',
        'tahun_awal',
        'tahun_akhir',
        'deskripsi',
        'target_strategis',
        'is_aktif',
        'unit_kerja_id',
        'visi_misi_periode_id',
        'created_by',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn ($e) => "RIP {$e}");
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function visiMisiPeriode()
    {
        return $this->belongsTo(VisiMisiPeriode::class, 'visi_misi_periode_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function renstras()
    {
        return $this->hasMany(Renstra::class);
    }

    public function fases(): HasMany
    {
        return $this->hasMany(RipFase::class)->orderBy('nomor_fase');
    }

    public function faseAktif(): ?RipFase
    {
        return $this->fases()->get()->first(fn ($f) => $f->isAktif());
    }
}
