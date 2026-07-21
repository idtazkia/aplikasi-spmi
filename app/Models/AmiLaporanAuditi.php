<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Narasi laporan AMI per auditi: Temuan Positif & Kesimpulan Audit (untuk Laporan AMI jilid). */
class AmiLaporanAuditi extends Model
{
    protected $table = 'ami_laporan_auditis';

    protected $fillable = [
        'ami_periode_id', 'auditi_unit_id',
        'temuan_positif', 'kesimpulan_audit', 'created_by',
    ];

    public function periode() { return $this->belongsTo(AmiPeriode::class, 'ami_periode_id'); }
    public function auditiUnit() { return $this->belongsTo(UnitKerja::class, 'auditi_unit_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
