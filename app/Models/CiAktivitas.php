<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class CiAktivitas extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'ci_aktivitas';

    protected $fillable = [
        'judul', 'sumber', 'sumber_referensi', 'kategori_peningkatan',
        'deskripsi', 'baseline', 'target_peningkatan', 'strategi',
        'pic_unit_id', 'pic_user_id', 'target_selesai', 'status',
        'hasil_capaian', 'tanggal_selesai', 'dampak_terukur', 'created_by',
    ];

    protected $casts = [
        'target_selesai'   => 'date',
        'tanggal_selesai'  => 'date',
        'dampak_terukur'   => 'array',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['judul', 'status'])->logOnlyDirty();
    }

    public function picUnit() { return $this->belongsTo(UnitKerja::class, 'pic_unit_id'); }
    public function picUser() { return $this->belongsTo(User::class, 'pic_user_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function sumberLabel(): string
    {
        return match($this->sumber) {
            'rtm'                => 'RTM',
            'ami'                => 'AMI',
            'monev'              => 'Monev',
            'survei'             => 'Survei',
            'tracer'             => 'Tracer Study',
            'benchmarking'       => 'Benchmarking',
            'inisiatif_internal' => 'Inisiatif Internal',
            default              => '-',
        };
    }

    public function kategoriLabel(): string
    {
        return Str::title(str_replace('_', ' ', $this->kategori_peningkatan));
    }

    public function statusLabel(): string
    {
        return match($this->status) {
            'rencana'     => 'Rencana',
            'in_progress' => 'Sedang Berjalan',
            'selesai'     => 'Selesai',
            'ditunda'     => 'Ditunda',
            'dibatalkan'  => 'Dibatalkan',
            default       => '-',
        };
    }

    public function statusColor(): array
    {
        return match($this->status) {
            'rencana'     => ['#94a3b8', '#f1f5f9', '#64748b'],
            'in_progress' => ['#2451a8', '#edf2fb', '#1d4ed8'],
            'selesai'     => ['#16a34a', '#dcfce7', '#15803d'],
            'ditunda'     => ['#a16207', '#fef9c3', '#a16207'],
            'dibatalkan'  => ['#dc2626', '#fee2e2', '#dc2626'],
            default       => ['#94a3b8', '#f1f5f9', '#64748b'],
        };
    }
}
