<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccreditationScore extends Model
{
    protected $fillable = [
        'akreditasi_instrument_id', 'program_studi_id', 'unit_kerja_id',
        'tahun_akademik_id', 'total_skor', 'skor_maks', 'persentase',
        'prediksi_peringkat', 'skor_per_kriteria', 'gap_analysis', 'dihitung_pada',
    ];

    protected function casts(): array
    {
        return [
            'total_skor' => 'decimal:2',
            'skor_maks' => 'decimal:2',
            'persentase' => 'decimal:2',
            'skor_per_kriteria' => 'array',
            'gap_analysis' => 'array',
            'dihitung_pada' => 'datetime',
        ];
    }

    public function instrument() { return $this->belongsTo(AkreditasiInstrument::class, 'akreditasi_instrument_id'); }
    public function programStudi() { return $this->belongsTo(ProgramStudi::class); }
    public function unitKerja() { return $this->belongsTo(UnitKerja::class); }
    public function tahunAkademik() { return $this->belongsTo(TahunAkademik::class); }

    public function getBadgeColorAttribute(): string
    {
        return match(true) {
            str_contains($this->prediksi_peringkat ?? '', 'Unggul') => 'green',
            str_contains($this->prediksi_peringkat ?? '', 'Baik Sekali') => 'blue',
            str_contains($this->prediksi_peringkat ?? '', 'Baik') => 'yellow',
            str_contains($this->prediksi_peringkat ?? '', 'Terakreditasi') => 'gray',
            default => 'red',
        };
    }
}
