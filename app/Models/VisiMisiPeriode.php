<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class VisiMisiPeriode extends Model
{
    use LogsActivity;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'visi_misi_periodes';

    protected $fillable = [
        'unit_kerja_id',
        'nama',
        'tahun_awal',
        'tahun_akhir',
        'deskripsi',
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
            ->setDescriptionForEvent(fn ($e) => "Periode VisiMisi {$e}");
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function dokumens()
    {
        return $this->hasMany(VisiMisiDokumen::class, 'visi_misi_periode_id');
    }

    public function rips()
    {
        return $this->hasMany(Rip::class, 'visi_misi_periode_id');
    }

    public function getPeriodeLabel(): string
    {
        return "{$this->tahun_awal}–{$this->tahun_akhir}";
    }
}
