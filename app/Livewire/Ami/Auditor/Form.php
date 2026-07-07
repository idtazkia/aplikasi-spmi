<?php

namespace App\Livewire\Ami\Auditor;

use App\Models\Auditor;
use App\Models\User;
use App\Services\DocumentService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Form extends Component
{
    use WithFileUploads;

    public ?Auditor $auditor = null;
    public array $sertifikat_files = [];   // unggah sertifikat (bisa banyak)

    public ?int    $user_id                 = null;
    public string  $nip                     = '';
    public string  $status                  = 'member';
    public string  $kualifikasi             = '';
    public ?string $tanggal_sertifikasi     = null;
    public ?string $masa_berlaku_sertifikat = null;
    public string  $catatan                 = '';
    public bool    $aktif                   = true;
    public array   $bidang_kompetensi       = [];

    public function mount(?Auditor $auditor = null): void
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
        if ($auditor) {
            $this->auditor = $auditor;
            $this->user_id                 = $this->auditor->user_id;
            $this->nip                     = $this->auditor->nip ?? '';
            $this->status                  = $this->auditor->status;
            $this->kualifikasi             = $this->auditor->kualifikasi ?? '';
            $this->tanggal_sertifikasi     = $this->auditor->tanggal_sertifikasi?->format('Y-m-d');
            $this->masa_berlaku_sertifikat = $this->auditor->masa_berlaku_sertifikat?->format('Y-m-d');
            $this->catatan                 = $this->auditor->catatan ?? '';
            $this->aktif                   = $this->auditor->aktif;
            $this->bidang_kompetensi       = $this->auditor->bidang_kompetensi ?? [];
        }
    }

    public function addBidang(): void
    {
        $this->bidang_kompetensi[] = ['kelompok' => 'pendidikan', 'deskripsi' => ''];
    }

    public function removeBidang(int $idx): void
    {
        unset($this->bidang_kompetensi[$idx]);
        $this->bidang_kompetensi = array_values($this->bidang_kompetensi);
    }

    public function deleteSertifikat(int $docId): void
    {
        abort_unless(auth()->user()->can('ami.view') && $this->auditor, 403);
        \App\Models\Document::where('id', $docId)
            ->where('kategori_type', Auditor::class)->where('kategori_id', $this->auditor->id)
            ->where('tipe', 'sertifikat_auditor')->firstOrFail()->delete();
        session()->flash('success', 'Sertifikat dihapus.');
    }

    public function save(DocumentService $service)
    {
        abort_unless(auth()->user()->can('ami.view'), 403);
        $this->validate([
            'user_id'                 => 'required|exists:users,id|unique:auditors,user_id,' . ($this->auditor?->id ?? 'NULL'),
            'nip'                     => 'nullable|string|max:50',
            'status'                  => 'required|in:lead,member,trainee',
            'kualifikasi'             => 'nullable|string|max:50',
            'tanggal_sertifikasi'     => 'nullable|date',
            'masa_berlaku_sertifikat' => 'nullable|date|after_or_equal:tanggal_sertifikasi',
            'catatan'                 => 'nullable|string|max:1000',
            'aktif'                   => 'boolean',
            'sertifikat_files'        => 'nullable|array',
            'sertifikat_files.*'      => 'file|max:25600|mimes:pdf,png,jpg,jpeg',
        ], [
            'user_id.required' => 'User wajib dipilih.',
            'user_id.unique'   => 'User ini sudah terdaftar sebagai auditor.',
        ], ['sertifikat_files.*' => 'sertifikat']);

        $data = [
            'user_id'                 => $this->user_id,
            'nip'                     => $this->nip ?: null,
            'status'                  => $this->status,
            'kualifikasi'             => $this->kualifikasi ?: null,
            'tanggal_sertifikasi'     => $this->tanggal_sertifikasi ?: null,
            'masa_berlaku_sertifikat' => $this->masa_berlaku_sertifikat ?: null,
            'catatan'                 => $this->catatan ?: null,
            'aktif'                   => $this->aktif,
            'bidang_kompetensi'       => array_values(array_filter($this->bidang_kompetensi, fn($b) => !empty(trim($b['deskripsi'] ?? '')))),
        ];

        if ($this->auditor) {
            $this->auditor->update($data);
            session()->flash('success', 'Auditor berhasil diperbarui.');
        } else {
            $this->auditor = Auditor::create($data);
            session()->flash('success', 'Auditor berhasil ditambah.');
        }

        // Unggah berkas sertifikat (bisa lebih dari satu) → tertaut ke auditor.
        foreach ($this->sertifikat_files as $file) {
            $service->upload($file, [
                'nama'   => 'Sertifikat Auditor - ' . (User::find($this->user_id)?->nama_lengkap ?? ''),
                'tipe'   => 'sertifikat_auditor',
                'status' => 'approved',
            ], $this->auditor);
        }
        $this->sertifikat_files = [];

        // Sinkronkan hak akses "menjalankan audit" (ami.audit) pada user terkait.
        if ($user = User::find($this->user_id)) {
            $this->aktif ? $user->givePermissionTo('ami.audit') : $user->revokePermissionTo('ami.audit');
        }

        return redirect()->route('ami.auditor.index');
    }

    public function render(): \Illuminate\View\View
    {
        // Semua peran boleh masuk master auditor (termasuk pimpinan universitas/fakultas/prodi/unit).
        // Independensi audit (auditor ≠ auditee) ditegakkan per-periode berbasis unit yang diaudit
        // di Tim Auditor per Periode, bukan dengan mengeluarkan pimpinan dari master.
        $availableUsers = User::whereNotIn('id', Auditor::pluck('user_id'))
            ->when($this->auditor, fn ($q) => $q->orWhere('id', $this->user_id))
            ->orderBy('nama_lengkap')->get();

        return view('livewire.ami.auditor.form', compact('availableUsers'));
    }
}
