<?php

namespace App\Livewire\Akreditasi\Lkps;

use App\Models\ProgramStudi;
use App\Services\Sister\SisterProfileService;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class DashboardTridharma extends Component
{
    public ?int $prodiId = null;
    public bool $loaded = false;

    public bool $showDosenModal = false;
    public string $modalNidn = '';
    public string $modalTab = 'profil';

    public function updatedProdiId(): void
    {
        $this->loaded = false;
    }

    public function muatRekap(): void
    {
        $this->loaded = true;
    }

    public function bukaModal(string $nidn, string $tab = 'profil'): void
    {
        $this->modalNidn = $nidn;
        $this->modalTab = $tab;
        $this->showDosenModal = true;
    }

    public function setModalTab(string $tab): void
    {
        $this->modalTab = $tab;
    }

    public function tutupModal(): void
    {
        $this->showDosenModal = false;
    }

    /** Buang cache rekap + profil dosen prodi ini, lalu tarik ulang. */
    public function refreshRekap(SisterProfileService $service): void
    {
        $prodi = $this->prodiId ? ProgramStudi::find($this->prodiId) : null;
        if ($prodi?->id_prodi_pddikti) {
            Cache::forget('sister:rekapprodi:' . $prodi->id_prodi_pddikti);
            foreach ($service->dosenProdi((string) $prodi->id_prodi_pddikti) as $d) {
                Cache::forget('sister:profil:' . $d['nidn']);
            }
        }
        $this->loaded = true;
    }

    public function render(SisterProfileService $service): \Illuminate\View\View
    {
        $prodis = ProgramStudi::with('instrument')->where('is_active', true)
            ->when(($ids = auth()->user()->accessibleProdiIds()) !== null, fn ($q) => $q->whereIn('id', $ids ?? []))
            ->orderBy('nama')->get();

        $prodi = $this->prodiId ? $prodis->firstWhere('id', $this->prodiId) : null;
        $configured = $service->isConfigured();

        $rekap = null;
        if ($this->loaded && $configured && $prodi?->id_prodi_pddikti) {
            $rekap = Cache::remember(
                'sister:rekapprodi:' . $prodi->id_prodi_pddikti, now()->addMinutes(30),
                fn () => $service->rekapProdi((string) $prodi->id_prodi_pddikti)
            );
        }

        $modalProfil = null;
        if ($this->showDosenModal && $this->modalNidn !== '' && $configured) {
            $modalProfil = Cache::remember(
                'sister:profil:' . $this->modalNidn, now()->addMinutes(30),
                fn () => $service->profil($this->modalNidn)
            );
        }

        return view('livewire.akreditasi.lkps.dashboard-tridharma', compact(
            'prodis', 'prodi', 'configured', 'rekap', 'modalProfil',
        ));
    }
}
