<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Disposisi extends Model
{
    protected $table = 'disposisis';

    protected $fillable = [
        'pemberi_user_id', 'penerima_user_id', 'unit_kerja_id',
        'jenis', 'judul', 'instruksi', 'tenggat', 'status',
        'catatan_penerima', 'selesai_at',
    ];

    protected $casts = [
        'tenggat'    => 'date',
        'selesai_at' => 'datetime',
    ];

    /** Jenis pekerjaan yang bisa didisposisikan → label + rute modul tujuan. */
    public const JENIS = [
        'monev'        => 'Pengisian MONEV',
        'ami_rtl'      => 'Tindak Lanjut Temuan (RTL)',
        'dokumen'      => 'Unggah & Kelola Dokumen',
        'sasaran_mutu' => 'Realisasi Sasaran Mutu',
    ];

    /** Status yang masih AKTIF (memberi hak ke penerima). */
    public const AKTIF = ['ditugaskan', 'dikerjakan'];

    public function pemberi() { return $this->belongsTo(User::class, 'pemberi_user_id'); }
    public function penerima() { return $this->belongsTo(User::class, 'penerima_user_id'); }
    public function unitKerja() { return $this->belongsTo(UnitKerja::class); }

    public function scopeAktif($q) { return $q->whereIn('status', self::AKTIF); }

    public function jenisLabel(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'ditugaskan'  => 'Ditugaskan',
            'dikerjakan'  => 'Dikerjakan',
            'selesai'     => 'Selesai',
            'dibatalkan'  => 'Dibatalkan',
            default       => $this->status,
        };
    }

    public function statusColor(): array
    {
        return match ($this->status) {
            'ditugaskan' => ['#2451a8', '#edf2fb', '#1d4ed8'],
            'dikerjakan' => ['#f07820', '#fff4ec', '#c2410c'],
            'selesai'    => ['#16a34a', '#dcfce7', '#15803d'],
            'dibatalkan' => ['#94a3b8', '#f1f5f9', '#64748b'],
            default      => ['#94a3b8', '#f1f5f9', '#64748b'],
        };
    }

    public function isAktif(): bool
    {
        return in_array($this->status, self::AKTIF, true);
    }

    public function isOverdue(): bool
    {
        return $this->tenggat && $this->isAktif() && $this->tenggat->isPast();
    }

    /** Rute modul tujuan agar penerima langsung mengerjakan. */
    public function targetRoute(): ?string
    {
        return match ($this->jenis) {
            'monev'        => route('monev.pelaksanaan.index'),
            'ami_rtl'      => route('ami.temuan.index'),
            'dokumen'      => route('dokumen.library'),
            'sasaran_mutu' => route('perencanaan.renop.index'),
            default        => null,
        };
    }
}
