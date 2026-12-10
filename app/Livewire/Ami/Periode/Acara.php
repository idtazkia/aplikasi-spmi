<?php

namespace App\Livewire\Ami\Periode;

use App\Models\AmiPeriode;
use App\Models\AmiTemuan;
use App\Models\User;
use App\Services\DocumentService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Acara extends Component
{
    use WithFileUploads;

    public AmiPeriode $periode;
    public string $mode = 'opening';   // opening | closing

    public ?string $tanggal = null;
    public string $agenda = '';        // pembukaan
    public string $kesimpulan = '';    // penutupan
    public string $notulen = '';
    public array $peserta = [];
    public array $fotoUploads = [];

    public function mount(AmiPeriode $periode, string $mode = 'opening'): void
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
        abort_unless(in_array($mode, ['opening', 'closing'], true), 404);
        $this->periode = $periode->load('timAuditors.user', 'tahunAkademik');
        $this->mode = $mode;

        if ($mode === 'opening') {
            $this->tanggal   = $periode->opening_tanggal?->format('Y-m-d') ?? ($periode->tanggal_mulai?->format('Y-m-d'));
            $this->agenda    = $periode->opening_agenda ?? '';
            $this->notulen   = $periode->opening_notulen ?? '';
            $this->peserta   = $this->muatPeserta($periode->opening_peserta);
        } else {
            $this->tanggal    = $periode->closing_tanggal?->format('Y-m-d') ?? ($periode->tanggal_selesai?->format('Y-m-d'));
            $this->kesimpulan = $periode->closing_kesimpulan ?? '';
            $this->notulen    = $periode->closing_notulen ?? '';
            $this->peserta    = $this->muatPeserta($periode->closing_peserta);
        }
    }

    /** Muat peserta tersimpan; bila kosong, sarankan tim auditor periode. */
    protected function muatPeserta(?array $tersimpan): array
    {
        if (! empty($tersimpan)) {
            return collect($tersimpan)->map(function ($p) {
                if (empty($p['user_id']) && ! empty($p['nama'])) {
                    $p['user_id'] = User::where('nama_lengkap', $p['nama'])->value('id');
                }
                return $p;
            })->all();
        }
        // Prefill: tim auditor periode.
        return $this->periode->timAuditors->filter(fn ($a) => $a->user)->map(fn ($a) => [
            'user_id' => $a->user->id,
            'nama'    => $a->user->nama_lengkap,
            'jabatan' => ucfirst($a->pivot->peran ?? 'anggota') . ' Auditor',
            'pihak'   => 'auditor',
        ])->values()->all();
    }

    public function addPeserta(): void
    {
        $this->peserta[] = ['user_id' => null, 'nama' => '', 'jabatan' => '', 'pihak' => 'auditi'];
    }

    public function removePeserta(int $idx): void
    {
        unset($this->peserta[$idx]);
        $this->peserta = array_values($this->peserta);
    }

    public function updatedFotoUploads(): void
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
        $files = array_filter(is_array($this->fotoUploads) ? $this->fotoUploads : [$this->fotoUploads]);
        if (empty($files)) return;
        $this->validate(['fotoUploads.*' => 'image|max:10240'], [], ['fotoUploads.*' => 'foto']);
        $service = app(DocumentService::class);
        foreach ($files as $foto) {
            $service->upload($foto, [
                'nama'   => 'Dokumentasi ' . ($this->mode === 'opening' ? 'Pembukaan' : 'Penutupan') . ' AMI - ' . $this->periode->nama,
                'tipe'   => 'dokumentasi_ami_periode',
                'status' => 'approved',
            ], $this->periode);
        }
        $this->fotoUploads = [];
        session()->flash('success', count($files) . ' foto diunggah.');
    }

    public function deleteFoto(int $documentId): void
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
        \App\Models\Document::where('id', $documentId)
            ->where('kategori_type', AmiPeriode::class)->where('kategori_id', $this->periode->id)
            ->where('tipe', 'dokumentasi_ami_periode')->firstOrFail()->delete();
        session()->flash('success', 'Foto dihapus.');
    }

    public function simpan()
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
        $this->validate([
            'tanggal' => 'required|date',
            'notulen' => 'nullable|string',
        ]);
        $this->notulen = \App\Support\RichText::clean($this->notulen);

        $peserta = collect($this->peserta)->filter(fn ($p) => ! empty($p['user_id']))
            ->map(function ($p) {
                $user = User::find($p['user_id']);
                return [
                    'user_id' => (int) $p['user_id'],
                    'nama'    => $user?->nama_lengkap ?? ($p['nama'] ?? ''),
                    'jabatan' => $p['jabatan'] ?? '',
                    'pihak'   => $p['pihak'] ?? 'auditi',
                ];
            })->values()->all();

        if ($this->mode === 'opening') {
            $this->periode->update([
                'opening_tanggal' => $this->tanggal,
                'opening_agenda'  => $this->agenda ?: null,
                'opening_notulen' => $this->notulen ?: null,
                'opening_peserta' => $peserta,
                'opening_at'      => $this->periode->opening_at ?? now(),
                'status'          => in_array($this->periode->status, ['draft'], true) ? 'aktif' : $this->periode->status,
            ]);
            session()->flash('success', 'Pembukaan periode AMI disimpan. Periode kini AKTIF.');
        } else {
            $this->periode->update([
                'closing_tanggal'    => $this->tanggal,
                'closing_kesimpulan' => $this->kesimpulan ?: null,
                'closing_notulen'    => $this->notulen ?: null,
                'closing_peserta'    => $peserta,
                'closing_at'         => $this->periode->closing_at ?? now(),
                'status'             => in_array($this->periode->status, ['aktif'], true) ? 'selesai' : $this->periode->status,
            ]);
            session()->flash('success', 'Penutupan periode AMI disimpan. Periode kini SELESAI.');
        }

        return redirect()->route('ami.periode.index');
    }

    public function render(): \Illuminate\View\View
    {
        $daftarUser = User::orderBy('nama_lengkap')->get(['id', 'nama_lengkap']);
        $fotos = $this->periode->dokumentasiFotos()->get();

        // Rekap untuk penutupan.
        $rekap = null;
        if ($this->mode === 'closing') {
            $temuan = AmiTemuan::whereHas('jadwal', fn ($q) => $q->where('ami_periode_id', $this->periode->id))->get();
            $rekap = [
                'jadwal'       => $this->periode->jadwals()->count(),
                'jadwal_selesai' => $this->periode->jadwals()->where('status', 'selesai')->count(),
                'temuan_total' => $temuan->count(),
                'temuan_open'  => $temuan->where('status_tindak_lanjut', '!=', 'closed')->count(),
                'per_kategori' => [
                    'kts_major' => $temuan->where('kategori', 'kts_major')->count(),
                    'kts_minor' => $temuan->where('kategori', 'kts_minor')->count(),
                    'observasi' => $temuan->where('kategori', 'observasi')->count(),
                    'aoc'       => $temuan->where('kategori', 'aoc')->count(),
                    'ofi'       => $temuan->where('kategori', 'ofi')->count(),
                ],
            ];
        }

        return view('livewire.ami.periode.acara', compact('daftarUser', 'fotos', 'rekap'));
    }
}
