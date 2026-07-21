<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Laporan Dampak Tridarma (Permen 39/2025) per tahun akademik & unit:
 * dampak Pendidikan, Penelitian, PkM, dan keterkaitannya dengan siklus SPMI.
 */
class DampakTridarma extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'dampak_tridarmas';

    protected $fillable = [
        'tahun_akademik_id', 'unit_kerja_id',
        'dampak_pendidikan', 'dampak_penelitian', 'dampak_pkm',
        'keterkaitan_spmi', 'created_by',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['tahun_akademik_id', 'unit_kerja_id', 'dampak_pendidikan', 'dampak_penelitian', 'dampak_pkm', 'keterkaitan_spmi'])
            ->logOnlyDirty();
    }

    public function tahunAkademik() { return $this->belongsTo(TahunAkademik::class); }
    public function unitKerja() { return $this->belongsTo(UnitKerja::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    /** Ringkasan kelengkapan pengisian (berapa dari 4 bidang terisi). */
    public function kelengkapan(): int
    {
        return collect([$this->dampak_pendidikan, $this->dampak_penelitian, $this->dampak_pkm, $this->keterkaitan_spmi])
            ->filter(fn ($v) => filled($v))->count();
    }
}
