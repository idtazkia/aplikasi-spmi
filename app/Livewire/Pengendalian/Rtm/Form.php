<?php

namespace App\Livewire\Pengendalian\Rtm;

use App\Models\Rtm;
use App\Models\TahunAkademik;
use App\Models\UnitKerja;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public ?Rtm $rtm = null;

    public ?int    $tahun_akademik_id = null;
    public ?int    $unit_kerja_id     = null;
    public string  $nama              = '';
    public ?string $tanggal           = null;
    public ?string $jam_mulai         = null;
    public ?string $jam_selesai       = null;
    public string  $tempat            = '';
    public string  $deskripsi         = '';
    public ?int    $pemimpin_rapat_id = null;
    public string  $status            = 'rencana';
    public array   $agenda            = [];

    public function mount(?Rtm $rtm = null): void
    {
        $user = auth()->user();

        if ($rtm) {
            abort_unless($user->canManageRtmUnit($rtm->unit_kerja_id), 403);
            $this->rtm = $rtm;
            $this->tahun_akademik_id = $this->rtm->tahun_akademik_id;
            $this->unit_kerja_id     = $this->rtm->unit_kerja_id;
            $this->nama              = $this->rtm->nama;
            $this->tanggal           = $this->rtm->tanggal?->format('Y-m-d');
            $this->jam_mulai         = $this->rtm->jam_mulai;
            $this->jam_selesai       = $this->rtm->jam_selesai;
            $this->tempat            = $this->rtm->tempat ?? '';
            $this->deskripsi         = $this->rtm->deskripsi ?? '';
            $this->pemimpin_rapat_id = $this->rtm->pemimpin_rapat_id;
            $this->status            = $this->rtm->status;
            $this->agenda            = $this->rtm->agenda ?? [];
        } else {
            // Institusi boleh pilih jenjang mana pun (default Universitas); unit lain otomatis unitnya sendiri.
            $this->unit_kerja_id = $user->isInstitutionalManager() ? null : $user->unit_kerja_id;
            abort_unless($user->canManageRtmUnit($this->unit_kerja_id), 403);
            $this->tahun_akademik_id = TahunAkademik::aktif()?->id;
            $this->tanggal = now()->format('Y-m-d');
        }
    }

    public function addAgenda(): void
    {
        $this->agenda[] = [
            'nomor'        => count($this->agenda) + 1,
            'topik'        => '',
            'durasi_menit' => 30,
            'presenter'    => '',
        ];
    }

    public function removeAgenda(int $idx): void
    {
        unset($this->agenda[$idx]);
        $this->agenda = array_values($this->agenda);
    }

    public function save()
    {
        $user = auth()->user();
        abort_unless($user->canManageRtmUnit($this->unit_kerja_id), 403);
        if ($this->rtm) {
            abort_unless($user->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        }

        $this->validate([
            'tahun_akademik_id' => 'required|exists:tahun_akademiks,id',
            'unit_kerja_id'     => 'nullable|exists:unit_kerjas,id',
            'nama'              => 'required|string|max:255',
            'tanggal'           => 'required|date',
            'jam_mulai'         => 'nullable',
            'jam_selesai'       => 'nullable',
            'tempat'            => 'nullable|string|max:255',
            'deskripsi'         => 'nullable|string|max:2000',
            'pemimpin_rapat_id' => 'nullable|exists:users,id',
            'status'            => 'required|in:rencana,terlaksana,tindak_lanjut,selesai',
        ]);

        // Non-institusi tak boleh memindah RTM ke luar lingkupnya lewat manipulasi form.
        if (! $user->isInstitutionalManager()) {
            $this->unit_kerja_id = $user->unit_kerja_id;
        }

        $data = [
            'tahun_akademik_id' => $this->tahun_akademik_id,
            'unit_kerja_id'     => $this->unit_kerja_id,
            'nama'              => $this->nama,
            'tanggal'           => $this->tanggal,
            'jam_mulai'         => $this->jam_mulai ?: null,
            'jam_selesai'       => $this->jam_selesai ?: null,
            'tempat'            => $this->tempat ?: null,
            'deskripsi'         => $this->deskripsi ?: null,
            'pemimpin_rapat_id' => $this->pemimpin_rapat_id,
            'status'            => $this->status,
            'agenda'            => array_values(array_filter($this->agenda, fn($a) => !empty(trim($a['topik'] ?? '')))),
        ];

        if ($this->rtm) {
            $this->rtm->update($data);
            $rtm = $this->rtm;
        } else {
            $data['created_by'] = auth()->id();
            $rtm = Rtm::create($data);
        }

        session()->flash('success', $this->rtm ? 'RTM diperbarui.' : 'RTM dibuat.');
        return redirect()->route('pengendalian.rtm.show', $rtm);
    }

    public function render(): \Illuminate\View\View
    {
        $tahunAkademiks = TahunAkademik::orderByDesc('tahun_mulai')->orderBy('semester')->get();
        $users = User::orderBy('nama_lengkap')->get();

        $user = auth()->user();
        $isInstitutional = $user->isInstitutionalManager();
        $unitKerjas = $isInstitutional
            ? UnitKerja::where('is_active', true)->orderBy('nama_unit')->get()
            : collect();

        return view('livewire.pengendalian.rtm.form', compact('tahunAkademiks', 'users', 'unitKerjas', 'isInstitutional'));
    }
}
