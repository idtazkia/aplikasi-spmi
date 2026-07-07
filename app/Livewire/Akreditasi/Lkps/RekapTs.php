<?php

namespace App\Livewire\Akreditasi\Lkps;

use App\Models\AkreditasiProses;
use App\Models\LkpsMetric;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Services\LkpsTsService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class RekapTs extends Component
{
    public ?int $prodiId = null;
    public ?int $tsTahun = null;
    public int $rentang = 3;

    public function mount(): void
    {
        $svc = app(LkpsTsService::class);
        $tahun = $svc->tahunTersedia();
        $aktif = (int) (TahunAkademik::aktif()?->tahun_mulai ?? 0);
        $this->tsTahun = ($aktif && in_array($aktif, $tahun, true)) ? $aktif : ($tahun[0] ?? (int) date('Y'));
    }

    public function updatedProdiId(): void
    {
        // Bila prodi punya proses akreditasi dengan TS, ikuti TS itu
        $proses = AkreditasiProses::where('program_studi_id', $this->prodiId)
            ->whereNotNull('ts_tahun')->latest('id')->first();
        if ($proses?->ts_tahun) {
            $this->tsTahun = (int) $proses->ts_tahun;
        }
    }

    public function render(): \Illuminate\View\View
    {
        $svc = app(LkpsTsService::class);

        $prodis = ProgramStudi::where('is_active', true)->when(($ids = auth()->user()->accessibleProdiIds()) !== null, fn ($q) => $q->whereIn('id', $ids ?? []))->orderBy('nama')->get();
        $tahunOpsi = $svc->tahunTersedia();

        $kolom = $svc->tahunUntukTs((int) $this->tsTahun, $this->rentang);
        $metrik = LkpsMetric::where('is_active', true)->orderBy('kategori')->orderBy('urutan')->get()->groupBy('kategori');

        // Bangun nilai: [metric_id => [tahun => nilai]]
        $nilai = [];
        if ($this->prodiId) {
            foreach ($metrik->flatten() as $m) {
                foreach ($kolom as $k) {
                    $nilai[$m->id][$k['tahun']] = $svc->nilaiTahun($this->prodiId, $m->id, $k['tahun']);
                }
            }
        }

        return view('livewire.akreditasi.lkps.rekap-ts', [
            'prodis'    => $prodis,
            'tahunOpsi' => $tahunOpsi,
            'kolom'     => $kolom,
            'metrik'    => $metrik,
            'nilai'     => $nilai,
            'svc'       => $svc,
        ]);
    }
}
