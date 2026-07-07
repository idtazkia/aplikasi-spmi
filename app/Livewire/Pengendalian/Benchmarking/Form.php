<?php

namespace App\Livewire\Pengendalian\Benchmarking;

use App\Models\Benchmarking;
use App\Models\StandarMutu;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public ?Benchmarking $benchmarking = null;

    public string $judul                = '';
    public string $nama_pt_pembanding   = '';
    public string $lokasi_pt            = '';
    public string $jenis_pt             = 'pts';
    public ?string $tanggal_pelaksanaan = null;
    public string $aspek_dibandingkan   = '';
    public ?int $standar_mutu_id        = null;
    public string $catatan_pelaksanaan  = '';
    public string $status               = 'rencana';
    public array $hasil_observasi       = [];
    public array $rekomendasi           = [];

    public function mount(?Benchmarking $benchmarking = null): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        if ($benchmarking) {
            $this->benchmarking = $benchmarking;
            $this->judul                = $this->benchmarking->judul;
            $this->nama_pt_pembanding   = $this->benchmarking->nama_pt_pembanding;
            $this->lokasi_pt            = $this->benchmarking->lokasi_pt ?? '';
            $this->jenis_pt             = $this->benchmarking->jenis_pt;
            $this->tanggal_pelaksanaan  = $this->benchmarking->tanggal_pelaksanaan?->format('Y-m-d');
            $this->aspek_dibandingkan   = $this->benchmarking->aspek_dibandingkan;
            $this->standar_mutu_id      = $this->benchmarking->standar_mutu_id;
            $this->catatan_pelaksanaan  = $this->benchmarking->catatan_pelaksanaan ?? '';
            $this->status               = $this->benchmarking->status;
            $this->hasil_observasi      = $this->benchmarking->hasil_observasi ?? [];
            $this->rekomendasi          = $this->benchmarking->rekomendasi ?? [];
        } else {
            $this->tanggal_pelaksanaan = now()->format('Y-m-d');
        }
    }

    public function addObservasi(): void
    {
        $this->hasil_observasi[] = ['aspek' => '', 'kondisi_tazkia' => '', 'kondisi_pembanding' => '', 'gap' => ''];
    }

    public function removeObservasi(int $idx): void
    {
        unset($this->hasil_observasi[$idx]);
        $this->hasil_observasi = array_values($this->hasil_observasi);
    }

    public function addRekomendasi(): void
    {
        $this->rekomendasi[] = ['prioritas' => 'sedang', 'deskripsi' => ''];
    }

    public function removeRekomendasi(int $idx): void
    {
        unset($this->rekomendasi[$idx]);
        $this->rekomendasi = array_values($this->rekomendasi);
    }

    public function save()
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        $this->validate([
            'judul'               => 'required|string|max:255',
            'nama_pt_pembanding'  => 'required|string|max:255',
            'lokasi_pt'           => 'nullable|string|max:255',
            'jenis_pt'            => 'required|in:ptn,pts,luar_negeri',
            'tanggal_pelaksanaan' => 'required|date',
            'aspek_dibandingkan'  => 'required|string|max:2000',
            'standar_mutu_id'     => 'nullable|exists:standar_mutus,id',
            'catatan_pelaksanaan' => 'nullable|string|max:5000',
            'status'              => 'required|in:rencana,terlaksana,tindak_lanjut,selesai',
        ]);

        $data = [
            'judul'               => $this->judul,
            'nama_pt_pembanding'  => $this->nama_pt_pembanding,
            'lokasi_pt'           => $this->lokasi_pt ?: null,
            'jenis_pt'            => $this->jenis_pt,
            'tanggal_pelaksanaan' => $this->tanggal_pelaksanaan,
            'aspek_dibandingkan'  => $this->aspek_dibandingkan,
            'standar_mutu_id'     => $this->standar_mutu_id,
            'catatan_pelaksanaan' => $this->catatan_pelaksanaan ?: null,
            'status'              => $this->status,
            'hasil_observasi'     => array_values(array_filter($this->hasil_observasi, fn($o) => !empty(trim($o['aspek'] ?? '')))),
            'rekomendasi'         => array_values(array_filter($this->rekomendasi, fn($r) => !empty(trim($r['deskripsi'] ?? '')))),
        ];

        if ($this->benchmarking) {
            $this->benchmarking->update($data);
        } else {
            $data['created_by'] = auth()->id();
            Benchmarking::create($data);
        }

        session()->flash('success', $this->benchmarking ? 'Benchmarking diperbarui.' : 'Benchmarking dibuat.');
        return redirect()->route('pengendalian.benchmarking.index');
    }

    public function render(): \Illuminate\View\View
    {
        $standars = StandarMutu::orderBy('kategori')->orderBy('urutan')->get();
        return view('livewire.pengendalian.benchmarking.form', compact('standars'));
    }
}
