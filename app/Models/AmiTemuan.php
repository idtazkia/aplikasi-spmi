<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class AmiTemuan extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'ami_temuans';

    protected $fillable = [
        'ami_jadwal_id', 'standar_mutu_id', 'ami_checklist_id',
        'kode_temuan', 'kategori', 'deskripsi_temuan',
        'akar_masalah', 'dampak', 'rekomendasi', 'klausul_dilanggar',
        'bukti_temuan', 'status_tindak_lanjut', 'deadline_closing', 'temukan_oleh',
    ];

    protected $casts = [
        'bukti_temuan'     => 'array',
        'deadline_closing' => 'date',
    ];

    /** Saran lama hari closing per kategori temuan (auditor bisa menimpa manual). Positif = tak butuh RTL/closing. */
    public const DEFAULT_DEADLINE_DAYS = [
        'kts_major' => 30,
        'kts_minor' => 60,
        'observasi' => 90,
        'aoc'       => 90,
        'ofi'       => 90,
        'positif'   => 0,
    ];

    /** Temuan positif tak butuh tindak lanjut/PTK — bukan penyimpangan yg perlu dikoreksi. */
    public function isPositif(): bool
    {
        return $this->kategori === 'positif';
    }

    public static function defaultDeadlineDays(?string $kategori): int
    {
        return self::DEFAULT_DEADLINE_DAYS[$kategori] ?? 60;
    }

    /** Temuan lewat tenggat closing & belum closed? */
    public function isOverdueClosing(): bool
    {
        return $this->deadline_closing
            && $this->status_tindak_lanjut !== 'closed'
            && $this->deadline_closing->isPast();
    }

    /** Sisa hari menuju deadline (negatif = lewat). Null bila tak ada deadline. */
    public function sisaHariClosing(): ?int
    {
        if (! $this->deadline_closing) return null;
        return (int) round(now()->startOfDay()->diffInDays($this->deadline_closing->startOfDay(), false));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['kategori', 'status_tindak_lanjut'])->logOnlyDirty();
    }

    public function jadwal()
    {
        return $this->belongsTo(AmiJadwal::class, 'ami_jadwal_id');
    }

    /**
     * Nomor PTK format: {tahun}{semester}-AMI-{kodeUnitAuditi}-{nomorUrut}.
     * Mis. "20252-AMI-ES-001" (2025 Genap, unit ES, temuan ke-1 pada unit itu di periode ini).
     */
    public function nomorPtk(): string
    {
        $jadwal = $this->jadwal;
        $ta   = $jadwal?->periode?->tahunAkademik;
        $thn  = $ta?->tahun_mulai ?: date('Y');
        $sem  = mb_strtolower((string) ($ta?->semester)) === 'genap' ? '2' : '1';
        $kode = $jadwal?->auditiUnit?->kode ?: 'UNIT';

        $urut = 1;
        $unitId = $jadwal?->auditi_unit_id;
        $periodeId = $jadwal?->ami_periode_id;
        if ($unitId && $periodeId) {
            $ids = static::whereHas('jadwal', fn ($q) => $q->where('auditi_unit_id', $unitId)->where('ami_periode_id', $periodeId))
                ->orderBy('id')->pluck('id')->all();
            $pos = array_search($this->id, $ids, true);
            $urut = $pos === false ? count($ids) + 1 : $pos + 1;
        }

        return sprintf('%s%s-AMI-%s-%03d', $thn, $sem, $kode, $urut);
    }

    public function standarMutu()
    {
        return $this->belongsTo(StandarMutu::class);
    }

    public function checklist()
    {
        return $this->belongsTo(AmiChecklist::class, 'ami_checklist_id');
    }

    public function penemu()
    {
        return $this->belongsTo(User::class, 'temukan_oleh');
    }

    /** Penanggung Jawab PTK = jabatan pimpinan unit auditi (mis. "Koordinator Program Studi Ekonomi Syariah"). */
    public function penanggungJawab(): string
    {
        return $this->jadwal?->auditiUnit?->jabatanPimpinan() ?? '-';
    }

    public function carRtls()
    {
        return $this->hasMany(AmiCarRtl::class, 'ami_temuan_id');
    }

    public function kategoriLabel(): string
    {
        return match($this->kategori) {
            'kts_major' => 'KTS Major',
            'kts_minor' => 'KTS Minor',
            'observasi' => 'Observasi',
            'aoc'       => 'Area of Concern',
            'ofi'       => 'Opportunity for Improvement',
            'positif'   => 'Temuan Positif',
            default     => '-',
        };
    }

    public function kategoriColor(): array
    {
        return match($this->kategori) {
            'kts_major' => ['#dc2626', '#fee2e2', '#dc2626'],
            'kts_minor' => ['#f07820', '#fff4ec', '#c2410c'],
            'observasi' => ['#a16207', '#fef9c3', '#a16207'],
            'aoc'       => ['#0891b2', '#cffafe', '#0891b2'],
            'ofi'       => ['#16a34a', '#dcfce7', '#15803d'],
            'positif'   => ['#16a34a', '#dcfce7', '#15803d'],
            default     => ['#64748b', '#f1f5f9', '#64748b'],
        };
    }

    /** Status yang ditampilkan: 'overdue' murni terhitung dari deadline_closing yang lewat, bukan nilai tersimpan manual. */
    public function effectiveStatus(): string
    {
        return $this->isOverdueClosing() ? 'overdue' : $this->status_tindak_lanjut;
    }

    public function statusLabel(): string
    {
        return match($this->effectiveStatus()) {
            'open'        => 'Open',
            'in_progress' => 'Sedang Berjalan',
            'closed'      => 'Closed',
            'overdue'     => 'Overdue',
            default       => '-',
        };
    }

    public static function generateKode(?int $tahun = null): string
    {
        $tahun = $tahun ?? now()->year;
        // withTrashed: kode temuan yang sudah dihapus (soft-delete) tetap menempati indeks unik,
        // jadi harus ikut diperhitungkan agar tidak menghasilkan kode duplikat.
        $nextNum = 1;
        foreach (static::withTrashed()->where('kode_temuan', 'like', "AMI-{$tahun}-TEM-%")->pluck('kode_temuan') as $kode) {
            if (preg_match('/(\d+)$/', $kode, $m)) {
                $nextNum = max($nextNum, (int) $m[1] + 1);
            }
        }
        return sprintf('AMI-%d-TEM-%03d', $tahun, $nextNum);
    }
}
