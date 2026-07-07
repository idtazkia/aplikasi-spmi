<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class AkreditasiProses extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'akreditasi_proses';

    protected $fillable = [
        'program_studi_id', 'akreditasi_instrument_id', 'nama', 'tahap',
        'tanggal_pengajuan', 'target_selesai', 'ts_tahun', 'tim_penyusun',
        'catatan', 'koordinator_id', 'created_by',
    ];

    protected $casts = [
        'tanggal_pengajuan' => 'date',
        'target_selesai'    => 'date',
        'tim_penyusun'      => 'array',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['nama', 'tahap'])->logOnlyDirty();
    }

    public function programStudi() { return $this->belongsTo(ProgramStudi::class); }
    public function instrument() { return $this->belongsTo(AkreditasiInstrument::class, 'akreditasi_instrument_id'); }
    public function koordinator() { return $this->belongsTo(User::class, 'koordinator_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function ledSections() { return $this->hasMany(LedSection::class)->orderBy('urutan'); }
    public function lkpsTables() { return $this->hasMany(LkpsTable::class)->orderBy('nomor_tabel'); }
    public function evidences() { return $this->hasMany(AkreditasiBuktiEvidence::class); }

    public function tahapLabel(): string
    {
        return match($this->tahap) {
            'persiapan'         => 'Persiapan',
            'asesmen_kecukupan' => 'Asesmen Kecukupan',
            'asesmen_lapangan'  => 'Asesmen Lapangan',
            'hasil'             => 'Hasil',
            'selesai'           => 'Selesai',
            default             => '-',
        };
    }

    public function tahapColor(): array
    {
        return match($this->tahap) {
            'persiapan'         => ['#94a3b8', '#f1f5f9', '#64748b'],
            'asesmen_kecukupan' => ['#f07820', '#fff4ec', '#c2410c'],
            'asesmen_lapangan'  => ['#2451a8', '#edf2fb', '#1d4ed8'],
            'hasil'             => ['#7c3aed', '#ede9fe', '#7c3aed'],
            'selesai'           => ['#16a34a', '#dcfce7', '#15803d'],
            default             => ['#94a3b8', '#f1f5f9', '#64748b'],
        };
    }

    public function progress(): array
    {
        $stages = ['persiapan', 'asesmen_kecukupan', 'asesmen_lapangan', 'hasil', 'selesai'];
        $current = array_search($this->tahap, $stages) ?? 0;
        return [
            'current' => $current + 1,
            'total'   => count($stages),
            'percent' => round(($current + 1) / count($stages) * 100),
        ];
    }
}
