<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class MasterReferensi extends Model
{
    use LogsActivity;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'master_referensis';

    protected $fillable = [
        'judul', 'jenis', 'deskripsi', 'document_id', 'created_by',
    ];

    public static array $jenisOptions = [
        'regulasi'   => 'Regulasi / Peraturan',
        'kebijakan'  => 'Kebijakan Internal',
        'jurnal'     => 'Jurnal / Artikel Ilmiah',
        'buku'       => 'Buku / Referensi Pustaka',
        'laporan'    => 'Laporan / Dokumen Resmi',
        'data'       => 'Data / Statistik',
        'benchmark'  => 'Benchmark / Studi Banding',
        'lainnya'    => 'Lainnya',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['judul', 'jenis', 'document_id'])
            ->logOnlyDirty();
    }

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function jenisLabel(): string
    {
        return self::$jenisOptions[$this->jenis] ?? ucfirst($this->jenis);
    }

    /** Alamat tujuan saat "dibuka": mengikuti dokumen (URL tautan atau berkas). */
    public function hrefTujuan(): ?string
    {
        return $this->document?->isLink()
            ? $this->document->url
            : ($this->document ? route('dokumen.download', $this->document) : null);
    }

    public function isLink(): bool
    {
        return (bool) $this->document?->isLink();
    }
}
