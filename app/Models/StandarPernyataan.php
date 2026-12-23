<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StandarPernyataan extends Model
{
    protected $fillable = [
        'standar_mutu_id', 'tahun', 'urutan', 'klasifikasi',
        'audience', 'behavior', 'competence', 'degree',
        'pernyataan_lengkap', 'landasan', 'klausul_iso21001',
    ];

    protected $casts = [
        'landasan'         => 'array',
        'klausul_iso21001' => 'array',
    ];

    /** Jenis landasan/referensi yang bisa dipilih. */
    public const LANDASAN_JENIS = [
        'UU', 'PP', 'Permendiktisaintek', 'Statuta', 'BAN-PT', 'LAM',
        'RIP', 'Renstra Tazkia', 'Renstra Fakultas', 'Pedoman/Panduan', 'Lainnya',
    ];

    public function standarMutu()
    {
        return $this->belongsTo(StandarMutu::class);
    }

    /** Indikator (alat ukur) dari pernyataan ini. */
    public function indikators()
    {
        return $this->hasMany(StandarIndikator::class, 'standar_pernyataan_id')->orderBy('urutan');
    }

    /**
     * PIC EFEKTIF Pelaksanaan pernyataan = gabungan PIC efektif seluruh indikator turunannya
     * (PIC khusus indikator bila ada, selain itu warisan PIC Pelaksanaan standar). Read-only.
     * @return \Illuminate\Support\Collection<\App\Models\UnitKerja>
     */
    public function picEfektif()
    {
        $inds = $this->relationLoaded('indikators') ? $this->indikators : $this->indikators()->with('picUnits', 'standarMutu.picPelaksanaan')->get();
        return $inds->flatMap(fn ($i) => $i->picEfektif())->unique('id')->values();
    }

    /** IKU = Indikator Kinerja Utama, IKT = Indikator Kinerja Tambahan. */
    public function klasifikasiLabel(): string
    {
        return $this->klasifikasi === 'ikt' ? 'IKT' : 'IKU';
    }

    protected static function booted(): void
    {
        static::saving(function (StandarPernyataan $p) {
            // Auto-generate kalimat lengkap dari ABCD
            $parts = array_filter([
                trim($p->audience ?? ''),
                trim($p->behavior ?? ''),
                trim($p->competence ?? ''),
                trim($p->degree ?? ''),
            ]);
            $p->pernyataan_lengkap = trim(implode(' ', $parts));
            if (! str_ends_with($p->pernyataan_lengkap, '.')) {
                $p->pernyataan_lengkap .= '.';
            }
        });
    }
}
