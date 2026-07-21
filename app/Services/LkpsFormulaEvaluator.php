<?php

namespace App\Services;

/**
 * Evaluator ekspresi aritmetika sederhana TANPA eval() — aman.
 * Mendukung: kode metrik (huruf/angka/underscore), angka desimal,
 * operator + - * / dan tanda kurung ( ).
 *
 * Contoh: "JML_MHS_AKTIF / JML_DOSEN_TETAP" dengan map
 *         ['JML_MHS_AKTIF'=>1250, 'JML_DOSEN_TETAP'=>50] → 25.0
 */
class LkpsFormulaEvaluator
{
    /**
     * @param array<string,float> $metrics  peta kode metrik → nilai
     * @return float|null  hasil, atau null bila formula tak valid / pembagian nol / metrik hilang
     */
    public function evaluate(string $formula, array $metrics): ?float
    {
        try {
            $tokens = $this->tokenize($formula, $metrics);
            if ($tokens === null) return null;
            $rpn = $this->toRpn($tokens);
            return $this->evalRpn($rpn);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Pecah formula menjadi token; substitusi kode metrik dengan nilainya.
     * @return array<int,string|float>|null
     */
    private function tokenize(string $formula, array $metrics): ?array
    {
        $tokens = [];
        $len = strlen($formula);
        $i = 0;

        while ($i < $len) {
            $ch = $formula[$i];

            if (ctype_space($ch)) { $i++; continue; }

            if (in_array($ch, ['+', '-', '*', '/', '(', ')'], true)) {
                $tokens[] = $ch;
                $i++;
                continue;
            }

            // Angka desimal
            if (ctype_digit($ch) || $ch === '.') {
                $num = '';
                while ($i < $len && (ctype_digit($formula[$i]) || $formula[$i] === '.')) {
                    $num .= $formula[$i++];
                }
                $tokens[] = (float) $num;
                continue;
            }

            // Identifier (kode metrik): huruf, angka, underscore
            if (ctype_alpha($ch) || $ch === '_') {
                $id = '';
                while ($i < $len && (ctype_alnum($formula[$i]) || $formula[$i] === '_')) {
                    $id .= $formula[$i++];
                }
                if (!array_key_exists($id, $metrics)) {
                    return null; // metrik tidak tersedia → tak bisa dihitung
                }
                $tokens[] = (float) $metrics[$id];
                continue;
            }

            return null; // karakter asing
        }

        return $tokens;
    }

    /**
     * Shunting-yard: infix → RPN (Reverse Polish Notation).
     */
    private function toRpn(array $tokens): array
    {
        $output = [];
        $ops = [];
        $prec = ['+' => 1, '-' => 1, '*' => 2, '/' => 2];

        foreach ($tokens as $t) {
            if (is_float($t)) {
                $output[] = $t;
            } elseif (isset($prec[$t])) {
                while (!empty($ops) && end($ops) !== '(' && $prec[end($ops)] >= $prec[$t]) {
                    $output[] = array_pop($ops);
                }
                $ops[] = $t;
            } elseif ($t === '(') {
                $ops[] = $t;
            } elseif ($t === ')') {
                while (!empty($ops) && end($ops) !== '(') {
                    $output[] = array_pop($ops);
                }
                array_pop($ops); // buang '('
            }
        }
        while (!empty($ops)) {
            $output[] = array_pop($ops);
        }
        return $output;
    }

    private function evalRpn(array $rpn): ?float
    {
        $stack = [];
        foreach ($rpn as $t) {
            if (is_float($t)) {
                $stack[] = $t;
                continue;
            }
            $b = array_pop($stack);
            $a = array_pop($stack);
            if ($a === null || $b === null) return null;
            $stack[] = match ($t) {
                '+' => $a + $b,
                '-' => $a - $b,
                '*' => $a * $b,
                '/' => $b == 0.0 ? throw new \DivisionByZeroError() : $a / $b,
                default => throw new \RuntimeException('op?'),
            };
        }
        return count($stack) === 1 ? (float) $stack[0] : null;
    }

    /**
     * Konversi nilai metrik → skor berdasarkan ambang.
     * Mendukung 3 tipe (lihat matriks penilaian resmi LAM):
     *   - 'tangga' (default): ['arah'=>'naik|turun', 'bands'=>[['batas'=>30,'skor'=>4], ...]]
     *   - 'rentang': skor penuh di rentang ideal, menurun linear di luar rentang
     *       ['tipe'=>'rentang', 'ideal_min'=>25, 'ideal_max'=>35, 'nol_atas'=>50, 'nol_bawah'=>0, 'skor'=>4]
     *   - 'linear': skor penuh saat mencapai batas, linear ke titik dasar di bawahnya
     *       ['tipe'=>'linear', 'arah'=>'naik', 'batas'=>40, 'skor'=>4, 'dasar_nilai'=>0, 'dasar_skor'=>2]
     */
    public function ambangKeSkor(float $nilai, array $ambang, float $skorMin = 1.0): float
    {
        return match ($ambang['tipe'] ?? 'tangga') {
            'rentang' => $this->skorRentang($nilai, $ambang, $skorMin),
            'linear'  => $this->skorLinear($nilai, $ambang, $skorMin),
            default   => $this->skorTangga($nilai, $ambang, $skorMin),
        };
    }

    /** Ambang bertingkat klasik (naik/turun + bands). */
    private function skorTangga(float $nilai, array $ambang, float $skorMin): float
    {
        $arah  = $ambang['arah'] ?? 'naik';
        $bands = $ambang['bands'] ?? [];
        if (empty($bands)) return $skorMin;

        if ($arah === 'naik') {
            usort($bands, fn ($x, $y) => $y['batas'] <=> $x['batas']);
            foreach ($bands as $b) {
                if ($nilai >= $b['batas']) return (float) $b['skor'];
            }
        } else {
            usort($bands, fn ($x, $y) => $x['batas'] <=> $y['batas']);
            foreach ($bands as $b) {
                if ($nilai <= $b['batas']) return (float) $b['skor'];
            }
        }
        return $skorMin;
    }

    /**
     * Rentang ideal (mis. rasio dosen:mahasiswa). Skor penuh saat nilai di [ideal_min, ideal_max];
     * di bawah ideal_min menurun linear ke skorMin di nol_bawah; di atas ideal_max menurun ke skorMin di nol_atas.
     */
    private function skorRentang(float $nilai, array $ambang, float $skorMin): float
    {
        $min     = (float) ($ambang['ideal_min'] ?? 0);
        $max     = (float) ($ambang['ideal_max'] ?? $min);
        $skorMax = (float) ($ambang['skor'] ?? 4);
        $nolBawah = (float) ($ambang['nol_bawah'] ?? 0);
        $nolAtas  = (float) ($ambang['nol_atas'] ?? ($max > 0 ? $max * 2 : $max + 1));

        if ($nilai >= $min && $nilai <= $max) return $skorMax;

        if ($nilai < $min) {
            $span = $min - $nolBawah;
            $s = $span > 0 ? $skorMax * ($nilai - $nolBawah) / $span : $skorMax;
        } else {
            $span = $nolAtas - $max;
            $s = $span > 0 ? $skorMax * ($nolAtas - $nilai) / $span : 0.0;
        }

        return max($skorMin, min($skorMax, round($s, 2)));
    }

    /**
     * Linear bertingkat (mis. % doktor: 2 + 5×PDS3; DOP: BOP/5jt). Skor penuh saat mencapai batas,
     * lalu interpolasi linear antara titik dasar (dasar_nilai, dasar_skor) dan (batas, skor).
     */
    private function skorLinear(float $nilai, array $ambang, float $skorMin): float
    {
        $arah    = $ambang['arah'] ?? 'naik';
        $batas   = (float) ($ambang['batas'] ?? 0);
        $skorMax = (float) ($ambang['skor'] ?? 4);
        $dasarN  = (float) ($ambang['dasar_nilai'] ?? 0);
        $dasarS  = (float) ($ambang['dasar_skor'] ?? 0);

        if ($arah === 'naik') {
            if ($nilai >= $batas) return $skorMax;
            $span = $batas - $dasarN;
            $s = $span > 0 ? $dasarS + ($skorMax - $dasarS) * ($nilai - $dasarN) / $span : $skorMax;
        } else {
            if ($nilai <= $batas) return $skorMax;
            $span = $dasarN - $batas;
            $s = $span > 0 ? $dasarS + ($skorMax - $dasarS) * ($dasarN - $nilai) / $span : $skorMax;
        }

        return max($skorMin, min($skorMax, round($s, 2)));
    }

    /**
     * Deskripsi TARGET (skor penuh) untuk ditampilkan di dashboard, memakai formatter satuan.
     * $fmt(float $nilai): string.
     */
    public function deskripsiTarget(array $ambang, callable $fmt): string
    {
        $tipe = $ambang['tipe'] ?? 'tangga';

        if ($tipe === 'rentang') {
            return $fmt((float) ($ambang['ideal_min'] ?? 0)) . ' – ' . $fmt((float) ($ambang['ideal_max'] ?? 0));
        }

        if ($tipe === 'linear') {
            $arah = $ambang['arah'] ?? 'naik';
            return ($arah === 'turun' ? '≤ ' : '≥ ') . $fmt((float) ($ambang['batas'] ?? 0));
        }

        // tangga
        $arah  = $ambang['arah'] ?? 'naik';
        $bands = collect($ambang['bands'] ?? [])->sortByDesc('skor')->values();
        $batas = (float) ($bands->first()['batas'] ?? 0);

        return ($arah === 'turun' ? '≤ ' : '≥ ') . $fmt($batas);
    }

    /** Skor maksimum yang didefinisikan ambang (untuk badge skor/skorMaks). */
    public function skorMaks(array $ambang): int
    {
        $tipe = $ambang['tipe'] ?? 'tangga';
        if ($tipe === 'tangga') {
            $bands = collect($ambang['bands'] ?? [])->sortByDesc('skor')->values();
            return (int) ($bands->first()['skor'] ?? 4);
        }
        return (int) ($ambang['skor'] ?? 4);
    }
}
