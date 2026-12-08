<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Renop extends Model
{
    use LogsActivity;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $fillable = [
        'renstra_id',
        'unit_kerja_id',
        'tahun_akademik_id',
        'nama',
        'deskripsi',
        'status',
        'created_by',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn ($e) => "Renop {$e}");
    }

    public function renstra()
    {
        return $this->belongsTo(Renstra::class);
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function tahunAkademik()
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function sasaranMutus()
    {
        return $this->hasMany(SasaranMutu::class);
    }

    /**
     * Renstra yang relevan bagi unit Renop ini: Renstra Universitas aktif (berlaku untuk semua
     * unit) + Renstra Fakultas induk unit ini bila ada (unit di bawah fakultas mewarisi sasaran
     * strategis fakultasnya juga). Unit non-fakultas yang tak punya fakultas induk hanya
     * mewarisi Renstra Universitas.
     */
    public function renstraRelevan(): \Illuminate\Support\Collection
    {
        $renstras = collect();

        $univ = Renstra::whereNull('parent_renstra_id')->where('status', 'aktif')
            ->orderByDesc('tahun_awal')->first();
        if ($univ) $renstras->push($univ);

        // Susuri unit ke atas sampai ketemu unit bertipe fakultas (atau habis).
        $unit = $this->unitKerja;
        while ($unit) {
            if ($unit->tipe_unit === 'fakultas') {
                $fakultas = Renstra::whereNotNull('parent_renstra_id')
                    ->where('unit_kerja_id', $unit->id)->where('status', 'aktif')
                    ->orderByDesc('tahun_awal')->first();
                if ($fakultas) $renstras->push($fakultas);
                break;
            }
            $unit = $unit->parent;
        }

        return $renstras;
    }

    /**
     * Sinkronkan butir Renop dari IKU Renstra (Universitas + Fakultas induk bila ada) yang berada
     * di bawah Sasaran Strategis yang menunjuk unit ini sebagai PIC — SATU-SATUNYA sumber butir
     * Renop (Standar Mutu tidak digenerate lagi; Monev/AMI sudah independen mengevaluasi Standar
     * langsung). Granularitas SATU BUTIR = SATU IKU (bukan satu Sasaran Strategis) — krn satu
     * Sasaran bisa punya >1 IKU dgn target/satuan berbeda, sedangkan butir cuma py satu field
     * target_nilai/satuan. sasaran_strategis_id tetap disimpan di tiap butir utk pengelompokan.
     * Idempoten: hanya membuat butir utk IKU yang belum ada. Target diwarisi dari IKU
     * (target_tahunan tahun berjalan, jatuh ke target dasar) — masih bisa diedit manual via
     * SasaranMutu::target_nilai bila unit ingin menyesuaikan.
     */
    public function generateButirDariSasaranStrategis(?int $createdBy = null): int
    {
        $renstraIds = $this->renstraRelevan()->pluck('id');
        if ($renstraIds->isEmpty()) return 0;

        $sasarans = \App\Models\SasaranStrategis::whereIn('renstra_id', $renstraIds)
            ->whereHas('picUnits', fn ($q) => $q->where('unit_kerjas.id', $this->unit_kerja_id))
            ->with('ikus')
            ->get();

        $existingIkuIds = $this->sasaranMutus()->whereNotNull('iku_id')
            ->pluck('iku_id')->map(fn ($i) => (int) $i)->all();

        $tahun = (int) ($this->tahunAkademik?->tahun_mulai ?? 0);

        $dibuat = 0;
        foreach ($sasarans as $s) {
            foreach ($s->ikus as $iku) {
                if (in_array((int) $iku->id, $existingIkuIds, true)) continue;
                $target = $iku->target_tahunan[(string) $tahun] ?? $iku->target;
                \App\Models\SasaranMutu::create([
                    'renop_id'             => $this->id,
                    'sasaran_strategis_id' => $s->id,
                    'iku_id'               => $iku->id,
                    'judul'                => $iku->nama,
                    'deskripsi'            => $s->deskripsi,
                    // target_tahunan tersimpan sbg string berimbuhan satuan (mis. "60%"), bukan angka
                    // murni — cast (float) mengekstrak bagian numerik di depan, konsisten dgn
                    // AkreditasiScoreService::dariIku() yg juga pakai cara ini.
                    'target_nilai'         => $target !== null && $target !== '' ? (float) $target : null,
                    'satuan'               => $iku->satuan,
                    'created_by'           => $createdBy ?? auth()->id(),
                ]);
                $dibuat++;
            }
        }

        return $dibuat;
    }
}
