<?php

namespace App\Livewire\Perencanaan;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\RoadmapInisiatif;
use App\Models\Renstra;

#[Layout('layouts.app')]
class Roadmap extends Component
{
    public string $filterRenstra = '';
    public string $filterStatus  = '';

    public function render(): \Illuminate\View\View
    {
        $query = RoadmapInisiatif::with(['sasaranStrategis.renstra'])
            ->orderBy('tanggal_mulai');

        if ($this->filterStatus) {
            $query->where('status', $this->filterStatus);
        }

        if ($this->filterRenstra) {
            $query->whereHas('sasaranStrategis', fn($q) => $q->where('renstra_id', $this->filterRenstra));
        }

        $inisiatifs = $query->get()->groupBy('status');

        $renstras = Renstra::orderByDesc('tahun_awal')->get();

        $statusOrder = ['berjalan', 'belum_dimulai', 'selesai', 'ditunda', 'dibatalkan'];

        $statusLabels = [
            'belum_dimulai' => 'Belum Dimulai',
            'berjalan'      => 'Sedang Berjalan',
            'selesai'       => 'Selesai',
            'ditunda'       => 'Ditunda',
            'dibatalkan'    => 'Dibatalkan',
        ];

        $statusStyles = [
            'belum_dimulai' => 'background-color:#f1f5f9;color:#64748b;border-color:#e2e8f0;',
            'berjalan'      => 'background-color:#dbeafe;color:#1d4ed8;border-color:#bfdbfe;',
            'selesai'       => 'background-color:#dcfce7;color:#15803d;border-color:#bbf7d0;',
            'ditunda'       => 'background-color:#fef9c3;color:#a16207;border-color:#fde68a;',
            'dibatalkan'    => 'background-color:#fee2e2;color:#dc2626;border-color:#fecaca;',
        ];

        return view('livewire.perencanaan.roadmap', compact('inisiatifs', 'renstras', 'statusOrder', 'statusLabels', 'statusStyles'));
    }
}
