<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IndicatorAchievement extends Model
{
    protected $fillable = [
        'instrument_indicator_id', 'program_studi_id', 'unit_kerja_id',
        'tahun_akademik_id', 'nilai', 'skor', 'status_capaian', 'metode', 'sumber_detail',
        'dihitung_at', 'keterangan', 'created_by',
    ];

    /** 4 kategori deskriptif (selaras istilah status Monev) utk indikator kualitatif. */
    public const STATUS = [
        'tidak_memenuhi' => 'Tidak Memenuhi',
        'memenuhi'       => 'Memenuhi',
        'melampaui'      => 'Melampaui',
        'menyimpang'     => 'Menyimpang',
    ];

    protected function casts(): array
    {
        return ['nilai' => 'decimal:4', 'skor' => 'decimal:2'];
    }

    /**
     * Skor numerik resmi dari status deskriptif, sesuai skor_maks indikator
     * (1 = biner LAMEMBA, 2 = ternary LAMSPAK). "menyimpang" numerik setara
     * "tidak_memenuhi" (0) — beda label/catatan saja, tak ada level resmi ke-4.
     */
    public static function skorDariStatus(string $status, int $maks): int
    {
        return match ($status) {
            'melampaui'  => $maks,
            'memenuhi'   => 1,
            default      => 0, // tidak_memenuhi, menyimpang
        };
    }

    /** Turunkan status dari skor lama (data sebelum kolom ini ada) — tampilan saja. */
    public static function statusDariSkor(?float $skor, int $maks): ?string
    {
        if ($skor === null) return null;
        if ($skor >= $maks) return 'melampaui';
        if ($skor > 0) return 'memenuhi';
        return 'tidak_memenuhi';
    }

    public function indicator() { return $this->belongsTo(InstrumentIndicator::class, 'instrument_indicator_id'); }
    public function programStudi() { return $this->belongsTo(ProgramStudi::class); }
    public function unitKerja() { return $this->belongsTo(UnitKerja::class); }
    public function tahunAkademik() { return $this->belongsTo(TahunAkademik::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
