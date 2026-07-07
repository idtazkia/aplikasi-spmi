<?php

namespace App\Livewire\Survei;

use App\Models\SurveiJawaban;
use App\Models\SurveiTemplate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Analisis extends Component
{
    public SurveiTemplate $template;

    public function mount(SurveiTemplate $survei): void
    {
        $this->template = $survei->load('pertanyaans');
    }

    public function render(): \Illuminate\View\View
    {
        $totalRespons = $this->template->respons()->whereNotNull('completed_at')->count();

        // Hitung IKM (rata-rata likert/rating per dimensi)
        $perPertanyaan = [];
        $perDimensi = [];
        foreach ($this->template->pertanyaans as $p) {
            $jawabans = SurveiJawaban::where('survei_pertanyaan_id', $p->id)->get();
            $total = $jawabans->count();
            $avg = $total > 0 ? round($jawabans->avg('nilai_skala') ?? 0, 2) : null;

            $perPertanyaan[$p->id] = [
                'pertanyaan' => $p,
                'total'      => $total,
                'avg'        => $avg,
                'distribusi' => $jawabans->groupBy('nilai_skala')->map->count(),
                'essay'      => $p->tipe === 'essay' ? $jawabans->pluck('teks_jawaban')->filter()->take(20) : null,
            ];

            // Aggregasi per dimensi (untuk likert/rating)
            if (in_array($p->tipe, ['likert', 'rating', 'nps']) && $p->kategori_dimensi) {
                if (! isset($perDimensi[$p->kategori_dimensi])) {
                    $perDimensi[$p->kategori_dimensi] = ['sum' => 0, 'count' => 0];
                }
                $perDimensi[$p->kategori_dimensi]['sum'] += $jawabans->sum('nilai_skala');
                $perDimensi[$p->kategori_dimensi]['count'] += $jawabans->count();
            }
        }

        // Compute IKM per dimensi
        $ikmDimensi = [];
        foreach ($perDimensi as $dim => $data) {
            $ikmDimensi[$dim] = $data['count'] > 0 ? round($data['sum'] / $data['count'], 2) : 0;
        }

        // IKM keseluruhan (rata-rata seluruh nilai_skala)
        $ikmKeseluruhan = SurveiJawaban::whereHas('respons', fn($q) => $q->where('survei_template_id', $this->template->id)->whereNotNull('completed_at'))
            ->whereNotNull('nilai_skala')
            ->avg('nilai_skala');
        $ikmKeseluruhan = $ikmKeseluruhan ? round($ikmKeseluruhan, 2) : null;

        return view('livewire.survei.analisis', compact('totalRespons', 'perPertanyaan', 'ikmDimensi', 'ikmKeseluruhan'));
    }
}
