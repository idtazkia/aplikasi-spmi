<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class RoadmapInisiatif extends Model
{
    use LogsActivity;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $fillable = [
        'sasaran_strategis_id',
        'nama',
        'deskripsi',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'urutan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai'   => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty();
    }

    public function sasaranStrategis()
    {
        return $this->belongsTo(SasaranStrategis::class);
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function getDurasiHariAttribute(): int
    {
        return $this->tanggal_mulai->diffInDays($this->tanggal_selesai);
    }

    public function getProgressPersen(): int
    {
        if ($this->status === 'selesai') {
            return 100;
        }

        if ($this->status === 'belum_dimulai') {
            return 0;
        }

        $total   = $this->tanggal_mulai->diffInDays($this->tanggal_selesai);
        $elapsed = $this->tanggal_mulai->diffInDays(now());

        return $total > 0 ? min(100, (int) round(($elapsed / $total) * 100)) : 0;
    }
}
