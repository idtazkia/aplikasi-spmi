<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class MonevPelaksanaan extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'monev_pelaksanaans';

    protected $fillable = [
        'monev_periode_id', 'unit_kerja_id', 'sasaran_mutu_id', 'standar_mutu_id', 'standar_indikator_id',
        'jenis_capaian', 'indikator', 'tanggal_monev', 'target', 'capaian', 'deviasi', 'persen_capaian',
        'satuan', 'status_capaian', 'analisis', 'kendala', 'rencana_perbaikan',
        'bukti_document_id', 'bukti_links', 'dilaporkan_oleh', 'dilaporkan_at',
    ];

    protected $casts = [
        'tanggal_monev'  => 'date',
        'target'         => 'decimal:4',
        'capaian'        => 'decimal:4',
        'deviasi'        => 'decimal:4',
        'persen_capaian' => 'decimal:2',
        'dilaporkan_at'  => 'datetime',
        'bukti_links'    => 'array',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['capaian', 'status_capaian'])->logOnlyDirty();
    }

    public function periode() { return $this->belongsTo(MonevPeriode::class, 'monev_periode_id'); }
    public function unitKerja() { return $this->belongsTo(UnitKerja::class); }
    public function sasaranMutu() { return $this->belongsTo(SasaranMutu::class); }
    public function standarMutu() { return $this->belongsTo(StandarMutu::class); }
    public function standarIndikator() { return $this->belongsTo(StandarIndikator::class); }
    public function buktiDokumen() { return $this->belongsTo(Document::class, 'bukti_document_id'); }
    /** Semua bukti pendukung (bisa lebih dari satu) — dokumen tipe 'bukti' yang tertaut ke record ini. */
    public function buktiDokumens() { return $this->morphMany(Document::class, 'kategori')->where('tipe', 'bukti')->latest('id'); }
    public function pelapor() { return $this->belongsTo(User::class, 'dilaporkan_oleh'); }

    /** 4 kategori pemenuhan (selaras checklist AMI) + belum dinilai. Dipilih manual. */
    public const STATUS = [
        'memenuhi'       => 'Memenuhi',
        'melampaui'      => 'Melampaui',
        'belum_memenuhi' => 'Belum Memenuhi',
        'menyimpang'     => 'Menyimpang',
        'belum_dinilai'  => 'Belum Dinilai',
    ];

    public function statusLabel(): string
    {
        return self::STATUS[$this->status_capaian] ?? '-';
    }

    public function statusColor(): array
    {
        return match($this->status_capaian) {
            'memenuhi'       => ['#16a34a', '#dcfce7', '#15803d'],
            'melampaui'      => ['#0d9488', '#ccfbf1', '#0f766e'],
            'belum_memenuhi' => ['#f07820', '#fff4ec', '#c2410c'],
            'menyimpang'     => ['#dc2626', '#fee2e2', '#dc2626'],
            'belum_dinilai'  => ['#94a3b8', '#f1f5f9', '#64748b'],
            default          => ['#94a3b8', '#f1f5f9', '#64748b'],
        };
    }

    /** Pemetaan huruf ↔ poin (A terbaik). */
    public const HURUF_POIN = ['A' => 4, 'B' => 3, 'C' => 2, 'D' => 1, 'E' => 0];

    public static function poinHuruf(?string $huruf): ?float
    {
        $h = strtoupper(trim((string) $huruf));
        return $h !== '' && isset(self::HURUF_POIN[$h]) ? (float) self::HURUF_POIN[$h] : null;
    }

    public static function hurufDariPoin($poin): ?string
    {
        if ($poin === null) return null;
        return array_search((int) round($poin), self::HURUF_POIN, true) ?: null;
    }

    /** Tampilan capaian: huruf untuk indikator huruf, angka untuk kuantitatif. */
    public function capaianTampil(): string
    {
        if ($this->jenis_capaian === 'huruf') {
            return self::hurufDariPoin($this->capaian) ?? '-';
        }
        return $this->capaian !== null ? rtrim(rtrim(number_format($this->capaian, 2, ',', '.'), '0'), ',') : '-';
    }

    public function targetTampil(): string
    {
        if ($this->jenis_capaian === 'huruf') {
            return self::hurufDariPoin($this->target) ?? '-';
        }
        return $this->target !== null ? rtrim(rtrim(number_format($this->target, 2, ',', '.'), '0'), ',') : '-';
    }

    protected static function booted(): void
    {
        static::saving(function (MonevPelaksanaan $m) {
            // Indikator dokumen: status diisi manual (tersedia/sebagian/belum), tanpa deviasi/persen.
            if ($m->jenis_capaian === 'dokumen') {
                $m->deviasi = null;
                $m->persen_capaian = null;
                return;
            }
            // Indikator huruf: target/capaian disimpan sbg poin (A=4..E=0), tanpa persen/deviasi.
            // Status TIDAK dihitung otomatis — dipilih manual oleh petugas (lihat Form).
            if ($m->jenis_capaian === 'huruf') {
                $m->deviasi = null;
                $m->persen_capaian = null;
                return;
            }
            // Kuantitatif: deviasi & persen_capaian tetap dihitung sebagai INFORMASI pendukung,
            // TAPI status_capaian tidak lagi ditentukan dari angka (manual, 4 kategori).
            if ($m->target !== null && $m->capaian !== null) {
                $m->deviasi = $m->capaian - $m->target;
                $m->persen_capaian = $m->target > 0 ? round(($m->capaian / $m->target) * 100, 2) : null;
            }
        });
    }
}
