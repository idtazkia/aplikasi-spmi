<?php

namespace App\Livewire\Ami\Pelaksanaan;

use App\Models\AmiJadwal;
use App\Models\AmiVisitLog;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class VisitForm extends Component
{
    public AmiJadwal $jadwal;
    public ?int $editingVisitId = null;

    public string  $visitJenis   = 'opening';
    public ?string $visitTanggal = null;
    public string  $visitNotulen = '';
    public array   $visitPeserta = [];

    public function mount(AmiJadwal $jadwal, ?int $visit = null, ?string $jenis = null): void
    {
        abort_unless(auth()->user()->canConductAmi($jadwal), 403);
        $this->jadwal = $jadwal->load(['periode', 'auditiUnit', 'auditors.user']);

        if ($visit) {
            $v = AmiVisitLog::findOrFail($visit);
            // Pastikan visit ini milik jadwal yang sesuai
            abort_unless($v->ami_jadwal_id === $jadwal->id, 404);

            $this->editingVisitId = $v->id;
            $this->visitJenis     = $v->jenis;
            $this->visitTanggal   = $v->tanggal_jam?->format('Y-m-d\TH:i');
            $this->visitNotulen   = $v->notulen ?? '';
            // Backfill user_id untuk catatan lama yang hanya menyimpan nama (agar dropdown terpilih).
            $this->visitPeserta   = collect($v->peserta ?? [])->map(function ($p) {
                if (empty($p['user_id']) && ! empty($p['nama'])) {
                    $p['user_id'] = \App\Models\User::where('nama_lengkap', $p['nama'])->value('id');
                }
                return $p;
            })->all();
        } else {
            $queryJenis = $jenis ?? request('jenis');
            $allowed = ['opening', 'audit_visit', 'closing'];
            $this->visitJenis   = in_array($queryJenis, $allowed, true) ? $queryJenis : 'opening';
            $this->visitTanggal = now()->format('Y-m-d\TH:i');
            $this->visitPeserta = $this->prefillPeserta();
        }
    }

    /**
     * Saran awal peserta daftar hadir: tim auditor jadwal (pihak Auditor) + pimpinan unit auditi (pihak Auditi).
     * Pengguna tetap bisa menyunting, menghapus, atau menambah.
     */
    protected function prefillPeserta(): array
    {
        $peserta = [];

        foreach ($this->jadwal->auditors as $a) {
            if (! $a->user) continue;
            $peserta[] = [
                'user_id' => $a->user->id,
                'nama'    => $a->user->nama_lengkap,
                'jabatan' => ($a->pivot->role ?? null) === 'lead' ? 'Ketua Auditor' : 'Anggota Auditor',
                'pihak'   => 'auditor',
            ];
        }

        $pimpinan = $this->jadwal->auditiUnit?->pimpinan();
        if ($pimpinan) {
            $peserta[] = [
                'user_id' => $pimpinan->id,
                'nama'    => $pimpinan->nama_lengkap,
                'jabatan' => 'Pimpinan ' . ($this->jadwal->auditiUnit?->nama_unit ?? 'Unit Auditi'),
                'pihak'   => 'auditi',
            ];
        }

        return $peserta;
    }

    public function addPeserta(): void
    {
        $this->visitPeserta[] = ['user_id' => null, 'nama' => '', 'jabatan' => '', 'pihak' => 'auditi'];
    }

    public function removePeserta(int $idx): void
    {
        unset($this->visitPeserta[$idx]);
        $this->visitPeserta = array_values($this->visitPeserta);
    }

    public function save(string $notulenContent = '')
    {
        abort_unless(auth()->user()->canConductAmi($this->jadwal), 403);
        $this->visitNotulen = \App\Support\RichText::clean($notulenContent);

        $this->validate([
            'visitJenis'   => 'required|in:opening,audit_visit,closing',
            'visitTanggal' => 'required|date',
            'visitNotulen' => 'nullable|string',
        ]);

        $data = [
            'ami_jadwal_id' => $this->jadwal->id,
            'jenis'         => $this->visitJenis,
            'tanggal_jam'   => $this->visitTanggal,
            'notulen'       => $this->visitNotulen ?: null,
            'peserta'       => collect($this->visitPeserta)
                ->filter(fn ($p) => ! empty($p['user_id']))
                ->map(function ($p) {
                    $user = \App\Models\User::find($p['user_id']);
                    return [
                        'user_id' => (int) $p['user_id'],
                        'nama'    => $user?->nama_lengkap ?? ($p['nama'] ?? ''),
                        'jabatan' => $p['jabatan'] ?? '',
                        'pihak'   => $p['pihak'] ?? 'auditi',
                    ];
                })->values()->all(),
            'dicatat_oleh'  => auth()->id(),
        ];

        if ($this->editingVisitId) {
            AmiVisitLog::findOrFail($this->editingVisitId)->update($data);
            session()->flash('success', 'Catatan visit diperbarui.');
        } else {
            AmiVisitLog::create($data);
            session()->flash('success', 'Catatan visit ditambahkan.');
        }

        // Tab tujuan: opening atau closing (audit_visit tidak punya tab khusus, default ke opening)
        $tab = in_array($this->visitJenis, ['opening', 'closing'], true) ? $this->visitJenis : 'opening';

        return redirect()->route('ami.pelaksanaan.show', ['jadwal' => $this->jadwal->id, 'tab' => $tab]);
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.ami.pelaksanaan.visit-form', [
            'daftarUser' => \App\Models\User::orderBy('nama_lengkap')->get(['id', 'nama_lengkap']),
        ]);
    }
}
