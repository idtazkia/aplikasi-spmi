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
        'urutan',
        'created_by',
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

    public function picUnit()
    {
        return $this->belongsTo(UnitKerja::class, 'pic_unit_id');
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
