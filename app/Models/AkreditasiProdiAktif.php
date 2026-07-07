<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class AkreditasiProdiAktif extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'akreditasi_prodi_aktifs';

    protected $fillable = [
        'program_studi_id', 'unit_kerja_id', 'akreditasi_instrument_id',
        'peringkat', 'no_sk', 'tanggal_sk',
        'masa_berlaku_mulai', 'masa_berlaku_akhir',
        'sk_document_id', 'sertifikat_document_id', 'status', 'catatan', 'created_by',
    ];

    protected $casts = [
        'tanggal_sk'         => 'date',
        'masa_berlaku_mulai' => 'date',
        'masa_berlaku_akhir' => 'date',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['peringkat', 'no_sk', 'status'])->logOnlyDirty();
    }

    public function programStudi() { return $this->belongsTo(ProgramStudi::class); }
    public function unitKerja() { return $this->belongsTo(UnitKerja::class); }
    public function instrument() { return $this->belongsTo(AkreditasiInstrument::class, 'akreditasi_instrument_id'); }

    /** Hanya akreditasi tingkat prodi. */
    public function scopeProdi($q) { return $q->whereNotNull('program_studi_id'); }
    /** Hanya akreditasi tingkat institusi (prodi kosong). */
    public function scopeInstitusi($q) { return $q->whereNull('program_studi_id'); }

    /** Nama subjek terakreditasi: prodi bila ada, jika tidak unit (institusi). */
    public function subjekNama(): string
    {
        return $this->programStudi?->nama ?? $this->unitKerja?->nama_unit ?? 'Institusi';
    }
    public function skDocument() { return $this->belongsTo(Document::class, 'sk_document_id'); }
    public function sertifikatDocument() { return $this->belongsTo(Document::class, 'sertifikat_document_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function statusLabel(): string
    {
        return match($this->status) {
            'aktif'              => 'Aktif',
            'reakreditasi_proses' => 'Reakreditasi (Proses)',
            'surveilan'          => 'Surveilan',
            'kadaluarsa'         => 'Kadaluarsa',
            default              => '-',
        };
    }

    public function statusColor(): array
    {
        return match($this->status) {
            'aktif'               => ['#16a34a', '#dcfce7', '#15803d'],
            'reakreditasi_proses' => ['#f07820', '#fff4ec', '#c2410c'],
            'surveilan'           => ['#7c3aed', '#ede9fe', '#7c3aed'],
            'kadaluarsa'          => ['#dc2626', '#fee2e2', '#dc2626'],
            default               => ['#94a3b8', '#f1f5f9', '#64748b'],
        };
    }

    public function peringkatColor(): array
    {
        return match(true) {
            str_contains(strtolower($this->peringkat), 'unggul')       => ['#16a34a', '#dcfce7'],
            str_contains(strtolower($this->peringkat), 'baik sekali')  => ['#2451a8', '#edf2fb'],
            str_contains(strtolower($this->peringkat), 'baik')         => ['#f07820', '#fff4ec'],
            str_contains(strtolower($this->peringkat), 'terakreditasi') => ['#64748b', '#f1f5f9'],
            default => ['#94a3b8', '#f1f5f9'],
        };
    }

    public function daysUntilExpired(): int
    {
        return (int) round(now()->diffInDays($this->masa_berlaku_akhir, false));
    }

    public function reminderLevel(): ?string
    {
        $days = $this->daysUntilExpired();
        if ($days < 0) return 'kadaluarsa';
        if ($days <= 90) return 'critical'; // ≤ 3 bulan
        if ($days <= 180) return 'warning'; // ≤ 6 bulan
        if ($days <= 365) return 'info';     // ≤ 12 bulan
        return null;
    }
}
