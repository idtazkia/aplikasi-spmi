<?php

namespace App\Livewire\Disposisi;

use App\Models\Disposisi;
use App\Models\UnitKerja;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public bool $showFormModal = false;

    public ?int $f_penerima = null;
    public string $f_jenis = 'monev';
    public ?int $f_unit = null;
    public string $f_judul = '';
    public string $f_instruksi = '';
    public ?string $f_tenggat = null;

    // Penyelesaian oleh penerima
    public bool $showSelesaiModal = false;
    public ?int $selesaiId = null;
    public string $catatan_penerima = '';

    public function mount(): void
    {
        abort_unless(auth()->check(), 403);
    }

    // ─── Pemberi (pimpinan) ───

    public function openCreate(): void
    {
        abort_unless(auth()->user()->canDisposisi(), 403);
        $this->reset(['f_penerima', 'f_unit', 'f_judul', 'f_instruksi', 'f_tenggat']);
        $this->f_jenis = 'monev';
        $this->resetValidation();
        $this->showFormModal = true;
    }

    public function save(): void
    {
        abort_unless(auth()->user()->canDisposisi(), 403);
        $this->validate([
            'f_penerima'  => 'required|exists:users,id',
            'f_jenis'     => 'required|in:' . implode(',', array_keys(Disposisi::JENIS)),
            'f_unit'      => 'required|exists:unit_kerjas,id',
            'f_judul'     => 'required|string|max:255',
            'f_instruksi' => 'nullable|string|max:2000',
            'f_tenggat'   => 'nullable|date',
        ]);

        Disposisi::create([
            'pemberi_user_id'  => auth()->id(),
            'penerima_user_id' => $this->f_penerima,
            'unit_kerja_id'    => $this->f_unit,
            'jenis'            => $this->f_jenis,
            'judul'            => $this->f_judul,
            'instruksi'        => $this->f_instruksi ?: null,
            'tenggat'          => $this->f_tenggat ?: null,
            'status'           => 'ditugaskan',
        ]);

        session()->flash('success', 'Disposisi dikirim ke penerima.');
        $this->showFormModal = false;
    }

    public function batalkan(int $id): void
    {
        $d = Disposisi::findOrFail($id);
        abort_unless($d->pemberi_user_id === auth()->id() || auth()->user()->hasAnyRole(['admin', 'lpm']), 403);
        $d->update(['status' => 'dibatalkan']);
        session()->flash('success', 'Disposisi dibatalkan.');
    }

    // ─── Penerima (staf) ───

    public function mulai(int $id): void
    {
        $d = Disposisi::findOrFail($id);
        abort_unless($d->penerima_user_id === auth()->id(), 403);
        if ($d->status === 'ditugaskan') {
            $d->update(['status' => 'dikerjakan']);
        }
    }

    public function openSelesai(int $id): void
    {
        $d = Disposisi::findOrFail($id);
        abort_unless($d->penerima_user_id === auth()->id(), 403);
        $this->selesaiId = $id;
        $this->catatan_penerima = $d->catatan_penerima ?? '';
        $this->resetValidation();
        $this->showSelesaiModal = true;
    }

    public function tandaiSelesai(): void
    {
        $d = Disposisi::findOrFail($this->selesaiId);
        abort_unless($d->penerima_user_id === auth()->id(), 403);
        $d->update([
            'status'           => 'selesai',
            'catatan_penerima' => $this->catatan_penerima ?: null,
            'selesai_at'       => now(),
        ]);
        session()->flash('success', 'Disposisi ditandai selesai.');
        $this->showSelesaiModal = false;
    }

    public function render(): \Illuminate\View\View
    {
        $u = auth()->user();

        $masuk = Disposisi::with(['pemberi', 'unitKerja'])
            ->where('penerima_user_id', $u->id)
            ->orderByRaw("FIELD(status,'ditugaskan','dikerjakan','selesai','dibatalkan')")
            ->orderByDesc('id')->get();

        $diberikan = $u->canDisposisi()
            ? Disposisi::with(['penerima', 'unitKerja'])
                ->where('pemberi_user_id', $u->id)
                ->orderByDesc('id')->get()
            : collect();

        $penerimaOptions = $u->canDisposisi() ? $u->bawahanCandidates() : collect();

        $unitIds = $u->accessibleUnitIds();
        $unitOptions = UnitKerja::where('is_active', true)
            ->when($unitIds !== null, fn ($q) => $q->whereIn('id', $unitIds))
            ->orderBy('nama_unit')->get();

        return view('livewire.disposisi.index', compact('masuk', 'diberikan', 'penerimaOptions', 'unitOptions'));
    }
}
