<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class SurveiTemplate extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $fillable = [
        'nama', 'slug', 'target_responden', 'tahun_akademik_id', 'deskripsi', 'pengantar',
        'status', 'tanggal_buka', 'tanggal_tutup', 'allow_anonymous', 'created_by',
    ];

    protected $casts = [
        'tanggal_buka'    => 'date',
        'tanggal_tutup'   => 'date',
        'allow_anonymous' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['nama', 'status'])->logOnlyDirty();
    }

    public function tahunAkademik() { return $this->belongsTo(TahunAkademik::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function pertanyaans() { return $this->hasMany(SurveiPertanyaan::class)->orderBy('urutan'); }
    public function respons() { return $this->hasMany(SurveiRespons::class); }

    public function targetLabel(): string
    {
        return match($this->target_responden) {
            'mahasiswa'        => 'Mahasiswa',
            'dosen'            => 'Dosen',
            'tendik'           => 'Tendik',
            'alumni'           => 'Alumni',
            'pengguna_lulusan' => 'Pengguna Lulusan',
            'mitra'            => 'Mitra Kerjasama',
            default            => '-',
        };
    }

    public function statusLabel(): string
    {
        return match($this->status) {
            'draft' => 'Draft',
            'aktif' => 'Aktif',
            'tutup' => 'Tutup',
            default => '-',
        };
    }

    /** [border, background, text] — selaras palet status modul lain. */
    public function statusColor(): array
    {
        return match($this->status) {
            'draft' => ['#94a3b8', '#f1f5f9', '#64748b'],
            'aktif' => ['#16a34a', '#dcfce7', '#15803d'],
            'tutup' => ['#f07820', '#fff4ec', '#c2410c'],
            default => ['#94a3b8', '#f1f5f9', '#64748b'],
        };
    }

    protected static function booted(): void
    {
        static::creating(function (SurveiTemplate $s) {
            if (empty($s->slug)) {
                $s->slug = Str::slug($s->nama) . '-' . Str::random(6);
            }
        });
    }
}
