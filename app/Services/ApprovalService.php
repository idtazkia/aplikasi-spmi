<?php

namespace App\Services;

use App\Models\ApprovalAction;
use App\Models\ApprovalRequest;
use App\Models\ApprovalWorkflow;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ApprovalService
{
    public function __construct(protected NotificationService $notifier) {}

    /**
     * Buat approval request baru untuk target model.
     */
    public function createRequest(
        ApprovalWorkflow $workflow,
        Model $target,
        User $submitter,
        string $judul,
        ?string $deskripsi = null,
    ): ApprovalRequest {
        return DB::transaction(function () use ($workflow, $target, $submitter, $judul, $deskripsi) {
            $req = ApprovalRequest::create([
                'approval_workflow_id' => $workflow->id,
                'target_type'          => get_class($target),
                'target_id'            => $target->getKey(),
                'judul'                => $judul,
                'deskripsi'            => $deskripsi,
                'status'               => 'draft',
                'current_step_urutan'  => 1,
                'submitted_by'         => $submitter->id,
            ]);
            return $req;
        });
    }

    /**
     * Submit dari draft -> in_review, kirim notif ke approver step 1.
     */
    public function submit(ApprovalRequest $req): ApprovalRequest
    {
        if ($req->status !== 'draft') return $req;

        return DB::transaction(function () use ($req) {
            $req->update([
                'status'       => 'in_review',
                'submitted_at' => now(),
            ]);
            $this->notifyCurrentStepApprovers($req);
            return $req->fresh();
        });
    }

    /** Catat keputusan approval ke activity log (log_name 'approval'). */
    private function catatApproval(ApprovalRequest $req, User $actor, string $keputusan, ?string $komentar): void
    {
        try {
            $label = ['approve' => 'Menyetujui', 'reject' => 'Menolak', 'request_revision' => 'Minta revisi'][$keputusan] ?? $keputusan;
            activity('approval')->causedBy($actor)->performedOn($req)
                ->event($keputusan)
                ->withProperties([
                    'judul'    => $req->judul,
                    'status'   => $req->status,
                    'komentar' => $komentar,
                ])
                ->log($label . ': ' . $req->judul);
        } catch (\Throwable) {
            // Logging tak boleh mengganggu proses approval.
        }
    }

    /**
     * Aksi approve oleh actor. Maju ke step berikutnya, atau finalisasi approved.
     */
    public function approve(ApprovalRequest $req, User $actor, ?string $komentar = null): ApprovalRequest
    {
        if (!$req->canActBy($actor)) {
            throw new \DomainException('Anda tidak berwenang menyetujui pada step ini.');
        }

        return DB::transaction(function () use ($req, $actor, $komentar) {
            $step = $req->currentStep();
            ApprovalAction::create([
                'approval_request_id'      => $req->id,
                'approval_workflow_step_id'=> $step->id,
                'urutan'                   => $step->urutan,
                'actor_id'                 => $actor->id,
                'keputusan'                => 'approve',
                'komentar'                 => $komentar,
                'acted_at'                 => now(),
            ]);

            $totalSteps = $req->workflow->steps()->count();
            if ($step->urutan >= $totalSteps) {
                $req->update([
                    'status'       => 'approved',
                    'completed_at' => now(),
                ]);
                $this->notifyCompleted($req, true);
            } else {
                $req->update([
                    'current_step_urutan' => $step->urutan + 1,
                ]);
                $this->notifyCurrentStepApprovers($req->fresh());
            }

            $this->catatApproval($req->fresh(), $actor, 'approve', $komentar);
            return $req->fresh();
        });
    }

    /**
     * Reject — finalisasi rejected, notif submitter.
     */
    public function reject(ApprovalRequest $req, User $actor, string $komentar): ApprovalRequest
    {
        if (!$req->canActBy($actor)) {
            throw new \DomainException('Anda tidak berwenang menolak pada step ini.');
        }

        return DB::transaction(function () use ($req, $actor, $komentar) {
            $step = $req->currentStep();
            ApprovalAction::create([
                'approval_request_id'      => $req->id,
                'approval_workflow_step_id'=> $step->id,
                'urutan'                   => $step->urutan,
                'actor_id'                 => $actor->id,
                'keputusan'                => 'reject',
                'komentar'                 => $komentar,
                'acted_at'                 => now(),
            ]);

            $req->update([
                'status'       => 'rejected',
                'completed_at' => now(),
            ]);
            $this->notifyCompleted($req, false);

            $this->catatApproval($req->fresh(), $actor, 'reject', $komentar);
            return $req->fresh();
        });
    }

    /**
     * Minta revisi — kembali ke submitter sebagai draft.
     */
    public function requestRevision(ApprovalRequest $req, User $actor, string $komentar): ApprovalRequest
    {
        if (!$req->canActBy($actor)) {
            throw new \DomainException('Anda tidak berwenang meminta revisi.');
        }

        return DB::transaction(function () use ($req, $actor, $komentar) {
            $step = $req->currentStep();
            ApprovalAction::create([
                'approval_request_id'      => $req->id,
                'approval_workflow_step_id'=> $step->id,
                'urutan'                   => $step->urutan,
                'actor_id'                 => $actor->id,
                'keputusan'                => 'request_revision',
                'komentar'                 => $komentar,
                'acted_at'                 => now(),
            ]);

            $req->update([
                'status'              => 'draft',
                'current_step_urutan' => 1,
            ]);

            $submitter = $req->submitter;
            if ($submitter) {
                $this->notifier->notify(
                    $submitter,
                    'approval_pending',
                    "Revisi diminta: {$req->judul}",
                    "{$actor->nama_lengkap} meminta revisi pada step '{$step->nama_step}'. Catatan: {$komentar}",
                    'warning',
                    null,
                    'Buka',
                    $req
                );
            }

            $this->catatApproval($req->fresh(), $actor, 'request_revision', $komentar);
            return $req->fresh();
        });
    }

    /**
     * Cancel request (oleh submitter atau admin).
     */
    public function cancel(ApprovalRequest $req, User $actor, ?string $komentar = null): ApprovalRequest
    {
        if ($actor->id !== $req->submitted_by && !$actor->hasAnyRole(['admin', 'lpm'])) {
            throw new \DomainException('Hanya pengaju atau admin yang dapat membatalkan.');
        }
        if (in_array($req->status, ['approved', 'rejected', 'cancelled'])) {
            return $req;
        }

        return DB::transaction(function () use ($req, $actor, $komentar) {
            $step = $req->currentStep();
            if ($step) {
                ApprovalAction::create([
                    'approval_request_id'      => $req->id,
                    'approval_workflow_step_id'=> $step->id,
                    'urutan'                   => $step->urutan,
                    'actor_id'                 => $actor->id,
                    'keputusan'                => 'reject',
                    'komentar'                 => $komentar ?? 'Dibatalkan',
                    'acted_at'                 => now(),
                ]);
            }

            $req->update([
                'status'       => 'cancelled',
                'completed_at' => now(),
            ]);

            return $req->fresh();
        });
    }

    /**
     * Notify approvers eligible untuk step saat ini.
     */
    protected function notifyCurrentStepApprovers(ApprovalRequest $req): void
    {
        $step = $req->currentStep();
        if (!$step) return;

        $approvers = $step->eligible_approvers;
        foreach ($approvers as $user) {
            $this->notifier->notify(
                $user,
                'approval_pending',
                "Approval dibutuhkan: {$req->judul}",
                "Step '{$step->nama_step}' menunggu {$step->tipeLabel()} Anda.",
                'info',
                null,
                'Review',
                $req
            );
        }
    }

    /**
     * Notify submitter saat request selesai.
     */
    protected function notifyCompleted(ApprovalRequest $req, bool $approved): void
    {
        $submitter = $req->submitter;
        if (!$submitter) return;

        $this->notifier->notify(
            $submitter,
            'approval_pending',
            ($approved ? '✓ Disetujui: ' : '✗ Ditolak: ') . $req->judul,
            $approved
                ? "Permohonan Anda telah disetujui di seluruh tahap workflow."
                : "Permohonan Anda ditolak. Cek timeline untuk detail.",
            $approved ? 'info' : 'warning',
            null,
            'Lihat',
            $req
        );
    }
}
