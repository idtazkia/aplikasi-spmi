<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class VisiMisiDokumen extends Model
{
    use LogsActivity;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $fillable = [
        'unit_kerja_id',
        'visi_misi_periode_id',
        'visi',
        'misi',
        'tujuan',
        'nilai',
        'created_by',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()
            ->setDescriptionForEvent(fn ($e) => "VisiMisi Dokumen {$e}");
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function periode()
    {
        return $this->belongsTo(VisiMisiPeriode::class, 'visi_misi_periode_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
