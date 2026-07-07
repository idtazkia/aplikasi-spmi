<?php

namespace App\Models\Concerns;

use Spatie\Activitylog\Models\Activity;

/**
 * Melengkapi log aktivitas Spatie saat DELETE: menyimpan SNAPSHOT PENUH konten record
 * yang dihapus ke properties['old'] (isi data sebelum dihapus).
 *
 * Spatie (versi terpasang) hanya mencatat subset `logOnly([...])` saat delete (bahkan
 * kadang kosong), jadi admin tak tahu isi lengkap yang dihapus. Trait ini mendengarkan
 * event model `deleted` — SETELAH Spatie membuat activity-nya (urutan boot trait) —
 * lalu memperkaya baris itu dengan atribut penuh (model masih memegang atribut di memori
 * meski baris DB sudah terhapus).
 */
trait LogsDeletionSnapshot
{
    public static function bootLogsDeletionSnapshot(): void
    {
        static::deleted(function ($model): void {
            try {
                $act = Activity::where('subject_type', $model->getMorphClass())
                    ->where('subject_id', $model->getKey())
                    ->where('event', 'deleted')
                    ->latest('id')->first();

                if (! $act) return; // model ini tak mencatat delete → lewati

                $snapshot = collect($model->attributesToArray())
                    ->except(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])
                    ->all();

                $props = $act->properties ?? collect();
                $act->properties = $props->put('old', $snapshot);
                $act->saveQuietly();
            } catch (\Throwable) {
                // Logging tak boleh mengganggu operasi hapus.
            }
        });
    }
}
