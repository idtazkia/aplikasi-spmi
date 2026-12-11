<?php

namespace App\Services\Akreditasi;

use App\Models\AkreditasiInstrument;
use App\Models\IndicatorAchievement;
use App\Models\InstrumentCriteria;
use App\Models\InstrumentIndicator;

/**
 * Evaluasi Target vs Capaian indikator akreditasi untuk satu instrumen & scope.
 * Dipakai bersama oleh Dashboard LKPS (prodi) dan Dashboard LKPT (institusi).
 */
class CapaianTargetService
{
    /**
     * @param  \Closure  $scopeFilter  filter query achievement (prodi / institusi)
     * @return array{ready:bool,rows:array,total:int,tercapai:int,perbaikan:int,instrumen:?string}
     */
    public function evaluate(?AkreditasiInstrument $instr, \Closure $scopeFilter, ?int $taId): array
    {
        $kosong = ['ready' => false, 'rows' => [], 'total' => 0, 'tercapai' => 0, 'perbaikan' => 0, 'belumData' => 0, 'instrumen' => null];
        if (!$instr || !$taId) return $kosong;

        $criteriaIds = InstrumentCriteria::where('akreditasi_instrument_id', $instr->id)->pluck('id');
        $indikators = InstrumentIndicator::whereIn('instrument_criteria_id', $criteriaIds)
            ->where('is_arsip', false)
            ->whereNotNull('lkps_ambang')->orderBy('urutan')->get();
        if ($indikators->isEmpty()) return $kosong;

        $ach = $scopeFilter(IndicatorAchievement::where('tahun_akademik_id', $taId))
            ->whereIn('instrument_indicator_id', $indikators->pluck('id'))
            ->get()->keyBy('instrument_indicator_id');

        $fmt = function ($v, $satuan) {
            $n = (float) $v;
            // Satuan uang: nilai tersimpan dalam rupiah penuh → tampil dalam juta.
            if (in_array($satuan, ['juta', 'juta Rp', 'Rp'], true)) {
                $jt = $n / 1_000_000;
                $sj = $jt == floor($jt) ? (string) (int) $jt : number_format($jt, 1);
                return 'Rp ' . $sj . ' jt';
            }
            $s = $n == floor($n) ? (string) (int) $n : number_format($n, 2);
            return match ($satuan) {
                '%'     => $s . '%',
                'rasio' => '1 : ' . $s,
                default => $s,
            };
        };

        $evaluator = app(\App\Services\LkpsFormulaEvaluator::class);

        $rows = []; $tercapai = 0; $computed = 0;
        foreach ($indikators as $ind) {
            $ambang = $ind->lkps_ambang;
            $tipe = $ambang['tipe'] ?? 'tangga';
            $arah = $ambang['arah'] ?? 'naik';
            $fmtU = fn ($v) => $fmt($v, $ind->satuan);
            $targetStr = $evaluator->deskripsiTarget($ambang, $fmtU);
            $skorMaks = $evaluator->skorMaks($ambang);
            // Nilai acuan untuk teks rekomendasi (batas skor penuh)
            $target = match ($tipe) {
                'rentang' => (float) ($ambang['ideal_min'] ?? 0),
                'linear'  => (float) ($ambang['batas'] ?? 0),
                default   => (float) (collect($ambang['bands'] ?? [])->sortByDesc('skor')->first()['batas'] ?? 0),
            };

            $a = $ach->get($ind->id);
            if (!$a || $a->skor === null) {
                // indikator ber-ambang tapi capaian belum dihitung / data LKPS kosong
                $rows[] = [
                    'kode' => $ind->kode, 'nama' => $ind->nama, 'capaian' => '—', 'target' => $targetStr,
                    'skor' => '—', 'skorMaks' => (int) $skorMaks, 'status' => 'Belum ada data',
                    'sc' => '#64748b', 'sbg' => '#f1f5f9',
                    'rekom' => 'Lengkapi data LKPS, lalu hitung di Capaian Akreditasi.',
                    'ok' => false, 'computed' => false,
                ];
                continue;
            }

            $computed++;
            $skor = (float) $a->skor; $nilai = (float) $a->nilai;
            $ok = $skor >= $skorMaks;
            if ($ok) $tercapai++;

            $status = match (true) {
                $skor >= $skorMaks => ['Tercapai', '#16a34a', '#dcfce7'],
                $skor >= 3         => ['Baik', '#0891b2', '#cffafe'],
                $skor >= 2         => ['Cukup', '#d97706', '#fef3c7'],
                default            => ['Perlu Perbaikan', '#dc2626', '#fee2e2'],
            };

            if ($ok) {
                $rekom = 'Pertahankan capaian.';
            } elseif ($tipe === 'rentang') {
                $rekom = "Sesuaikan dari {$fmt($nilai, $ind->satuan)} ke rentang ideal {$targetStr}";
            } else {
                $rekom = $arah === 'turun'
                    ? "Turunkan dari {$fmt($nilai, $ind->satuan)} ke ≤ {$fmt($target, $ind->satuan)}"
                    : "Tingkatkan dari {$fmt($nilai, $ind->satuan)} ke ≥ {$fmt($target, $ind->satuan)}";
            }

            $rows[] = [
                'kode' => $ind->kode, 'nama' => $ind->nama,
                'capaian' => $fmt($nilai, $ind->satuan), 'target' => $targetStr,
                'skor' => rtrim(rtrim(number_format($skor, 2), '0'), '.'),
                'skorMaks' => (int) $skorMaks,
                'status' => $status[0], 'sc' => $status[1], 'sbg' => $status[2],
                'rekom' => $rekom, 'ok' => $ok, 'computed' => true,
            ];
        }

        // urutan: yang sudah dihitung dulu (perbaikan→tercapai), "belum ada data" paling bawah
        usort($rows, function ($a, $b) {
            if ($a['computed'] !== $b['computed']) return $b['computed'] <=> $a['computed'];
            return ($a['ok'] <=> $b['ok']) ?: strcmp((string) $a['skor'], (string) $b['skor']);
        });

        return [
            'ready' => true, 'rows' => $rows, 'total' => $computed,
            'tercapai' => $tercapai, 'perbaikan' => $computed - $tercapai,
            'belumData' => count($rows) - $computed,
            'instrumen' => $instr->nama,
        ];
    }
}
