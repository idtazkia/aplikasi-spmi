<?php

namespace App\Livewire\Akreditasi\Institusi;

use App\Models\InstitusiProfil;
use App\Services\DocumentService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Profil extends Component
{
    use WithFileUploads;

    public InstitusiProfil $profil;

    public string $nama_resmi = '';
    public ?string $nama_singkat = '';
    public ?string $kode_pt = '';
    public ?string $npsn = '';
    public ?string $badan_penyelenggara = '';
    public ?string $alamat = '';
    public ?string $kota = '';
    public ?string $provinsi = '';
    public ?string $kode_pos = '';
    public ?string $telepon = '';
    public ?string $email = '';
    public ?string $website = '';
    public ?string $nama_pimpinan = '';
    public ?string $jabatan_pimpinan = 'Rektor';
    public ?string $tahun_berdiri = '';
    public ?string $no_sk_pendirian = '';
    public ?string $tanggal_sk_pendirian = null;
    public ?string $catatan = '';
    public $logo_file = null;
    public bool $standar_mutu_publik = false; // tampilkan katalog standar mutu ke /dokumen-publik

    public function mount(): void
    {
        abort_unless(auth()->user()->can('akreditasi.view'), 403);
        $this->profil = InstitusiProfil::current()->load('logoDocument');
        foreach (['nama_resmi', 'nama_singkat', 'kode_pt', 'npsn', 'badan_penyelenggara', 'alamat', 'kota', 'provinsi', 'kode_pos', 'telepon', 'email', 'website', 'nama_pimpinan', 'jabatan_pimpinan', 'no_sk_pendirian', 'catatan'] as $f) {
            $this->$f = $this->profil->$f ?? '';
        }
        $this->tahun_berdiri = $this->profil->tahun_berdiri ? (string) $this->profil->tahun_berdiri : '';
        $this->tanggal_sk_pendirian = $this->profil->tanggal_sk_pendirian?->format('Y-m-d');
        $this->standar_mutu_publik = (bool) $this->profil->standar_mutu_publik;
    }

    public function save(DocumentService $service): void
    {
        abort_unless(auth()->user()->canManageAkreditasiInstitusi(), 403);
        $this->validate([
            'nama_resmi'           => 'required|string|max:255',
            'nama_singkat'         => 'nullable|string|max:100',
            'kode_pt'              => 'nullable|string|max:50',
            'npsn'                 => 'nullable|string|max:50',
            'email'                => 'nullable|email|max:255',
            'website'              => 'nullable|string|max:255',
            'tahun_berdiri'        => 'nullable|integer|min:1900|max:' . (date('Y') + 1),
            'tanggal_sk_pendirian' => 'nullable|date',
            'logo_file'            => 'nullable|image|max:5120',
        ]);

        $logoId = $this->profil->logo_document_id;
        if ($this->logo_file) {
            $logoId = $service->upload($this->logo_file, [
                'nama' => 'Logo Institusi - ' . $this->nama_resmi, 'tipe' => 'logo_institusi', 'status' => 'approved',
            ], $this->profil)->id;
        }

        $this->profil->update([
            'nama_resmi'           => $this->nama_resmi,
            'nama_singkat'         => $this->nama_singkat ?: null,
            'kode_pt'              => $this->kode_pt ?: null,
            'npsn'                 => $this->npsn ?: null,
            'badan_penyelenggara'  => $this->badan_penyelenggara ?: null,
            'alamat'               => $this->alamat ?: null,
            'kota'                 => $this->kota ?: null,
            'provinsi'             => $this->provinsi ?: null,
            'kode_pos'             => $this->kode_pos ?: null,
            'telepon'              => $this->telepon ?: null,
            'email'                => $this->email ?: null,
            'website'              => $this->website ?: null,
            'nama_pimpinan'        => $this->nama_pimpinan ?: null,
            'jabatan_pimpinan'     => $this->jabatan_pimpinan ?: 'Rektor',
            'tahun_berdiri'        => $this->tahun_berdiri ?: null,
            'no_sk_pendirian'      => $this->no_sk_pendirian ?: null,
            'tanggal_sk_pendirian' => $this->tanggal_sk_pendirian ?: null,
            'logo_document_id'     => $logoId,
            'catatan'              => $this->catatan ?: null,
            'standar_mutu_publik'  => $this->standar_mutu_publik,
        ]);

        $this->profil->refresh()->load('logoDocument');
        $this->logo_file = null;
        session()->flash('success', 'Profil institusi disimpan.');
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.akreditasi.institusi.profil');
    }
}
