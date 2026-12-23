<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StandarIndikator extends Model
{
    protected $fillable = [
        'standar_mutu_id', 'standar_pernyataan_id', 'tahun', 'kode', 'klasifikasi', 'nama', 'formula', 'satuan', 'tipe_satuan',
        'jenis_capaian', 'target_teks', 'strategi', 'referensi',
        'baseline', 'target', 'jenis_target', 'target_min', 'target_max',
        'frekuensi', 'urutan',
    ];

    /** IKU = Indikator Kinerja Utama, IKT = Indikator Kinerja Tambahan. */
    public function klasifikasiLabel(): string
    {
        return $this->klasifikasi === 'ikt' ? 'IKT' : 'IKU';
    }

    protected $casts = [
        'baseline'   => 'decimal:2',
        'target'     => 'decimal:2',
        'target_min' => 'decimal:2',
        'target_max' => 'decimal:2',
        'referensi'  => 'array',
    ];

    public function standarMutu()
    {
        return $this->belongsTo(StandarMutu::class);
    }

    /** Pernyataan ABCD induk (alat ukur dari pernyataan ini). */
    public function pernyataan()
    {
        return $this->belongsTo(StandarPernyataan::class, 'standar_pernyataan_id');
    }

    /** Contoh bukti dokumen pemenuhan KHUSUS indikator ini (lebih presisi dari tautan di level Standar). */
    public function buktiDokumens()
    {
        return $this->hasMany(StandarIndikatorBuktiDokumen::class);
    }

    /** Unit PIC Pelaksanaan KHUSUS indikator ini (override; boleh >1). */
    public function picUnits()
    {
        return $this->belongsToMany(UnitKerja::class, 'standar_indikator_pics', 'standar_indikator_id', 'unit_kerja_id')
            ->withTimestamps();
    }

    /** Apakah indikator ini punya PIC khusus (override), bukan warisan standar? */
    public function isPicKhusus(): bool
    {
        return $this->relationLoaded('picUnits') ? $this->picUnits->isNotEmpty() : $this->picUnits()->exists();
    }

    /**
     * PIC EFEKTIF Pelaksanaan: unit khusus indikator bila ada, kalau kosong MEWARISI
     * PIC Pelaksanaan standar induk. Mengembalikan Collection<UnitKerja>.
     */
    public function picEfektif()
    {
        $khusus = $this->relationLoaded('picUnits') ? $this->picUnits : $this->picUnits()->get();
        if ($khusus->isNotEmpty()) return $khusus;
        $standar = $this->relationLoaded('standarMutu') ? $this->standarMutu : $this->standarMutu()->first();
        return $standar ? $standar->picPelaksanaan()->get() : collect();
    }

    /** Sinkronkan PIC khusus indikator dari array unit id (kosong = hapus override → warisi standar). */
    public function syncPic(array $unitIds): void
    {
        $this->picUnits()->sync(array_values(array_unique(array_filter(array_map('intval', $unitIds)))));
    }

    /**
     * Indikator yang PIC EFEKTIF Pelaksanaan-nya = unit tertentu:
     * (a) indikator punya PIC khusus = unit, ATAU
     * (b) indikator tanpa PIC khusus & standar induknya ber-PIC Pelaksanaan = unit (warisan).
     */
    public function scopeForPicUnit($query, int $unitId)
    {
        return $query->where(function ($q) use ($unitId) {
            $q->whereHas('picUnits', fn ($p) => $p->where('unit_kerjas.id', $unitId))
              ->orWhere(fn ($q2) => $q2
                  ->whereDoesntHave('picUnits')
                  ->whereHas('standarMutu.picPelaksanaan', fn ($s) => $s->where('unit_kerjas.id', $unitId)));
        });
    }

    /** Indikator berbasis ketersediaan/kelengkapan dokumen (target kualitatif). */
    public function isDokumen(): bool
    {
        return $this->jenis_capaian === 'dokumen';
    }

    public function tipeSatuanLabel(): string
    {
        return match($this->tipe_satuan) {
            'dokumen'    => 'Dokumen (ada/tidak)',
            'persentase' => 'Persentase',
            'angka'      => 'Angka',
            'huruf'      => 'Huruf',
            default      => '-',
        };
    }

    public function targetLabel(): string
    {
        if ($this->isDokumen()) {
            return $this->target_teks ?: 'Tersedia dokumen';
        }
        // Huruf: tampilkan arah + huruf (mis. "≥ B").
        if ($this->tipe_satuan === 'huruf') {
            return $this->target_teks ? (($this->jenis_target === 'max' ? '≤ ' : '≥ ') . $this->target_teks) : '-';
        }
        if ($this->target === null) {
            return $this->satuan ? 'Target ' . $this->satuan . ' (ditetapkan unit)' : 'Target ditetapkan unit';
        }
        $satuan = $this->satuan ? ' ' . $this->satuan : '';
        return match($this->jenis_target) {
            'min'   => '≥ ' . rtrim(rtrim($this->target, '0'), '.') . $satuan,
            'max'   => '≤ ' . rtrim(rtrim($this->target, '0'), '.') . $satuan,
            'range' => rtrim(rtrim($this->target_min ?? '0', '0'), '.') . ' – ' . rtrim(rtrim($this->target_max ?? '0', '0'), '.') . $satuan,
            default => (string) $this->target . $satuan,
        };
    }
}
