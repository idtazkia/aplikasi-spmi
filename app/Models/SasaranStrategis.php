<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class SasaranStrategis extends Model
{
    use LogsActivity;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'sasaran_strategis';

    protected $fillable = [
        'renstra_id',
        'judul',
        'deskripsi',
        'pic_unit_id',
        'rip_arah_keys',
        'parent_sasaran_ids',
        'justifikasi',
        'urutan',
        'created_by',
    ];

    protected $casts = [
        'rip_arah_keys'      => 'array',
        'parent_sasaran_ids' => 'array',
        'justifikasi'        => 'array',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty();
    }

    public function renstra()
    {
        return $this->belongsTo(Renstra::class);
    }

    /** PIC lama (tunggal) — dipertahankan utk kompatibilitas; sumber kebenaran = picUnits(). */
    public function picUnit()
    {
        return $this->belongsTo(UnitKerja::class, 'pic_unit_id');
    }

    /** PIC unit (boleh lebih dari satu). */
    public function picUnits()
    {
        return $this->belongsToMany(UnitKerja::class, 'sasaran_strategis_pic_units')->withTimestamps();
    }

    /** Butir ini menaut ke Arah Strategis RIP (justifikasi warisan, read-only). */
    public function isTautRip(): bool
    {
        return ! empty($this->rip_arah_keys);
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function ikus()
    {
        return $this->hasMany(Iku::class)->orderBy('urutan');
    }

    public function roadmapInisiatifs()
    {
        return $this->hasMany(RoadmapInisiatif::class)->orderBy('tanggal_mulai');
    }
}
