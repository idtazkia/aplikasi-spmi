<?php

namespace App\Livewire\Akreditasi\Lkps;

use App\Models\ProgramStudi;
use App\Services\Sister\SisterProfileService;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ProfilDosen extends Component
{
    public ?int $prodiId = null;
    public string $selectedNidn = '';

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

    /** Bersihkan cache dosen prodi & profil terpilih agar tarik ulang dari SISTER. */
    public function refresh(SisterProfileService $service): void
    {
        $prodi = $this->prodiId ? ProgramStudi::find($this->prodiId) : null;
        if ($prodi?->id_prodi_pddikti) {
            Cache::forget('sister:dosenprodi:' . $prodi->id_prodi_pddikti);
        }
        if ($this->selectedNidn !== '') {
            Cache::forget('sister:profil:' . $this->selectedNidn);
        }
    }

    public function render(SisterProfileService $service): \Illuminate\View\View
    {
        $prodis = ProgramStudi::with('instrument')->where('is_active', true)
            ->when(($ids = auth()->user()->accessibleProdiIds()) !== null, fn ($q) => $q->whereIn('id', $ids ?? []))
            ->orderBy('nama')->get();

        $prodi = $this->prodiId ? $prodis->firstWhere('id', $this->prodiId) : null;
        $configured = $service->isConfigured();

        $dosenList = collect();
        if ($configured && $prodi?->id_prodi_pddikti) {
            $dosenList = Cache::remember(
                'sister:dosenprodi:' . $prodi->id_prodi_pddikti, now()->addMinutes(30),
                fn () => $service->dosenProdi((string) $prodi->id_prodi_pddikti)
            );
        }

        $profil = null;
        if ($configured && $this->selectedNidn !== '') {
            $profil = Cache::remember(
                'sister:profil:' . $this->selectedNidn, now()->addMinutes(30),
                fn () => $service->profil($this->selectedNidn)
            );
        }

        return view('livewire.akreditasi.lkps.profil-dosen', compact(
            'prodis', 'prodi', 'configured', 'dosenList', 'profil',
        ));
    }
}
