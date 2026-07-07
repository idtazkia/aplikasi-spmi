<?php

namespace App\Livewire\Akreditasi\Proses;

use App\Models\LkpsTable;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LkpsEditor extends Component
{
    public LkpsTable $tabel;

    public string $nomor_tabel = '';
    public string $nama = '';
    public string $keterangan = '';
    public array $headers = [];
    public array $data_baris = [];

    public function mount(LkpsTable $tabel): void
    {
        $tabel->loadMissing('proses');
        abort_unless(auth()->user()->canManageAkreditasiProdi($tabel->proses->program_studi_id), 403);
        $this->tabel       = $tabel->load('proses.programStudi');
        $this->nomor_tabel = $tabel->nomor_tabel;
        $this->nama        = $tabel->nama;
        $this->keterangan  = $tabel->keterangan ?? '';
        $this->headers     = $tabel->headers ?? [['nama' => 'Kolom 1', 'lebar' => 200]];
        $this->data_baris  = $tabel->data_baris ?? [];
    }

    public function addHeader(): void
    {
        $this->headers[] = ['nama' => 'Kolom ' . (count($this->headers) + 1), 'lebar' => 200];
        // Tambah kolom kosong di setiap baris yang ada
        foreach ($this->data_baris as &$baris) {
            $baris[] = '';
        }
    }

    public function removeHeader(int $idx): void
    {
        if (count($this->headers) <= 1) return;
        unset($this->headers[$idx]);
        $this->headers = array_values($this->headers);
        // Hapus kolom dari setiap baris
        foreach ($this->data_baris as &$baris) {
            unset($baris[$idx]);
            $baris = array_values($baris);
        }
    }

    public function updateHeaderNama(int $idx, string $nama): void
    {
        if (isset($this->headers[$idx])) {
            $this->headers[$idx]['nama'] = $nama;
        }
    }

    public function addBaris(): void
    {
        $this->data_baris[] = array_fill(0, count($this->headers), '');
    }

    public function removeBaris(int $idx): void
    {
        unset($this->data_baris[$idx]);
        $this->data_baris = array_values($this->data_baris);
    }

    public function updateCell(int $row, int $col, string $value): void
    {
        if (! isset($this->data_baris[$row])) {
            $this->data_baris[$row] = array_fill(0, count($this->headers), '');
        }
        $this->data_baris[$row][$col] = $value;
    }

    public function save()
    {
        abort_unless(auth()->user()->canManageAkreditasiProdi($this->tabel->proses->program_studi_id), 403);
        $this->validate([
            'nomor_tabel' => 'required|string|max:50',
            'nama'        => 'required|string|max:255',
            'keterangan'  => 'nullable|string|max:2000',
        ]);

        $this->tabel->update([
            'nomor_tabel'     => $this->nomor_tabel,
            'nama'            => $this->nama,
            'keterangan'      => $this->keterangan ?: null,
            'headers'         => $this->headers,
            'data_baris'      => $this->data_baris,
            'last_edited_by'  => auth()->id(),
        ]);

        session()->flash('success', 'Tabel LKPS disimpan.');
        return redirect()->route('akreditasi.proses.show', $this->tabel->akreditasi_proses_id);
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.akreditasi.proses.lkps-editor');
    }
}
