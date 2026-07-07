<?php

namespace App\Livewire\Ami\Periode;

use App\Models\AmiPeriode;
use App\Models\Auditor;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Tim extends Component
{
    public AmiPeriode $periode;

    public ?int $ketua_id      = null;
    public ?int $sekretaris_id = null;
    public array $anggota      = []; // auditor id[]
    public string $sk_no       = '';
    public ?string $sk_tanggal = null;

    public function mount(AmiPeriode $periode): void
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
        $this->periode = $periode->load('timAuditors');

        $this->ketua_id      = $periode->ketuaTim()->value('auditors.id');
        $this->sekretaris_id = $periode->sekretarisTim()->value('auditors.id');
        $this->anggota       = $periode->anggotaTim()->pluck('auditors.id')->map(fn ($v) => (string) $v)->toArray();
        $this->sk_no         = $periode->sk_no ?? '';
        $this->sk_tanggal    = $periode->sk_tanggal?->format('Y-m-d');
    }

    public function save()
    {
        abort_unless(auth()->user()->can('ami.view'), 403);

        $this->validate([
            'ketua_id'      => 'required|exists:auditors,id',
            'sekretaris_id' => 'nullable|exists:auditors,id',
            'anggota'       => 'array|min:1',
            'anggota.*'     => 'exists:auditors,id',
            'sk_no'         => 'nullable|string|max:100',
            'sk_tanggal'    => 'nullable|date',
        ], [
            'ketua_id.required' => 'Ketua tim wajib dipilih.',
            'anggota.min'       => 'Minimal satu anggota tim.',
        ]);

        // Satu auditor satu peran: Ketua & Sekretaris tidak boleh merangkap/duplikat.
        $anggota = array_map('intval', $this->anggota);
        if ($this->sekretaris_id && (int) $this->sekretaris_id === (int) $this->ketua_id) {
            $this->addError('sekretaris_id', 'Sekretaris tidak boleh sama dengan Ketua.');
            return;
        }
        $anggota = array_values(array_diff($anggota, array_filter([(int) $this->ketua_id, (int) $this->sekretaris_id])));

        $this->periode->syncTim(
            [(int) $this->ketua_id],
            $this->sekretaris_id ? [(int) $this->sekretaris_id] : [],
            $anggota
        );
        $this->periode->update([
            'sk_no'      => $this->sk_no ?: null,
            'sk_tanggal' => $this->sk_tanggal ?: null,
        ]);

        session()->flash('success', 'Tim auditor periode tersimpan.');
        return redirect()->route('ami.periode.index');
    }

    public function render(): \Illuminate\View\View
    {
        $auditors = Auditor::with('user.unitKerja')->where('aktif', true)
            ->get()
            ->sortBy(fn ($a) => $a->user?->nama_lengkap ?? '')
            ->values();

        return view('livewire.ami.periode.tim', compact('auditors'));
    }
}
