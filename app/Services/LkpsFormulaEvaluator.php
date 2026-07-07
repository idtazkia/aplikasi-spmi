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
     * $ambang = ['arah'=>'naik|turun', 'bands'=>[['batas'=>30,'skor'=>4], ...]]
     */
    public function ambangKeSkor(float $nilai, array $ambang, float $skorMin = 1.0): float
    {
        $arah  = $ambang['arah'] ?? 'naik';
        $bands = $ambang['bands'] ?? [];
        if (empty($bands)) return $skorMin;

        if ($arah === 'naik') {
            // makin besar makin baik → cek dari batas tertinggi
            usort($bands, fn ($x, $y) => $y['batas'] <=> $x['batas']);
            foreach ($bands as $b) {
                if ($nilai >= $b['batas']) return (float) $b['skor'];
            }
        } else {
            // makin kecil makin baik → cek dari batas terendah
            usort($bands, fn ($x, $y) => $x['batas'] <=> $y['batas']);
            foreach ($bands as $b) {
                if ($nilai <= $b['batas']) return (float) $b['skor'];
            }
        }
        return $skorMin;
    }
}
