<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalAction extends Model
{
    protected $fillable = [
        'approval_request_id', 'approval_workflow_step_id', 'urutan',
        'actor_id', 'keputusan', 'komentar',
        'delegate_to_user_id', 'acted_at',
    ];

    protected $casts = [
        'acted_at' => 'datetime',
    ];

    public function request()
    {
        return $this->belongsTo(ApprovalRequest::class, 'approval_request_id');
    }

    public function step()
    {
        return $this->belongsTo(ApprovalWorkflowStep::class, 'approval_workflow_step_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function delegateTo()
    {
        return $this->belongsTo(User::class, 'delegate_to_user_id');
    }

    public function keputusanLabel(): string
    {
        return match($this->keputusan) {
            'approve'          => 'Setuju',
            'reject'           => 'Tolak',
            'request_revision' => 'Minta Revisi',
            'delegate'         => 'Delegasi',
            default            => '-',
        };
    }

    public function keputusanColor(): array
    {
        return match($this->keputusan) {
            'approve'          => ['#16a34a', '#dcfce7', '#15803d'],
            'reject'           => ['#dc2626', '#fee2e2', '#991b1b'],
            'request_revision' => ['#f07820', '#fff4ec', '#c2410c'],
            'delegate'         => ['#0ea5e9', '#e0f2fe', '#0369a1'],
            default            => ['#94a3b8', '#f1f5f9', '#64748b'],
        };
    }
}
