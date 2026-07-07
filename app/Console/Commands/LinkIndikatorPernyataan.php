<?php

namespace App\Console\Commands;

use App\Models\StandarMutu;
use Illuminate\Console\Command;

/**
 * Tautkan SEMUA indikator ke pernyataan ABCD paling relevan (per standar) berdasarkan
 * kemiripan kata kunci, dengan PENUGASAN UNIK: tiap indikator ke pernyataan berbeda
 * (sehingga yang jumlah pernyataan=indikator menjadi 1:1, cakupan maksimal).
 *
 *   php artisan standar:link-indikator-pernyataan          # taut/relink
 *   php artisan standar:link-indikator-pernyataan --dry    # pratinjau saja
 */
class LinkIndikatorPernyataan extends Command
{
    protected $signature = 'standar:link-indikator-pernyataan {--dry : Pratinjau tanpa menyimpan}';
    protected $description = 'Tautkan indikator ke pernyataan ABCD paling relevan (kemiripan kata kunci)';

    /** Kata umum yang diabaikan saat skoring. */
    private array $stop = [
        'yang','dan','dengan','untuk','pada','dalam','dari','atau','oleh','melalui','kepada','serta','adalah','akan',
        'universitas','standar','program','studi','dosen','mahasiswa','memiliki','melaksanakan','menetapkan','adanya',
        'jumlah','persentase','tingkat','rata','minimal','maksimal','setiap','seluruh','telah','dapat','agar','sebagai',
        'tahun','per','ini','itu','tidak','bahwa','secara','baik','sesuai','terhadap','antara','para','suatu','lain',
    ];

    public function handle(): int
    {
        $dry = $this->option('dry');
        $totalSet = 0;

        foreach (StandarMutu::with(['pernyataans', 'indikators'])->orderBy('kode')->get() as $std) {
            $pernyataans = $std->pernyataans->sortBy('urutan')->values();
            $indikators  = $std->indikators->sortBy('urutan')->values();
            if ($pernyataans->isEmpty() || $indikators->isEmpty()) continue;

            $perTokens = $pernyataans->mapWithKeys(fn ($p) => [$p->id => $this->tokens($p->pernyataan_lengkap ?: implode(' ', array_filter([$p->audience, $p->behavior, $p->competence, $p->degree])))]);

            // Semua pasangan (indikator,pernyataan,skor) → urut skor desc untuk penugasan UNIK.
            $pairs = [];
            foreach ($indikators as $ind) {
                $indTok = $this->tokens($ind->nama . ' ' . ($ind->satuan ?? '') . ' ' . ($ind->target_teks ?? ''));
                foreach ($pernyataans as $p) {
                    $pairs[] = ['ind' => $ind, 'p' => $p, 'score' => count(array_intersect($indTok, $perTokens[$p->id]))];
                }
            }
            usort($pairs, fn ($a, $b) => $b['score'] <=> $a['score']);

            $assign = []; $usedInd = []; $usedPer = [];   // tiap indikator → pernyataan BERBEDA
            foreach ($pairs as $pr) {
                if ($pr['score'] <= 0) continue;
                if (isset($usedInd[$pr['ind']->id]) || isset($usedPer[$pr['p']->id])) continue;
                $assign[$pr['ind']->id] = $pr['p'];
                $usedInd[$pr['ind']->id] = true; $usedPer[$pr['p']->id] = true;
            }
            // Sisa indikator (skor 0/tak kebagian) → pernyataan tersisa berdasarkan posisi.
            $remInd = $indikators->reject(fn ($i) => isset($usedInd[$i->id]))->values();
            $remPer = $pernyataans->reject(fn ($p) => isset($usedPer[$p->id]))->values();
            foreach ($remInd as $k => $ind) {
                if ($p = $remPer->get($k)) { $assign[$ind->id] = $p; $usedPer[$p->id] = true; }
            }

            foreach ($indikators as $ind) {
                $p = $assign[$ind->id] ?? null;
                if (! $p) continue;
                $this->line(sprintf('  %-22s → P#%-2d %s', $ind->kode, $p->urutan, \Illuminate\Support\Str::limit($p->pernyataan_lengkap, 55)));
                if (! $dry) { $ind->update(['standar_pernyataan_id' => $p->id]); }
                $totalSet++;
            }
        }

        $this->newLine();
        $this->info(($dry ? '[PRATINJAU] ' : '') . "Selesai: {$totalSet} indikator ditautkan (penugasan unik 1:1 sejauh mungkin).");
        return self::SUCCESS;
    }

    private function tokens(string $text): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return array_values(array_unique(array_filter($words, fn ($w) => mb_strlen($w) >= 4 && ! in_array($w, $this->stop, true))));
    }
}
