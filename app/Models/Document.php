<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Document extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $fillable = [
        'nama', 'nama_file', 'tipe', 'kategori_type', 'kategori_id', 'unit_kerja_id',
        'no_dokumen', 'deskripsi', 'file_path', 'url', 'file_size', 'mime_type', 'hash',
        'versi', 'status', 'tanggal_terbit', 'tanggal_berlaku', 'tanggal_kadaluarsa',
        'created_by', 'approved_by', 'approved_at', 'is_public', 'shared_all',
    ];

    protected $casts = [
        'tanggal_terbit' => 'date',
        'tanggal_berlaku' => 'date',
        'tanggal_kadaluarsa' => 'date',
        'approved_at' => 'datetime',
        'is_public' => 'boolean',
        'shared_all' => 'boolean',
        'file_size' => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['nama', 'tipe', 'no_dokumen', 'versi', 'status'])
            ->logOnlyDirty();
    }

    public function kategori()
    {
        return $this->morphTo();
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    /** Unit-unit tujuan berbagi dokumen ini (selain shared_all / unit pemilik). */
    public function sharedUnits()
    {
        return $this->belongsToMany(UnitKerja::class, 'document_unit_shares');
    }

    /**
     * Batasi query ke dokumen yang BOLEH DILIHAT $user di Pusat Arsip:
     * pengelola institusi (admin/LPM/pimpinan universitas) → semua;
     * lainnya → milik unitnya (rekursif ke bawah) ATAU shared_all ATAU dibagikan ke unit tsb.
     */
    public function scopeVisibleTo($query, ?\App\Models\User $user)
    {
        if (! $user) return $query->whereRaw('1 = 0');

        $unitIds = $user->reportableUnitIds(); // null = semua (institusi)
        if ($unitIds === null) return $query;

        return $query->where(function ($w) use ($unitIds) {
            $w->whereIn('unit_kerja_id', $unitIds)
                ->orWhere('shared_all', true)
                ->orWhereHas('sharedUnits', fn ($s) => $s->whereIn('unit_kerjas.id', $unitIds));
        });
    }

    /** Apakah $user boleh melihat dokumen INI (dipakai otorisasi unduh/pratinjau). */
    public function isVisibleTo(?\App\Models\User $user): bool
    {
        if (! $user) return false;
        $unitIds = $user->reportableUnitIds();
        if ($unitIds === null) return true; // institusi
        if ($this->shared_all) return true;
        if (in_array($this->unit_kerja_id, $unitIds, true)) return true;
        return $this->sharedUnits()->whereIn('unit_kerjas.id', $unitIds)->exists();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function versions()
    {
        return $this->hasMany(DocumentVersion::class)->orderByDesc('id');
    }

    public function approvals()
    {
        return $this->hasMany(DocumentApproval::class)->orderBy('urutan');
    }

    public function isExpired(): bool
    {
        return $this->tanggal_kadaluarsa && $this->tanggal_kadaluarsa->isPast();
    }

    public function fileSizeFormatted(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }

    public function fileUrl(): ?string
    {
        return $this->file_path ? Storage::disk('public')->url($this->file_path) : null;
    }

    public function fileExtension(): string
    {
        return pathinfo((string) $this->file_path, PATHINFO_EXTENSION);
    }

    /** Dokumen ini berupa TAUTAN (URL) alih-alih berkas fisik. */
    public function isLink(): bool
    {
        return empty($this->file_path) && ! empty($this->url);
    }

    /** Alamat tujuan saat "dibuka": URL untuk dokumen-tautan, atau URL berkas. */
    public function hrefTujuan(): ?string
    {
        return $this->isLink() ? $this->url : $this->fileUrl();
    }

    /** Nama berkas untuk ditampilkan: nama asli bila ada, jika tidak fallback ke judul + ekstensi. */
    public function namaFileTampil(): string
    {
        if ($this->nama_file) return $this->nama_file;
        $ext = $this->fileExtension();
        return $this->nama . ($ext ? '.' . strtolower($ext) : '');
    }

    public function scopeOfTipe($q, string $tipe)
    {
        return $q->where('tipe', $tipe);
    }

    public function scopeApproved($q)
    {
        return $q->where('status', 'approved');
    }

    public function scopeForUnit($q, int $unitKerjaId)
    {
        return $q->where('unit_kerja_id', $unitKerjaId);
    }
}
