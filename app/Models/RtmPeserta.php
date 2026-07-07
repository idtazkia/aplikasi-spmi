<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RtmPeserta extends Model
{
    protected $table = 'rtm_pesertas';

    protected $fillable = [
        'rtm_id', 'user_id', 'nama', 'jabatan', 'unit_kerja_id',
        'status_kehadiran', 'tanda_tangan_path',
    ];

    public function rtm()
    {
        return $this->belongsTo(Rtm::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function statusLabel(): string
    {
        return match($this->status_kehadiran) {
            'hadir'       => 'Hadir',
            'tidak_hadir' => 'Tidak Hadir',
            'izin'        => 'Izin',
            default       => '-',
        };
    }
}
