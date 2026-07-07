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
        'no_dokumen', 'deskripsi', 'file_path', 'file_size', 'mime_type', 'hash',
        'versi', 'status', 'tanggal_terbit', 'tanggal_berlaku', 'tanggal_kadaluarsa',
        'created_by', 'approved_by', 'approved_at', 'is_public',
    ];

    protected $casts = [
        'tanggal_terbit' => 'date',
        'tanggal_berlaku' => 'date',
        'tanggal_kadaluarsa' => 'date',
        'approved_at' => 'datetime',
        'is_public' => 'boolean',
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
        return pathinfo($this->file_path, PATHINFO_EXTENSION);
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
