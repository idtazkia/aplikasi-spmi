<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Rtm extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'rtms';

    protected $fillable = [
        'tahun_akademik_id', 'unit_kerja_id', 'nama', 'tanggal', 'jam_mulai', 'jam_selesai',
        'tempat', 'deskripsi', 'agenda', 'notulen', 'input_review',
        'notulen_document_id', 'dokumentasi_document_id',
        'status', 'pemimpin_rapat_id', 'created_by',
    ];

    protected $casts = [
        'tanggal'      => 'date',
        'agenda'       => 'array',
        'input_review' => 'array',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['nama', 'tanggal', 'status', 'unit_kerja_id'])->logOnlyDirty();
    }

    public function tahunAkademik()
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    /** Level RTM ini: Universitas (unit_kerja_id null) atau nama unit. */
    public function levelLabel(): string
    {
        return $this->unit_kerja_id === null ? 'Universitas' : ($this->unitKerja?->nama_unit ?? '-');
    }

    public function pemimpinRapat()
    {
        return $this->belongsTo(User::class, 'pemimpin_rapat_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pesertas()
    {
        return $this->hasMany(RtmPeserta::class);
    }

    public function keputusans()
    {
        return $this->hasMany(RtmKeputusan::class)->orderBy('nomor');
    }

    public function notulenDokumen()
    {
        return $this->belongsTo(Document::class, 'notulen_document_id');
    }

    public function dokumentasiDokumen()
    {
        return $this->belongsTo(Document::class, 'dokumentasi_document_id');
    }

    public function statusLabel(): string
    {
        return match($this->status) {
            'rencana'       => 'Rencana',
            'terlaksana'    => 'Terlaksana',
            'tindak_lanjut' => 'Tindak Lanjut',
            'selesai'       => 'Selesai',
            default         => '-',
        };
    }

    public function statusColor(): array
    {
        return match($this->status) {
            'rencana'       => ['#94a3b8', '#f1f5f9', '#64748b'],
            'terlaksana'    => ['#2451a8', '#edf2fb', '#1d4ed8'],
            'tindak_lanjut' => ['#f07820', '#fff4ec', '#c2410c'],
            'selesai'       => ['#16a34a', '#dcfce7', '#15803d'],
            default         => ['#94a3b8', '#f1f5f9', '#64748b'],
        };
    }
}
