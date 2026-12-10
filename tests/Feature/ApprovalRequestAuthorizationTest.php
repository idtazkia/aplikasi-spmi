<?php

namespace Tests\Feature;

use App\Livewire\Approval\Request\Show;
use App\Models\ApprovalRequest;
use App\Models\ApprovalWorkflow;
use App\Models\KebijakanSpmi;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regresi fix IDOR (Des 2026): Show::mount() dulu tak punya pengecekan otorisasi
 * sama sekali — siapa pun yang login bisa lihat detail permohonan approval siapa
 * saja lewat URL langsung. Fix: ApprovalRequest::canBeViewedBy() + abort_unless()
 * di mount(). Test ini mengunci bahwa pengaju/approver/admin/lpm tetap bisa lihat,
 * tapi user yang sama sekali tak terlibat kena 403.
 */
class ApprovalRequestAuthorizationTest extends TestCase
{
    private function buatPermohonan(int $submittedBy): ApprovalRequest
    {
        $workflow = ApprovalWorkflow::where('kode', 'WF-KEBIJAKAN')->firstOrFail();
        $kebijakan = KebijakanSpmi::firstOrFail();

        return ApprovalRequest::create([
            'approval_workflow_id' => $workflow->id,
            'target_type' => KebijakanSpmi::class,
            'target_id' => $kebijakan->id,
            'judul' => 'Test permohonan approval',
            'status' => 'in_review',
            'current_step_urutan' => 1,
            'submitted_by' => $submittedBy,
            'submitted_at' => now(),
        ]);
    }

    public function test_submitter_can_view_own_request(): void
    {
        $dosen = User::where('email', 'dosen@tazkia.ac.id')->firstOrFail();
        $request = $this->buatPermohonan($dosen->id);

        Livewire::actingAs($dosen)->test(Show::class, ['request' => $request])
            ->assertOk();
    }

    public function test_unrelated_user_gets_403(): void
    {
        $dosen = User::where('email', 'dosen@tazkia.ac.id')->firstOrFail();
        $request = $this->buatPermohonan($dosen->id);

        $kaprodi = User::where('email', 'kaprodi@tazkia.ac.id')->firstOrFail();

        Livewire::actingAs($kaprodi)->test(Show::class, ['request' => $request])
            ->assertForbidden();
    }

    public function test_approver_with_role_required_can_view_without_being_submitter(): void
    {
        $dosen = User::where('email', 'dosen@tazkia.ac.id')->firstOrFail();
        $request = $this->buatPermohonan($dosen->id);

        $lpm = User::where('email', 'lpm@tazkia.ac.id')->firstOrFail();

        Livewire::actingAs($lpm)->test(Show::class, ['request' => $request])
            ->assertOk();
    }

    public function test_admin_can_always_view(): void
    {
        $dosen = User::where('email', 'dosen@tazkia.ac.id')->firstOrFail();
        $request = $this->buatPermohonan($dosen->id);

        $admin = User::where('email', 'admin@tazkia.ac.id')->firstOrFail();

        Livewire::actingAs($admin)->test(Show::class, ['request' => $request])
            ->assertOk();
    }
}
