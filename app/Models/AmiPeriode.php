<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class AmiPeriode extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'ami_periodes';

    protected $fillable = [
        'tahun_akademik_id', 'nama', 'deskripsi', 'kesimpulan_umum',
        'tanggal_mulai', 'tanggal_selesai', 'status',
        'sk_no', 'sk_tanggal', 'sk_document_id', 'ruang_lingkup', 'created_by',
        'opening_tanggal', 'opening_agenda', 'opening_notulen', 'opening_peserta', 'opening_at',
        'closing_tanggal', 'closing_kesimpulan', 'closing_notulen', 'closing_peserta', 'closing_at',
    ];

    protected $casts = [
        'tanggal_mulai'   => 'date',
        'tanggal_selesai' => 'date',
        'sk_tanggal'      => 'date',
        'ruang_lingkup'   => 'array',
        'opening_tanggal' => 'date',
        'opening_peserta' => 'array',
        'opening_at'      => 'datetime',
        'closing_tanggal' => 'date',
        'closing_peserta' => 'array',
        'closing_at'      => 'datetime',
    ];

    public function isDibuka(): bool { return $this->opening_at !== null; }
    public function isDitutup(): bool { return $this->closing_at !== null; }

    /** Foto dokumentasi pembukaan/penutupan periode. */
    public function dokumentasiFotos()
    {
        return $this->morphMany(Document::class, 'kategori')->where('tipe', 'dokumentasi_ami_periode')->latest('id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['nama', 'status'])->logOnlyDirty();
    }

    public function tahunAkademik()
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function skDocument()
    {
        return $this->belongsTo(Document::class, 'sk_document_id');
    }

    /** Dokumen korespondensi periode AMI (bisa banyak). Polimorfik via kolom kategori. */
    public function korespondensiDocs()
    {
        return $this->morphMany(Document::class, 'kategori')
            ->where('tipe', 'korespondensi_ami_periode')->latest('id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function jadwals()
    {
        return $this->hasMany(AmiJadwal::class)->orderBy('tanggal_pelaksanaan');
    }

    /** Narasi laporan AMI per auditi (Temuan Positif & Kesimpulan Audit). */
    public function laporanAuditis()
    {
        return $this->hasMany(AmiLaporanAuditi::class, 'ami_periode_id');
    }

    // ── Tim Auditor per Periode (analog SK) ──

    /** Seluruh anggota tim auditor periode ini (dengan peran di pivot). */
    public function timAuditors()
    {
        return $this->belongsToMany(Auditor::class, 'ami_periode_auditors', 'ami_periode_id', 'auditor_id')
            ->withPivot('peran')->withTimestamps();
    }

    public function ketuaTim()
    {
        return $this->timAuditors()->wherePivot('peran', 'ketua');
    }

    public function sekretarisTim()
    {
        return $this->timAuditors()->wherePivot('peran', 'sekretaris');
    }

    public function anggotaTim()
    {
        return $this->timAuditors()->wherePivot('peran', 'anggota');
    }

    /** id auditor anggota tim periode ini. */
    public function auditorIds(): array
    {
        return $this->timAuditors()->pluck('auditors.id')->all();
    }

    public function isAnggotaTim(?int $auditorId): bool
    {
        return $auditorId !== null && in_array((int) $auditorId, array_map('intval', $this->auditorIds()), true);
    }

    /** Sinkron tim periode dari array auditor id per peran. Idempotent. */
    public function syncTim(array $ketua, array $sekretaris, array $anggota): void
    {
        $rows = [];
        foreach (['ketua' => $ketua, 'sekretaris' => $sekretaris, 'anggota' => $anggota] as $peran => $ids) {
            foreach (array_unique(array_filter($ids)) as $id) {
                $rows[(int) $id] = ['peran' => $peran]; // satu auditor satu peran (peran terakhir menang)
            }
        }
        $this->timAuditors()->sync($rows);
    }

    /**
     * Label periode + tahun akademik TANPA redundansi.
     * Bila nama periode sudah memuat tahun (mis. "AMI 2025/2026"), cukup tambahkan semester ("Genap"),
     * bukan mengulang "2025/2026 Genap".
     */
    public function labelPeriode(): string
    {
        $nama = $this->nama;
        $ta = $this->tahunAkademik;
        if (! $ta) return $nama;

        $tahun = trim(($ta->tahun_mulai ?? '') . '/' . ($ta->tahun_selesai ?? ''), '/');
        if ($tahun !== '' && str_contains($nama, $tahun)) {
            $sem = $ta->semester ? ucfirst($ta->semester) : null;
            return ($sem && ! str_contains(mb_strtolower($nama), mb_strtolower($sem))) ? "{$nama} {$sem}" : $nama;
        }
        return "{$nama} — {$ta->nama}";
    }

    public function statusLabel(): string
    {
        return match($this->status) {
            'draft'      => 'Draft',
            'aktif'      => 'Aktif',
            'selesai'    => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default      => '-',
        };
    }
}
