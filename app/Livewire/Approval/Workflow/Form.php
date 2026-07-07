<?php

namespace App\Livewire\Approval\Workflow;

use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public ?ApprovalWorkflow $workflow = null;
    public ?int $workflowId = null;

    // Workflow fields
    public string $nama = '';
    public string $kode = '';
    public string $target_type = '';
    public string $deskripsi = '';
    public bool $aktif = true;

    // Steps
    public array $steps = [];

    public array $availableTargets = [
        \App\Models\RevisiStandarRequest::class => 'Revisi Standar',
        \App\Models\RtmKeputusan::class         => 'Keputusan RTM',
        \App\Models\KebijakanSpmi::class        => 'Kebijakan SPMI',
        \App\Models\ManualSpmi::class           => 'Manual SPMI',
        \App\Models\FormulirSpmi::class         => 'Formulir SPMI',
        \App\Models\AmiTemuan::class            => 'Temuan AMI',
        \App\Models\AkreditasiProses::class     => 'Proses Akreditasi',
    ];

    public array $availableRoles = ['admin', 'lpm', 'pimpinan_unit', 'dosen', 'staf'];
    public array $availableTipe = ['review', 'approval', 'signoff'];

    public function mount(?ApprovalWorkflow $workflow = null): void
    {
        if ($workflow && $workflow->exists) {
            $this->workflow = $workflow;
            $this->workflowId = $workflow->id;
            $this->nama = $workflow->nama;
            $this->kode = $workflow->kode;
            $this->target_type = $workflow->target_type;
            $this->deskripsi = $workflow->deskripsi ?? '';
            $this->aktif = $workflow->aktif;
            $this->steps = $workflow->steps()->orderBy('urutan')->get()->map(fn($s) => [
                'id'           => $s->id,
                'urutan'       => $s->urutan,
                'nama_step'    => $s->nama_step,
                'role_required'=> $s->role_required,
                'tipe'         => $s->tipe,
                'skippable'    => $s->skippable,
                'sla_hari'     => $s->sla_hari,
            ])->toArray();
        } else {
            $this->addStep();
        }
    }

    public function addStep(): void
    {
        $this->steps[] = [
            'id'           => null,
            'urutan'       => count($this->steps) + 1,
            'nama_step'    => '',
            'role_required'=> 'lpm',
            'tipe'         => 'approval',
            'skippable'    => false,
            'sla_hari'     => 3,
        ];
    }

    public function removeStep(int $index): void
    {
        if (count($this->steps) <= 1) {
            session()->flash('error', 'Minimal harus ada 1 step.');
            return;
        }
        unset($this->steps[$index]);
        $this->steps = array_values($this->steps);
        foreach ($this->steps as $i => &$s) {
            $s['urutan'] = $i + 1;
        }
    }

    public function moveUp(int $index): void
    {
        if ($index <= 0) return;
        $tmp = $this->steps[$index - 1];
        $this->steps[$index - 1] = $this->steps[$index];
        $this->steps[$index] = $tmp;
        foreach ($this->steps as $i => &$s) {
            $s['urutan'] = $i + 1;
        }
    }

    public function moveDown(int $index): void
    {
        if ($index >= count($this->steps) - 1) return;
        $tmp = $this->steps[$index + 1];
        $this->steps[$index + 1] = $this->steps[$index];
        $this->steps[$index] = $tmp;
        foreach ($this->steps as $i => &$s) {
            $s['urutan'] = $i + 1;
        }
    }

    protected function rules(): array
    {
        return [
            'nama'        => 'required|string|max:200',
            'kode'        => 'required|string|max:50|unique:approval_workflows,kode,' . ($this->workflowId ?? 'NULL'),
            'target_type' => 'required|string',
            'aktif'       => 'boolean',
            'steps'       => 'required|array|min:1',
            'steps.*.nama_step'     => 'required|string|max:200',
            'steps.*.role_required' => 'nullable|string',
            'steps.*.tipe'          => 'required|in:review,approval,signoff',
            'steps.*.skippable'     => 'boolean',
            'steps.*.sla_hari'      => 'nullable|integer|min:1|max:90',
        ];
    }

    public function save(): mixed
    {
        $this->validate();

        $payload = [
            'nama'        => $this->nama,
            'kode'        => $this->kode,
            'target_type' => $this->target_type,
            'deskripsi'   => $this->deskripsi ?: null,
            'aktif'       => $this->aktif,
        ];

        if ($this->workflowId) {
            $this->workflow->update($payload);
            $wf = $this->workflow;
            // Sync steps
            $existingIds = collect($this->steps)->pluck('id')->filter()->toArray();
            $wf->steps()->whereNotIn('id', $existingIds)->delete();
        } else {
            $payload['created_by'] = auth()->id();
            $wf = ApprovalWorkflow::create($payload);
        }

        foreach ($this->steps as $i => $s) {
            $stepData = [
                'urutan'        => $i + 1,
                'nama_step'     => $s['nama_step'],
                'role_required' => $s['role_required'] ?: null,
                'tipe'          => $s['tipe'],
                'skippable'     => (bool) $s['skippable'],
                'sla_hari'      => $s['sla_hari'] ?: null,
            ];
            if (!empty($s['id'])) {
                ApprovalWorkflowStep::where('id', $s['id'])->update($stepData);
            } else {
                $stepData['approval_workflow_id'] = $wf->id;
                ApprovalWorkflowStep::create($stepData);
            }
        }

        session()->flash('success', 'Workflow disimpan.');
        return redirect()->route('approval.workflow.index');
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.approval.workflow.form');
    }
}
