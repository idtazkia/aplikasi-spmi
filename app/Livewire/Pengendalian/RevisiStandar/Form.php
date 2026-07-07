<?php

namespace App\Livewire\Pengendalian\RevisiStandar;

use App\Models\StandarMutu;
use App\Models\StandarRevisiRequest;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public ?StandarRevisiRequest $request = null;

    public ?int $standar_mutu_id    = null;
    public string $judul             = '';
    public string $alasan_revisi     = '';
    public array $usulan_perubahan   = [];
    public array $sumber_referensi   = [];

    public ?StandarMutu $selectedStandar = null;

    public array $fieldOptions = [
        'kode'                 => 'Kode',
        'nama'                 => 'Nama Standar',
        'pernyataan_standar'   => 'Pernyataan Standar',
        'strategi_pencapaian'  => 'Strategi Pencapaian',
        'deskripsi'            => 'Deskripsi',
    ];

    public function mount(?StandarRevisiRequest $request = null): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        if ($request) {
            $this->request = $request;
            $this->standar_mutu_id   = $this->request->standar_mutu_id;
            $this->judul             = $this->request->judul;
            $this->alasan_revisi     = $this->request->alasan_revisi;
            $this->usulan_perubahan  = $this->request->usulan_perubahan ?? [];
            $this->sumber_referensi  = $this->request->sumber_referensi ?? [];
            $this->loadSelectedStandar();
        }
    }

    public function updatedStandarMutuId(): void
    {
        $this->loadSelectedStandar();
        // Reset usulan kalau ganti standar
        if (! $this->request) {
            $this->usulan_perubahan = [];
        }
    }

    protected function loadSelectedStandar(): void
    {
        $this->selectedStandar = $this->standar_mutu_id ? StandarMutu::find($this->standar_mutu_id) : null;
    }

    public function addUsulan(): void
    {
        $this->usulan_perubahan[] = [
            'field'      => 'pernyataan_standar',
            'nilai_lama' => $this->selectedStandar?->pernyataan_standar ?? '',
            'nilai_baru' => '',
            'alasan'     => '',
        ];
    }

    public function removeUsulan(int $idx): void
    {
        unset($this->usulan_perubahan[$idx]);
        $this->usulan_perubahan = array_values($this->usulan_perubahan);
    }

    public function updatedUsulanPerubahan($value, $key): void
    {
        // Auto-fill nilai_lama saat field di-pilih
        if (preg_match('/^(\d+)\.field$/', $key, $m)) {
            $idx = (int) $m[1];
            $field = $this->usulan_perubahan[$idx]['field'] ?? null;
            if ($field && $this->selectedStandar) {
                $this->usulan_perubahan[$idx]['nilai_lama'] = (string) ($this->selectedStandar->{$field} ?? '');
            }
        }
    }

    public function addSumber(): void
    {
        $this->sumber_referensi[] = ['tipe' => 'ami', 'id' => '', 'deskripsi' => ''];
    }

    public function removeSumber(int $idx): void
    {
        unset($this->sumber_referensi[$idx]);
        $this->sumber_referensi = array_values($this->sumber_referensi);
    }

    public function save()
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        $this->validate([
            'standar_mutu_id'   => 'required|exists:standar_mutus,id',
            'judul'             => 'required|string|max:255',
            'alasan_revisi'     => 'required|string|max:5000',
            'usulan_perubahan'  => 'required|array|min:1',
            'usulan_perubahan.*.field'      => 'required|string|in:' . implode(',', array_keys($this->fieldOptions)),
            'usulan_perubahan.*.nilai_baru' => 'required|string|max:5000',
        ], [
            'usulan_perubahan.required' => 'Minimal 1 usulan perubahan harus diisi.',
            'usulan_perubahan.min'      => 'Minimal 1 usulan perubahan harus diisi.',
        ]);

        $data = [
            'standar_mutu_id'  => $this->standar_mutu_id,
            'judul'            => $this->judul,
            'alasan_revisi'    => $this->alasan_revisi,
            'usulan_perubahan' => array_values($this->usulan_perubahan),
            'sumber_referensi' => array_values(array_filter($this->sumber_referensi, fn($s) => !empty(trim($s['deskripsi'] ?? '')))),
        ];

        if ($this->request) {
            $this->request->update($data);
            $req = $this->request;
        } else {
            $data['pemohon_id'] = auth()->id();
            $data['status']     = 'diajukan';
            $req = StandarRevisiRequest::create($data);
        }

        session()->flash('success', $this->request ? 'Usulan diperbarui.' : 'Usulan revisi diajukan.');
        return redirect()->route('pengendalian.revisi-standar.show', $req);
    }

    public function render(): \Illuminate\View\View
    {
        $standars = StandarMutu::orderBy('kategori')->orderBy('kelompok')->orderBy('urutan')->get();
        return view('livewire.pengendalian.revisi-standar.form', compact('standars'));
    }
}
