<?php

namespace App\Services;

use App\Models\StandarMutu;
use App\Models\StandarRevisiRequest;
use App\Models\StandarVersiHistory;
use Illuminate\Support\Facades\DB;

class StandarRevisiService
{
    /**
     * Snapshot kondisi standar saat ini ke history sebelum di-apply.
     */
    public function snapshot(StandarMutu $standar, ?StandarRevisiRequest $req = null, ?string $changelog = null): StandarVersiHistory
    {
        $lastVersi = StandarVersiHistory::where('standar_mutu_id', $standar->id)->orderByDesc('id')->value('versi') ?? '1.0';
        $newVersi = $this->bumpVersion($lastVersi);

        return StandarVersiHistory::create([
            'standar_mutu_id'           => $standar->id,
            'versi'                     => $newVersi,
            'snapshot'                  => $standar->only([
                'kategori', 'kelompok', 'kode', 'nama', 'deskripsi',
                'pernyataan_standar', 'strategi_pencapaian', 'pic_unit_id',
            ]),
            'standar_revisi_request_id' => $req?->id,
            'changelog'                 => $changelog,
            'created_by'                => auth()->id(),
        ]);
    }

    /**
     * Apply usulan_perubahan ke standar_mutu, lalu snapshot.
     */
    public function apply(StandarRevisiRequest $req): StandarMutu
    {
        return DB::transaction(function () use ($req) {
            $standar = $req->standarMutu;
            if (! $standar) {
                throw new \RuntimeException('Standar tidak ditemukan.');
            }

            // Snapshot sebelum apply
            $snapshot = $this->snapshot($standar, $req, "Revisi #{$req->id}: {$req->judul}");

            // Build update data dari usulan_perubahan
            $updates = [];
            foreach ($req->usulan_perubahan ?? [] as $u) {
                $field = $u['field'] ?? null;
                if (! $field || ! in_array($field, ['nama', 'deskripsi', 'pernyataan_standar', 'strategi_pencapaian', 'kode'])) {
                    continue;
                }
                $updates[$field] = $u['nilai_baru'] ?? null;
            }
            if (!empty($updates)) {
                $standar->update($updates);
            }

            $req->update([
                'status'            => 'diterapkan',
                'diterapkan_at'     => now(),
                'snapshot_versi_id' => $snapshot->id,
            ]);

            return $standar->fresh();
        });
    }

    public function restore(StandarVersiHistory $history): StandarMutu
    {
        return DB::transaction(function () use ($history) {
            $standar = $history->standarMutu;
            $snapshot = $history->snapshot ?? [];
            $allowed = ['kategori', 'kelompok', 'kode', 'nama', 'deskripsi', 'pernyataan_standar', 'strategi_pencapaian', 'pic_unit_id'];
            $standar->update(array_intersect_key($snapshot, array_flip($allowed)));
            return $standar->fresh();
        });
    }

    protected function bumpVersion(string $current): string
    {
        if (preg_match('/^(\d+)\.(\d+)$/', $current, $m)) {
            return $m[1] . '.' . ((int) $m[2] + 1);
        }
        return $current . '.1';
    }
}
