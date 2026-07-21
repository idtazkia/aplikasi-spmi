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

    /**
     * Daftar arah strategis lintas fase, tiap item disertai key stabil & info fase.
     * Bila $tahunAwal/$tahunAkhir diberikan → hanya arah dari fase yang periodenya beririsan.
     * Return: Collection of ['key','arah','target','justifikasi','fase_id','fase_nama','fase_nomor','tahun_awal','tahun_akhir'].
     */
    public function arahStrategisList(?int $tahunAwal = null, ?int $tahunAkhir = null): \Illuminate\Support\Collection
    {
        $out = collect();
        $fases = $this->relationLoaded('fases') ? $this->fases : $this->fases()->get();
        foreach ($fases as $f) {
            if ($tahunAwal !== null && $tahunAkhir !== null) {
                // irisan periode fase dengan [tahunAwal, tahunAkhir]
                if ((int) $f->tahun_awal > $tahunAkhir || (int) $f->tahun_akhir < $tahunAwal) {
                    continue;
                }
            }
            foreach (($f->arah_strategis ?? []) as $i => $a) {
                if (! is_array($a)) $a = ['arah' => (string) $a];
                $key = $a['key'] ?? null;
                if (! $key) continue; // tanpa key tidak bisa ditaut (harus di-backfill dulu)
                $out->push([
                    'key'         => $key,
                    'arah'        => $a['arah'] ?? '',
                    'target'      => array_values(array_filter((array) ($a['target'] ?? []))),
                    'justifikasi' => array_values((array) ($a['justifikasi'] ?? [])),
                    'fase_id'     => $f->id,
                    'fase_nama'   => $f->nama,
                    'fase_nomor'  => $f->nomor_fase,
                    'tahun_awal'  => $f->tahun_awal,
                    'tahun_akhir' => $f->tahun_akhir,
                ]);
            }
        }
        return $out;
    }

    /** Peta key => data arah (lintas seluruh fase RIP) untuk resolusi cepat tautan. */
    public function arahStrategisByKey(): \Illuminate\Support\Collection
    {
        return $this->arahStrategisList()->keyBy('key');
    }
}
