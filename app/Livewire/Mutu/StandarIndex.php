<?php

namespace App\Livewire\Mutu;

use App\Models\StandarMutu;
use App\Models\UnitKerja;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class StandarIndex extends Component
{
    public string $activeKategori = 'sn_dikti'; // sn_dikti|tambahan_pt|unit_kerja
    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('standar_mutu.view'), 403);
    }

    public bool $showCreateModal = false;
    public ?int $editingId       = null;
    public string $newKode        = '';
    public string $newNama        = '';
    public string $newKelompok    = 'lainnya';
    public string $newPernyataan  = '';
    public ?int   $newUnitKerjaId = null;
    public array  $newPicPenetapan   = []; // unit id[] — perumus/penetap standar
    public array  $newPicPelaksanaan = []; // unit id[] — yang wajib mencapai standar (penggerak MONEV & auditi AMI)

    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;
    public string $deletingName  = '';

    public array $kelompokOptions = [
        'pendidikan'       => 'Pendidikan',
        'penelitian'       => 'Penelitian',
        'pkm'              => 'PkM',
        'tata_pamong'      => 'Tata Pamong',
        'sdm'              => 'SDM',
        'keuangan_sarpras' => 'Keuangan & Sarpras',
        'sistem_informasi' => 'Sistem Informasi',
        'mahasiswa'        => 'Mahasiswa',
        'kerjasama'        => 'Kerjasama',
        'lainnya'          => 'Lainnya',
    ];

    public function setKategori(string $k): void
    {
        $this->activeKategori = $k;
    }

    public function openCreate(): void
    {
        abort_unless(auth()->user()->canManageStandarKategori($this->activeKategori), 403);
        $this->resetValidation();
        $this->reset(['editingId', 'newKode', 'newNama', 'newPernyataan', 'newPicPenetapan', 'newPicPelaksanaan']);
        $this->newKelompok = $this->activeKategori === 'sn_dikti' ? 'pendidikan' : 'lainnya';
        $this->newUnitKerjaId = auth()->user()->activeUnitId();
        $this->showCreateModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();
        $s = StandarMutu::with(['picPenetapan', 'picPelaksanaan'])->findOrFail($id);
        abort_unless(auth()->user()->canManageStandar($s), 403);
        $this->editingId         = $id;
        $this->newKode           = $s->kode ?? '';
        $this->newNama           = $s->nama;
        $this->newKelompok       = $s->kelompok;
        $this->newPernyataan     = $s->pernyataan_standar ?? '';
        $this->newUnitKerjaId    = $s->unit_kerja_id;
        $this->newPicPenetapan   = $s->picPenetapan->pluck('id')->map(fn($v) => (string) $v)->toArray();
        $this->newPicPelaksanaan = $s->picPelaksanaan->pluck('id')->map(fn($v) => (string) $v)->toArray();
        $this->showCreateModal = true;
    }

    public function save(): void
    {
        $u = auth()->user();
        if ($this->editingId) {
            abort_unless($u->canManageStandar(StandarMutu::findOrFail($this->editingId)), 403);
        } else {
            abort_unless($u->canManageStandarKategori($this->activeKategori), 403);
        }

        $this->validate([
            'newKode'        => 'nullable|string|max:50|unique:standar_mutus,kode,' . ($this->editingId ?? 'NULL'),
            'newNama'        => 'required|string|max:255',
            'newKelompok'    => 'required|in:' . implode(',', array_keys($this->kelompokOptions)),
            'newPernyataan'  => 'nullable|string|max:5000',
            'newUnitKerjaId'      => 'required|exists:unit_kerjas,id',
            'newPicPenetapan'     => 'array',
            'newPicPenetapan.*'   => 'exists:unit_kerjas,id',
            'newPicPelaksanaan'   => 'array',
            'newPicPelaksanaan.*' => 'exists:unit_kerjas,id',
        ], [
            'newNama.required'         => 'Nama standar wajib diisi.',
            'newUnitKerjaId.required'  => 'Unit kerja wajib dipilih.',
        ]);

        // Pengelola non-institusi selalu menambah standar atas nama unit KONTEKS AKTIF-nya.
        $unitKerjaId = $u->isInstitutionalStandarManager() ? $this->newUnitKerjaId : $u->activeUnitId();

        $data = [
            'kategori'           => $this->activeKategori,
            'kelompok'           => $this->newKelompok,
            'kode'               => $this->newKode ?: null,
            'nama'               => $this->newNama,
            'pernyataan_standar' => $this->newPernyataan ?: null,
            'unit_kerja_id'      => $unitKerjaId,
            // Backward-compat: pic_unit_id tunggal = PIC Pelaksanaan pertama (sumber kebenaran kini pivot).
            'pic_unit_id'        => $this->newPicPelaksanaan[0] ?? null,
        ];

        if ($this->editingId) {
            $standar = StandarMutu::findOrFail($this->editingId);
            $standar->update($data);
            session()->flash('success', "Standar \"{$this->newNama}\" berhasil diperbarui.");
        } else {
            $data['created_by'] = auth()->id();
            $data['urutan'] = (StandarMutu::where('kategori', $this->activeKategori)->max('urutan') ?? 0) + 1;
            $standar = StandarMutu::create($data);
            session()->flash('success', "Standar \"{$this->newNama}\" berhasil ditambahkan.");
        }

        $standar->syncPics($this->newPicPenetapan, $this->newPicPelaksanaan);

        $this->showCreateModal = false;
        $this->reset(['editingId', 'newKode', 'newNama', 'newPernyataan', 'newPicPenetapan', 'newPicPelaksanaan']);
    }

    public function confirmDelete(int $id): void
    {
        $s = StandarMutu::findOrFail($id);
        abort_unless(auth()->user()->canManageStandar($s), 403);
        $this->deletingId   = $id;
        $this->deletingName = $s->nama;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $s = StandarMutu::findOrFail($this->deletingId);
            abort_unless(auth()->user()->canManageStandar($s), 403);
            $s->delete();
            session()->flash('success', "Standar \"{$this->deletingName}\" berhasil dihapus.");
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render(): \Illuminate\View\View
    {
        $u = auth()->user();
        $standars = StandarMutu::with(['unitKerja', 'picUnit', 'picPenetapan', 'picPelaksanaan'])
            ->withCount(['pernyataans', 'indikators', 'dokumenReferensis'])
            ->where('kategori', $this->activeKategori)
            // Kategori "unit_kerja": non-institusi hanya melihat standar unit konteks aktifnya (+ turunannya).
            ->when($this->activeKategori === 'unit_kerja' && ! $u->isInstitutionalManager(), function ($q) use ($u) {
                $q->whereIn('unit_kerja_id', $u->accessibleUnitIds() ?? [-1]);
            })
            ->when($this->search, fn($q) => $q->where(function ($qq) {
                $qq->where('nama', 'like', "%{$this->search}%")
                   ->orWhere('kode', 'like', "%{$this->search}%");
            }))
            ->orderBy('kelompok')->orderBy('urutan')
            ->get()
            ->groupBy('kelompok');

        $stats = [
            'sn_dikti'    => StandarMutu::where('kategori', 'sn_dikti')->count(),
            'tambahan_pt' => StandarMutu::where('kategori', 'tambahan_pt')->count(),
            'unit_kerja'  => StandarMutu::where('kategori', 'unit_kerja')->count(),
        ];

        // $unitKerjas = daftar penuh (dipakai untuk PIC penanggung jawab — boleh unit lain).
        $unitKerjas = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();
        // $ownerUnitKerjas = dibatasi ke lingkup pengguna (untuk "Unit Kerja Pengelola"/pemilik standar).
        $ownerUnitKerjas = auth()->user()->isInstitutionalManager()
            ? $unitKerjas
            : $unitKerjas->whereIn('id', array_map('intval', auth()->user()->accessibleUnitIds() ?? []))->values();

        return view('livewire.mutu.standar-index', compact(
            'standars', 'stats', 'unitKerjas', 'ownerUnitKerjas'
        ));
    }
}
