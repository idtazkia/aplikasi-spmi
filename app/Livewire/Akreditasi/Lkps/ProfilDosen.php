<?php

namespace App\Livewire\Akreditasi\Lkps;

use App\Models\ProgramStudi;
use App\Services\Sister\SisterProfileService;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class ProfilDosen extends Component
{
    /** '' = belum pilih, 'all' = semua prodi (gabungan), selain itu id prodi (string). */
    #[Url]
    public string $prodiId = '';
    public string $selectedNidn = '';

    public bool $showListModal = false;
    public string $listTab = 'publikasi';

    public function updatedProdiId(): void
    {
        $this->selectedNidn = '';
    }

    public function pilihDosen(string $nidn): void
    {
        $this->selectedNidn = $nidn;
    }

    public function tutupProfil(): void
    {
        $this->selectedNidn = '';
    }

    public function bukaList(string $tab): void
    {
        $this->listTab = $tab;
        $this->showListModal = true;
    }

    public function tutupList(): void
    {
        $this->showListModal = false;
    }

    /** Prodi yang boleh diakses user (dipakai render & refresh). */
    private function prodisAccessible(): \Illuminate\Support\Collection
    {
        return ProgramStudi::with('instrument')->where('is_active', true)
            ->when(($ids = auth()->user()->accessibleProdiIds()) !== null, fn ($q) => $q->whereIn('id', $ids ?? []))
            ->orderBy('nama')->get();
    }

    /** Bersihkan cache dosen prodi & profil terpilih agar tarik ulang dari SISTER. */
    public function refresh(SisterProfileService $service): void
    {
        if ($this->prodiId === 'all') {
            foreach ($this->prodisAccessible() as $p) {
                if ($p->id_prodi_pddikti) {
                    Cache::forget('sister:dosenprodi:' . $p->id_prodi_pddikti);
                }
            }
        } elseif ($this->prodiId !== '') {
            $prodi = ProgramStudi::find((int) $this->prodiId);
            if ($prodi?->id_prodi_pddikti) {
                Cache::forget('sister:dosenprodi:' . $prodi->id_prodi_pddikti);
            }
        }
        if ($this->selectedNidn !== '') {
            Cache::forget('sister:profil:' . $this->selectedNidn);
        }
    }

    public function render(SisterProfileService $service): \Illuminate\View\View
    {
        $prodis = $this->prodisAccessible();
        $isAll = $this->prodiId === 'all';
        $prodi = (!$isAll && $this->prodiId !== '') ? $prodis->firstWhere('id', (int) $this->prodiId) : null;
        $configured = $service->isConfigured();

        $dosenList = collect();
        $errorTarik = null;
        $gagalProdi = [];

        // Cache array murni, bukan objek Collection: driver cache 'database' menolak
        // unserialize objek apa pun (config/cache.php: serializable_classes => false,
        // default Laravel utk cegah gadget-chain attack) — hasilnya __PHP_Incomplete_Class.
        if ($configured && $isAll) {
            foreach ($prodis->filter(fn ($p) => !empty($p->id_prodi_pddikti)) as $p) {
                try {
                    $list = collect(Cache::remember(
                        'sister:dosenprodi:' . $p->id_prodi_pddikti, now()->addMinutes(30),
                        fn () => $service->dosenProdi((string) $p->id_prodi_pddikti)->all()
                    ));
                    foreach ($list as $d) {
                        $d['prodi_nama'] = $p->nama;
                        $dosenList->push($d);
                    }
                } catch (\Throwable $e) {
                    $gagalProdi[] = $p->nama;
                }
            }
            $dosenList = $dosenList->unique('nidn')->sortBy('nama')->values();
        } elseif ($configured && $prodi?->id_prodi_pddikti) {
            try {
                $dosenList = collect(Cache::remember(
                    'sister:dosenprodi:' . $prodi->id_prodi_pddikti, now()->addMinutes(30),
                    fn () => $service->dosenProdi((string) $prodi->id_prodi_pddikti)->all()
                ));
            } catch (\Throwable $e) {
                $errorTarik = $e->getMessage();
            }
        }

        $profil = null;
        if ($configured && $this->selectedNidn !== '' && !$errorTarik) {
            try {
                $profil = Cache::remember(
                    'sister:profil:' . $this->selectedNidn, now()->addMinutes(30),
                    fn () => $service->profil($this->selectedNidn)
                );
            } catch (\Throwable $e) {
                $errorTarik = $e->getMessage();
            }
        }

        return view('livewire.akreditasi.lkps.profil-dosen', compact(
            'prodis', 'prodi', 'isAll', 'gagalProdi', 'configured', 'dosenList', 'profil', 'errorTarik',
        ));
    }
}
