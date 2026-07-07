<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalWorkflowStep extends Model
{
    protected $fillable = [
        'approval_workflow_id', 'urutan', 'nama_step',
        'role_required', 'approver_user_id', 'tipe',
        'parallel', 'skippable', 'sla_hari',
    ];

    protected $casts = [
        'parallel' => 'boolean',
        'skippable' => 'boolean',
    ];

    public function workflow()
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'approval_workflow_id');
    }

    public function specificApprover()
    {
        return $this->belongsTo(User::class, 'approver_user_id');
    }

    public function tipeLabel(): string
    {
        return match($this->tipe) {
            'review'   => 'Review',
            'approval' => 'Persetujuan',
            'signoff'  => 'Tanda Tangan',
            default    => '-',
        };
    }

    public function tipeColor(): array
    {
        return match($this->tipe) {
            'review'   => ['#0ea5e9', '#e0f2fe', '#0369a1'],
            'approval' => ['#2451a8', '#edf2fb', '#1d4ed8'],
            'signoff'  => ['#7c3aed', '#ede9fe', '#7c3aed'],
            default    => ['#94a3b8', '#f1f5f9', '#64748b'],
        };
    }

    public function getEligibleApproversAttribute()
    {
        if ($this->approver_user_id) {
            return User::where('id', $this->approver_user_id)->get();
        }
        if ($this->role_required) {
            return User::role($this->role_required)->get();
        }
        return collect();
    }
}
