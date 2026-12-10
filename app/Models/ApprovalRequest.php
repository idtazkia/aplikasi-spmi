<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class ApprovalRequest extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $fillable = [
        'approval_workflow_id', 'target_type', 'target_id',
        'judul', 'deskripsi', 'status', 'current_step_urutan',
        'submitted_by', 'submitted_at', 'completed_at', 'catatan',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['status', 'current_step_urutan'])->logOnlyDirty();
    }

    public function workflow()
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'approval_workflow_id');
    }

    public function target()
    {
        return $this->morphTo();
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function actions()
    {
        return $this->hasMany(ApprovalAction::class)->orderBy('urutan')->orderBy('acted_at');
    }

    public function currentStep(): ?ApprovalWorkflowStep
    {
        return $this->workflow?->steps()->where('urutan', $this->current_step_urutan)->first();
    }

    public function statusColor(): array
    {
        return match($this->status) {
            'draft'      => ['#94a3b8', '#f1f5f9', '#64748b'],
            'in_review'  => ['#f07820', '#fff4ec', '#c2410c'],
            'approved'   => ['#16a34a', '#dcfce7', '#15803d'],
            'rejected'   => ['#dc2626', '#fee2e2', '#991b1b'],
            'cancelled'  => ['#6b7280', '#f3f4f6', '#374151'],
            default      => ['#94a3b8', '#f1f5f9', '#64748b'],
        };
    }

    public function statusLabel(): string
    {
        return match($this->status) {
            'draft'      => 'Draft',
            'in_review'  => 'Dalam Review',
            'approved'   => 'Disetujui',
            'rejected'   => 'Ditolak',
            'cancelled'  => 'Dibatalkan',
            default      => '-',
        };
    }

    public function progress(): array
    {
        $totalSteps = $this->workflow?->steps()->count() ?? 0;
        if ($totalSteps === 0) return ['percent' => 0, 'completed' => 0, 'total' => 0];

        if ($this->status === 'approved') {
            $completed = $totalSteps;
        } elseif (in_array($this->status, ['rejected', 'cancelled'])) {
            $completed = $this->current_step_urutan - 1;
        } else {
            $completed = max(0, $this->current_step_urutan - 1);
        }

        return [
            'percent'   => round($completed / $totalSteps * 100),
            'completed' => $completed,
            'total'     => $totalSteps,
        ];
    }

    public function canActBy(User $user): bool
    {
        if ($this->status !== 'in_review') return false;
        $step = $this->currentStep();
        if (!$step) return false;

        if ($step->approver_user_id && $step->approver_user_id === $user->id) {
            return true;
        }
        if ($step->role_required && $user->hasRole($step->role_required)) {
            return true;
        }
        return false;
    }

    /** Siapa yang boleh LIHAT detail permohonan ini (pengaju, approver tiap step, atau yang pernah beraksi, + admin/lpm). */
    public function canBeViewedBy(User $user): bool
    {
        if ($user->hasAnyRole(['admin', 'lpm'])) return true;
        if ($this->submitted_by === $user->id) return true;
        if ($this->actions->contains('actor_id', $user->id)) return true;

        return $this->workflow?->steps->contains(
            fn ($step) => ($step->approver_user_id && $step->approver_user_id === $user->id)
                || ($step->role_required && $user->hasRole($step->role_required))
        ) ?? false;
    }
}
