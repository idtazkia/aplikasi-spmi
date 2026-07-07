<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AmiTimAuditor extends Model
{
    protected $table = 'ami_tim_auditors';

    protected $fillable = [
        'ami_jadwal_id', 'auditor_id', 'role',
    ];

    public function jadwal()
    {
        return $this->belongsTo(AmiJadwal::class, 'ami_jadwal_id');
    }

    public function auditor()
    {
        return $this->belongsTo(Auditor::class);
    }

    public function roleLabel(): string
    {
        return match($this->role) {
            'lead'     => 'Lead Auditor',
            'member'   => 'Anggota',
            'observer' => 'Observer',
            default    => '-',
        };
    }
}
