<?php

namespace App\Livewire\Reports;

use App\Models\AkreditasiProses;
use App\Models\AmiPeriode;
use App\Models\MonevPeriode;
use App\Models\SurveiTemplate;
use App\Models\TracerAlumni;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Center extends Component
{
    public function render(): \Illuminate\View\View
    {
        $monevPeriodes = MonevPeriode::withCount('pelaksanaans')->orderByDesc('id')->limit(10)->get();
        $amiPeriodes   = AmiPeriode::orderByDesc('id')->limit(10)->get();
        $surveiTemplates = SurveiTemplate::withCount(['pertanyaans', 'respons'])->orderByDesc('id')->limit(10)->get();
        $akreditasiProses = AkreditasiProses::with('programStudi')->orderByDesc('id')->limit(10)->get();

        $tahunTracerOptions = TracerAlumni::selectRaw('tahun_lulus, count(*) as total')
            ->groupBy('tahun_lulus')->orderByDesc('tahun_lulus')->get();

        return view('livewire.reports.center', compact(
            'monevPeriodes', 'amiPeriodes', 'surveiTemplates', 'akreditasiProses', 'tahunTracerOptions'
        ));
    }
}
