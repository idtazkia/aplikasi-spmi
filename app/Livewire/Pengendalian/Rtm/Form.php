<?php

namespace App\Livewire\Pengendalian\Rtm;

use App\Models\Document;
use App\Models\Rtm;
use App\Models\TahunAkademik;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\DocumentService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Form extends Component
{
    use WithFileUploads;

    public ?Rtm $rtm = null;

    // Surat/Nota Dinas undangan RTM — hanya tersedia saat edit (RTM sudah punya id).
    public array $nota_files = [];

    public ?int    $tahun_akademik_id = null;
    public ?int    $unit_kerja_id     = null;
    public string  $nama              = '';
    public ?string $tanggal           = null;
    public ?string $tanggal_selesai   = null; // kosong = acara 1 hari
    public ?string $jam_mulai         = null;
    public ?string $jam_selesai       = null;
    public string  $tempat            = '';
    public string  $deskripsi         = '';
    public ?int    $pemimpin_rapat_id = null;
    public string  $status            = 'rencana';
    public array   $agenda            = [];

    // Hari TAMBAHAN di luar tanggal utama — [{tanggal, jam_mulai, jam_selesai}, ...], diisi
    // satu-satu lewat drawer "+ Tambah Hari" (bukan auto-generate dari rentang tanggal, krn
    // rangkaian acara boleh ada jeda hari yg tak ada rapatnya). Kosong = RTM 1 hari.
    public array $jadwal_harian = [];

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
            $this->tanggal_selesai   = $this->rtm->tanggal_selesai?->format('Y-m-d');
            $this->jam_mulai         = $this->rtm->jam_mulai;
            $this->jam_selesai       = $this->rtm->jam_selesai;
            $this->tempat            = $this->rtm->tempat ?? '';
            $this->deskripsi         = $this->rtm->deskripsi ?? '';
            $this->pemimpin_rapat_id = $this->rtm->pemimpin_rapat_id;
            $this->status            = $this->rtm->status;
            $this->agenda            = $this->rtm->agenda ?? [];
            // Data lama (sebelum "hari tambahan" dipilih satu-satu) bisa punya entri jadwal_harian
            // yg tanggalnya SAMA dgn tanggal utama (dulu di-auto-generate dari rentang tanggal) —
            // buang di sini biar tak tampil duplikat/redundan dgn field Tanggal di atas.
            $this->jadwal_harian = collect($this->rtm->jadwal_harian ?? [])
                ->reject(fn ($h) => ($h['tanggal'] ?? null) === $this->tanggal)
                ->values()->all();
        } else {
            // Institusi boleh pilih jenjang mana pun (default Universitas); unit lain otomatis unitnya sendiri.
            $this->unit_kerja_id = $user->isInstitutionalManager() ? null : $user->unit_kerja_id;
            abort_unless($user->canManageRtmUnit($this->unit_kerja_id), 403);
            $this->tahun_akademik_id = TahunAkademik::aktif()?->id;
            $this->tanggal = now()->format('Y-m-d');
        }
    }

    // ── Drawer tambah/edit satu "hari tambahan" (di luar tanggal utama) ──
    // RTM cuma 1 hari secara default (dipakai tanggal/jam_mulai/jam_selesai di atas). Rangkaian
    // acara >1 hari BISA punya jeda (mis. tanggal 24 & 26, 25 tak ada rapat) — makanya hari
    // tambahan dipilih satu-satu lewat drawer ini, BUKAN diasumsikan tiap tanggal dlm rentang
    // tanggal..tanggal_selesai selalu ada rapatnya.

    public bool $showHariDrawer = false;
    public ?int $editingHariIdx = null; // null = tambah baru
    public ?string $hariTanggal    = null;
    public ?string $hariJamMulai   = null;
    public ?string $hariJamSelesai = null;

    public function openHariDrawer(?int $idx = null): void
    {
        $this->editingHariIdx = $idx;
        $h = $idx !== null ? ($this->jadwal_harian[$idx] ?? []) : [];
        $this->hariTanggal    = $h['tanggal'] ?? null;
        $this->hariJamMulai   = $h['jam_mulai'] ?? null;
        $this->hariJamSelesai = $h['jam_selesai'] ?? null;
        $this->resetValidation();
        $this->showHariDrawer = true;
    }

    public function saveHariDrawer(): void
    {
        $this->validate([
            'hariTanggal'    => 'required|date',
            'hariJamMulai'   => 'nullable',
            'hariJamSelesai' => 'nullable',
        ]);

        // tak boleh sama dgn tanggal utama atau hari tambahan lain (selain yg lagi diedit)
        $dupTanggalUtama = $this->tanggal && $this->hariTanggal === $this->tanggal;
        $dupHariLain = collect($this->jadwal_harian)
            ->reject(fn ($h, $i) => $i === $this->editingHariIdx)
            ->contains('tanggal', $this->hariTanggal);
        if ($dupTanggalUtama || $dupHariLain) {
            $this->addError('hariTanggal', 'Tanggal ini sudah dipakai (tanggal utama atau hari lain).');
            return;
        }

        $item = [
            'tanggal'      => $this->hariTanggal,
            'jam_mulai'    => $this->hariJamMulai ?: null,
            'jam_selesai'  => $this->hariJamSelesai ?: null,
        ];

        if ($this->editingHariIdx !== null) {
            $this->jadwal_harian[$this->editingHariIdx] = $item;
        } else {
            $this->jadwal_harian[] = $item;
        }
        // urutkan biar tampil kronologis di daftar & di dropdown tanggal agenda
        $this->jadwal_harian = collect($this->jadwal_harian)->sortBy('tanggal')->values()->all();

        $this->showHariDrawer = false;
    }

    public function removeHari(int $idx): void
    {
        unset($this->jadwal_harian[$idx]);
        $this->jadwal_harian = array_values($this->jadwal_harian);
    }

    /** Semua tanggal valid utk RTM ini (tanggal utama + hari tambahan), terurut — dipakai dropdown tanggal agenda. */
    public function semuaTanggalRtm(): array
    {
        return collect($this->jadwal_harian)->pluck('tanggal')
            ->push($this->tanggal)
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    public function removeAgenda(int $idx): void
    {
        unset($this->agenda[$idx]);
        $this->agenda = array_values($this->agenda);
    }

    // ── Drawer isi/edit satu butir agenda (list tetap ringkas, form lengkap di drawer) ──

    public bool $showAgendaDrawer = false;
    public ?int $editingAgendaIdx = null; // null = tambah baru; angka = edit butir ke-N
    public string $agendaTopik      = '';
    public string $agendaPresenter  = '';
    // Bantuan isi cepat Presenter dari akun SPMI — hasil pilihannya cuma menyalin nama ke
    // agendaPresenter (teks bebas), jadi presenter pihak luar tetap bisa diketik manual/diedit.
    public ?int $agendaPresenterUserId = null;
    public ?string $agendaTanggal   = null;
    public ?int $agendaDurasi       = 30;

    public function updatedAgendaPresenterUserId(): void
    {
        if ($this->agendaPresenterUserId) {
            $this->agendaPresenter = User::find($this->agendaPresenterUserId)?->nama_lengkap ?? $this->agendaPresenter;
        }
    }

    public function openAgendaDrawer(?int $idx = null): void
    {
        $this->editingAgendaIdx = $idx;
        $a = $idx !== null ? ($this->agenda[$idx] ?? []) : [];
        $this->agendaTopik     = $a['topik'] ?? '';
        $this->agendaPresenter = $a['presenter'] ?? '';
        $this->agendaPresenterUserId = null; // agenda cuma simpan nama teks, bukan relasi user
        $this->agendaTanggal   = $a['tanggal'] ?? $this->tanggal;
        $this->agendaDurasi    = $a['durasi_menit'] ?? 30;
        $this->resetValidation();
        $this->showAgendaDrawer = true;
    }

    public function saveAgendaDrawer(): void
    {
        $this->validate([
            'agendaTopik'     => 'required|string|max:500',
            'agendaPresenter' => 'nullable|string|max:255',
            'agendaTanggal'   => 'nullable|date',
            'agendaDurasi'    => 'nullable|integer|min:5|max:480',
        ]);

        $existing = $this->editingAgendaIdx !== null ? ($this->agenda[$this->editingAgendaIdx] ?? []) : [];
        $item = [
            'id'           => $existing['id'] ?? (string) \Illuminate\Support\Str::uuid(),
            'nomor'        => $existing['nomor'] ?? (count($this->agenda) + 1),
            'topik'        => $this->agendaTopik,
            'presenter'    => $this->agendaPresenter,
            'durasi_menit' => $this->agendaDurasi ?: 30,
            // Kosong = ikut tanggal mulai RTM; diisi kalau butir ini jatuh di hari lain
            // dalam rentang tanggal_selesai (rangkaian acara >1 hari).
            'tanggal'      => $this->agendaTanggal ?: $this->tanggal,
        ];

        if ($this->editingAgendaIdx !== null) {
            $this->agenda[$this->editingAgendaIdx] = $item;
        } else {
            $this->agenda[] = $item;
        }

        $this->showAgendaDrawer = false;
    }

    // ── Surat/Nota Dinas undangan RTM (hanya saat edit) ──

    public function saveNotaDinas(DocumentService $service): void
    {
        abort_unless($this->rtm && auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $this->validate([
            'nota_files'   => 'required|array|min:1',
            'nota_files.*' => 'file|max:25600|mimes:pdf,doc,docx',
        ], [], ['nota_files.*' => 'surat/nota dinas']);

        foreach ($this->nota_files as $file) {
            $service->upload($file, [
                'nama'          => 'Nota Dinas RTM - ' . pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                'tipe'          => 'nota_dinas_rtm',
                'unit_kerja_id' => $this->rtm->unit_kerja_id,
                'status'        => 'approved',
            ], $this->rtm);
        }

        $this->reset('nota_files');
        session()->flash('success', 'Surat/nota dinas diunggah.');
    }

    public function deleteNotaDinas(int $docId): void
    {
        abort_unless($this->rtm && auth()->user()->canManageRtmUnit($this->rtm->unit_kerja_id), 403);
        $doc = Document::where('id', $docId)
            ->where('kategori_type', Rtm::class)
            ->where('kategori_id', $this->rtm->id)
            ->where('tipe', 'nota_dinas_rtm')
            ->firstOrFail();
        \Storage::disk('public')->delete($doc->file_path);
        $doc->delete();
        session()->flash('success', 'Surat/nota dinas dihapus.');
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
            'agenda.*.tanggal'  => 'nullable|date',
            'jadwal_harian.*.tanggal'     => 'required|date',
            'jadwal_harian.*.jam_mulai'   => 'nullable',
            'jadwal_harian.*.jam_selesai' => 'nullable',
        ]);

        // tanggal_selesai bukan input manual — hitung otomatis dari tanggal utama + hari
        // tambahan (rangkaian acara boleh punya jeda, jadi ini BUKAN sekadar tanggal+N hari).
        $semuaTanggal = $this->semuaTanggalRtm();
        $this->tanggal_selesai = count($semuaTanggal) > 1 ? end($semuaTanggal) : null;

        // Non-institusi tak boleh memindah RTM ke luar lingkupnya lewat manipulasi form.
        if (! $user->isInstitutionalManager()) {
            $this->unit_kerja_id = $user->unit_kerja_id;
        }

        $data = [
            'tahun_akademik_id' => $this->tahun_akademik_id,
            'unit_kerja_id'     => $this->unit_kerja_id,
            'nama'              => $this->nama,
            'tanggal'           => $this->tanggal,
            'tanggal_selesai'   => $this->tanggal_selesai,
            'jam_mulai'         => $this->jam_mulai ?: null,
            'jam_selesai'       => $this->jam_selesai ?: null,
            'jadwal_harian'     => $this->jadwal_harian ?: null,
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
