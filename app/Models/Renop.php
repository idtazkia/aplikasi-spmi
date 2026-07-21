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

    public function standarMutus()
    {
        return $this->hasMany(StandarMutu::class, 'unit_kerja_id', 'unit_kerja_id');
    }

    /**
     * Generate/sinkronkan butir Renop dari Indikator Standar Mutu yang menjadi
     * tanggung jawab (PIC Pelaksanaan) unit ini. Idempoten: hanya membuat butir
     * untuk indikator yang belum ada. Target & strategi diwarisi dari indikator.
     * Return jumlah butir baru yang dibuat.
     */
    public function generateButirDariIndikator(?int $createdBy = null): int
    {
        // Standar Mutu stabil: ambil semua indikator yang unit ini PIC Pelaksanaan-nya.
        $indikators = \App\Models\StandarIndikator::forPicUnit($this->unit_kerja_id)->get();
        $existing   = $this->sasaranMutus()->whereNotNull('standar_indikator_id')
            ->pluck('standar_indikator_id')->map(fn ($i) => (int) $i)->all();

        $dibuat = 0;
        foreach ($indikators as $ind) {
            if (in_array((int) $ind->id, $existing, true)) continue;
            \App\Models\SasaranMutu::create([
                'renop_id'             => $this->id,
                'standar_mutu_id'      => $ind->standar_mutu_id,
                'standar_indikator_id' => $ind->id,
                'judul'                => $ind->nama,
                'target_nilai'         => is_numeric($ind->target) ? $ind->target : null,
                'satuan'               => $ind->satuan,
                'created_by'           => $createdBy ?? auth()->id(),
            ]);
            $dibuat++;
        }

        return $dibuat;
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
     * Sinkronkan butir Renop dari Sasaran Strategis Renstra (Universitas + Fakultas induk bila
     * ada) yang menunjuk unit ini sebagai PIC. Idempoten: hanya membuat butir untuk sasaran yang
     * belum ada. Butir berisi program kerja (diisi manual, sama seperti butir dari Standar Mutu);
     * tak ada target angka warisan krn Sasaran Strategis bersifat kualitatif/naratif.
     */
    public function generateButirDariSasaranStrategis(?int $createdBy = null): int
    {
        $renstraIds = $this->renstraRelevan()->pluck('id');
        if ($renstraIds->isEmpty()) return 0;

        $sasarans = \App\Models\SasaranStrategis::whereIn('renstra_id', $renstraIds)
            ->whereHas('picUnits', fn ($q) => $q->where('unit_kerjas.id', $this->unit_kerja_id))
            ->get();

        $existing = $this->sasaranMutus()->whereNotNull('sasaran_strategis_id')
            ->pluck('sasaran_strategis_id')->map(fn ($i) => (int) $i)->all();

        $dibuat = 0;
        foreach ($sasarans as $s) {
            if (in_array((int) $s->id, $existing, true)) continue;
            \App\Models\SasaranMutu::create([
                'renop_id'             => $this->id,
                'sasaran_strategis_id' => $s->id,
                'judul'                => $s->judul,
                'deskripsi'            => $s->deskripsi,
                'created_by'           => $createdBy ?? auth()->id(),
            ]);
            $dibuat++;
        }

        return $dibuat;
    }
}
