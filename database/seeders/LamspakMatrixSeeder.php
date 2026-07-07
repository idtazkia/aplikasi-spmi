<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AkreditasiInstrument;
use App\Models\InstrumentCriteria;
use App\Models\InstrumentIndicator;

/**
 * Matriks indikator LAMSPAK — disalin dari LAMSOSHUM karena keduanya berstruktur
 * 9 kriteria identik (C1..C9, skala 400) dan KPI sebelumnya berada di rumpun yang sama.
 * Kode indikator di-prefix ulang LS- → LP-. Idempotent: indikator LAMSPAK lama dihapus dulu.
 *
 * Prasyarat: LamspakInstrumentSeeder (membuat instrumen + 9 kriteria).
 */
class LamspakMatrixSeeder extends Seeder
{
    public function run(): void
    {
        $sumber = AkreditasiInstrument::where('kode', 'lamsoshum')->first();
        $target = AkreditasiInstrument::where('kode', 'lamspak')->first();
        if (! $sumber || ! $target) {
            $this->command?->error('LAMSOSHUM/LAMSPAK belum ada. Jalankan AkreditasiInstrumentSeeder & LamspakInstrumentSeeder dulu.');
            return;
        }

        // Peta kriteria LAMSPAK by kode (C1..C9)
        $kriteriaTarget = InstrumentCriteria::where('akreditasi_instrument_id', $target->id)
            ->get()->keyBy('kode');

        // Bersihkan indikator LAMSPAK lama (idempotent)
        InstrumentIndicator::whereIn('instrument_criteria_id', $kriteriaTarget->pluck('id'))->delete();

        $fields = (new InstrumentIndicator)->getFillable();
        $jml = 0;

        $indikatorSumber = InstrumentIndicator::whereHas('criteria',
            fn ($q) => $q->where('akreditasi_instrument_id', $sumber->id)
        )->with('criteria')->orderBy('urutan')->get();

        foreach ($indikatorSumber as $src) {
            $kodeKriteria = $src->criteria->kode;            // C1..C9
            $kriteria = $kriteriaTarget->get($kodeKriteria);
            if (! $kriteria) continue;                       // kriteria tak padan, lewati

            $data = collect($src->only($fields))->toArray();
            $data['instrument_criteria_id'] = $kriteria->id;
            $data['kode'] = preg_replace('/^LS-/', 'LP-', (string) $src->kode);

            InstrumentIndicator::create($data);
            $jml++;
        }

        $this->command?->info("LAMSPAK: {$jml} indikator disalin dari LAMSOSHUM.");
    }
}
