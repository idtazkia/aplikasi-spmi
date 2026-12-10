<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstrumentIndicator extends Model
{
    protected $fillable = ['instrument_criteria_id', 'kode', 'nama', 'bobot', 'skor_maks', 'tipe_data', 'metode_skor', 'rentang_tahun', 'offset_tahun', 'satuan', 'formula', 'related_iku_ids', 'lkps_ambang', 'rubrik', 'rubrik_deskriptor', 'kategori', 'dimensi', 'syarat_perlu', 'is_arsip', 'urutan'];

    protected function casts(): array
    {
        return [
            'bobot' => 'decimal:2',
            'skor_maks' => 'decimal:2',
            'rubrik' => 'array',
            'rubrik_deskriptor' => 'array',
            'lkps_ambang' => 'array',
            'related_iku_ids' => 'array',
            'syarat_perlu' => 'boolean',
            'is_arsip' => 'boolean',
        ];
    }

    /** Indikator biner gaya LAMEMBA: dinilai "melampaui SN-Dikti" (1) / tidak (0). */
    public function isKualitatif(): bool
    {
        return $this->metode_skor === 'kualitatif';
    }

    public function isOtomatis(): bool
    {
        return str_starts_with($this->metode_skor ?? 'rubrik', 'auto_');
    }

    public function metodeLabel(): string
    {
        return match ($this->metode_skor) {
            'auto_standar' => 'Otomatis · Standar Mutu (Monev)',
            'auto_sasaran' => 'Otomatis · Sasaran Mutu',
            'auto_iku'     => 'Otomatis · IKU Renstra',
            'auto_tracer'  => 'Otomatis · Tracer Study',
            'auto_lkps'    => 'Otomatis · LKPS',
            'kualitatif'   => 'Biner · Melampaui SN-Dikti',
            default        => 'Rubrik Penilaian',
        };
    }

    public function criteria()
    {
        return $this->belongsTo(InstrumentCriteria::class, 'instrument_criteria_id');
    }

    public function achievements()
    {
        return $this->hasMany(IndicatorAchievement::class);
    }

    public function sasaranMutus()
    {
        return $this->hasMany(SasaranMutu::class);
    }

    public function mappings()
    {
        return $this->hasMany(AkreditasiMapping::class);
    }

    /**
     * Sumber mutu (Standar/Sasaran) yang tertaut ke indikator ini.
     */
    public function mappedSources()
    {
        return $this->mappings()->with('mappable')->get()->pluck('mappable')->filter();
    }

    /** IKU Renstra terkait (hint bukti — lihat migrasi related_iku_ids), bukan sumber skor. */
    public function relatedIkus()
    {
        return empty($this->related_iku_ids) ? collect() : Iku::whereIn('id', $this->related_iku_ids)->get();
    }
}
