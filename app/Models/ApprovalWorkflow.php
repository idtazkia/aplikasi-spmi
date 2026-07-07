<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class ApprovalWorkflow extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $fillable = [
        'nama', 'kode', 'target_type', 'deskripsi', 'aktif', 'created_by',
    ];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['nama', 'kode', 'aktif'])->logOnlyDirty();
    }

    public function steps()
    {
        return $this->hasMany(ApprovalWorkflowStep::class)->orderBy('urutan');
    }

    public function requests()
    {
        return $this->hasMany(ApprovalRequest::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function targetLabel(): string
    {
        return match($this->target_type) {
            \App\Models\RevisiStandarRequest::class    => 'Revisi Standar',
            \App\Models\RtmKeputusan::class            => 'Keputusan RTM',
            \App\Models\KebijakanSpmi::class           => 'Kebijakan SPMI',
            \App\Models\ManualSpmi::class              => 'Manual SPMI',
            \App\Models\FormulirSpmi::class            => 'Formulir SPMI',
            \App\Models\AmiTemuan::class               => 'Temuan AMI',
            \App\Models\AkreditasiProses::class        => 'Proses Akreditasi',
            default => class_basename($this->target_type),
        };
    }
}
