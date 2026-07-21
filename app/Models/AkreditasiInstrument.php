<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AkreditasiInstrument extends Model
{
    protected $fillable = ['nama', 'kode', 'level', 'lembaga', 'skor_maksimal', 'grade_thresholds', 'metode_penilaian', 'gate_no_zero', 'deskripsi', 'is_active'];

    protected function casts(): array
    {
        return [
            'grade_thresholds' => 'array',
            'skor_maksimal' => 'decimal:2',
            'is_active' => 'boolean',
            'gate_no_zero' => 'boolean',
        ];
    }

    /** Instrumen kualitatif gaya LAMEMBA (cacah poin melampaui + gerbang syarat perlu). */
    public function isLamBiner(): bool
    {
        return ($this->metode_penilaian ?? 'weighted') === 'lam_biner';
    }

    public function criterias()
    {
        return $this->hasMany(InstrumentCriteria::class)->orderBy('urutan');
    }

    public function programStudis()
    {
        return $this->hasMany(ProgramStudi::class);
    }

    public function accreditationScores()
    {
        return $this->hasMany(AccreditationScore::class);
    }

    public function getPrediksiPeringkat(float $totalSkor): string
    {
        $t = $this->grade_thresholds;
        if (isset($t['unggul_5thn']) && $totalSkor >= $t['unggul_5thn']) return 'Unggul (5 Tahun)';
        if (isset($t['unggul_3thn']) && $totalSkor >= $t['unggul_3thn']) return 'Unggul (3 Tahun)';
        if (isset($t['unggul']) && $totalSkor >= $t['unggul']) return 'Terakreditasi Unggul';
        if (isset($t['baik_sekali']) && $totalSkor >= $t['baik_sekali']) return 'Baik Sekali';
        if (isset($t['baik']) && $totalSkor >= $t['baik']) return 'Baik';
        if (isset($t['terakreditasi']) && $totalSkor >= $t['terakreditasi']) return 'Terakreditasi';
        return 'Tidak Terakreditasi';
    }
}
