<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class VisiMisiTujuan extends Model
{
    use LogsActivity;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $fillable = [
        'unit_kerja_id',
        'visi_misi_periode_id',
        'tipe',
        'konten',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn ($e) => "Visi/Misi/Tujuan {$e}");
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
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function histories()
    {
        return $this->hasMany(VisiMisiTujuanHistory::class)->latest();
    }

    protected static function booted(): void
    {
        static::updating(function (self $model) {
            if ($model->isDirty('konten')) {
                VisiMisiTujuanHistory::create([
                    'visi_misi_tujuan_id' => $model->id,
                    'konten_lama'         => $model->getOriginal('konten'),
                    'diubah_oleh'         => auth()->id() ?? $model->created_by,
                    'waktu_perubahan'     => now(),
                ]);
            }
        });
    }
}
