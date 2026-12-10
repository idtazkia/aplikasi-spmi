<?php

namespace Tests\Feature;

use App\Livewire\Akreditasi\Prediksi;
use App\Models\AccreditationScore;
use App\Models\AkreditasiInstrument;
use App\Models\IndicatorAchievement;
use App\Models\InstrumentCriteria;
use App\Models\InstrumentIndicator;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regresi bugfix "diskon ganda bobot" (lihat memory akreditasi-prediksi-bobot-bugfix):
 * rumus skor HARUS menormalkan bobot kriteria/indikator pakai SHARE AKTUAL (bobot/Σbobot),
 * bukan menganggap Σbobot selalu 100 — karena matriks LAM diseed bertahap (indikator
 * ditambah belakangan) membuat Σbobot acap ≠ 100 pada data nyata. Fixture di bawah
 * sengaja memakai Σbobot kriteria = 120 (≠100) utk mengunci invarian ini.
 */
class AkreditasiPrediksiScoringTest extends TestCase
{
    /** @return array{0: AkreditasiInstrument, 1: ProgramStudi, 2: InstrumentIndicator, 3: InstrumentIndicator} */
    private function buatFixture(): array
    {
        $instrument = AkreditasiInstrument::create([
            'nama' => 'Instrumen Uji', 'kode' => 'uji-' . uniqid(), 'level' => 'program_studi',
            'lembaga' => 'UJI', 'skor_maksimal' => 100, 'metode_penilaian' => 'weighted',
            'grade_thresholds' => ['terakreditasi' => 50], 'gate_no_zero' => false, 'is_active' => true,
        ]);

        // Σbobot kriteria = 30 + 90 = 120 ≠ 100 — kondisi nyata yg memicu bug lama.
        $c1 = InstrumentCriteria::create(['akreditasi_instrument_id' => $instrument->id, 'kode' => 'C1', 'nama' => 'Kriteria 1', 'bobot' => 30, 'urutan' => 1]);
        $c2 = InstrumentCriteria::create(['akreditasi_instrument_id' => $instrument->id, 'kode' => 'C2', 'nama' => 'Kriteria 2', 'bobot' => 90, 'urutan' => 2]);

        $ind1 = InstrumentIndicator::create(['instrument_criteria_id' => $c1->id, 'kode' => 'C1.1', 'nama' => 'Indikator 1', 'bobot' => 100, 'skor_maks' => 4, 'metode_skor' => 'rubrik', 'is_arsip' => false, 'urutan' => 1]);
        $ind2 = InstrumentIndicator::create(['instrument_criteria_id' => $c2->id, 'kode' => 'C2.1', 'nama' => 'Indikator 2', 'bobot' => 100, 'skor_maks' => 4, 'metode_skor' => 'rubrik', 'is_arsip' => false, 'urutan' => 1]);

        $unitKerjaId = \App\Models\UnitKerja::where('tipe_unit', 'program_studi')->value('id');
        $prodi = ProgramStudi::create([
            'unit_kerja_id' => $unitKerjaId, 'akreditasi_instrument_id' => $instrument->id,
            'nama' => 'Prodi Uji ' . uniqid(), 'jenjang' => 's1', 'is_active' => true,
        ]);

        return [$instrument, $prodi, $ind1, $ind2];
    }

    private function hitung(ProgramStudi $prodi, int $taId): AccreditationScore
    {
        $admin = User::where('email', 'admin@tazkia.ac.id')->firstOrFail();

        Livewire::actingAs($admin)->test(Prediksi::class)
            ->set('scope', 'prodi')
            ->set('prodiId', $prodi->id)
            ->set('taId', $taId)
            ->call('hitungPrediksi');

        return AccreditationScore::where('program_studi_id', $prodi->id)->latest('id')->firstOrFail();
    }

    public function test_full_achievement_scores_100_percent_despite_bobot_not_summing_to_100(): void
    {
        [$instrument, $prodi, $ind1, $ind2] = $this->buatFixture();
        $taId = TahunAkademik::value('id');

        $admin = User::where('email', 'admin@tazkia.ac.id')->firstOrFail();
        foreach ([$ind1, $ind2] as $ind) {
            IndicatorAchievement::create([
                'instrument_indicator_id' => $ind->id, 'program_studi_id' => $prodi->id,
                'tahun_akademik_id' => $taId, 'skor' => 4, 'metode' => 'manual', 'created_by' => $admin->id,
            ]);
        }

        $score = $this->hitung($prodi, $taId);

        $this->assertEqualsWithDelta(100.0, (float) $score->persentase, 0.01);
        $this->assertEqualsWithDelta(100.0, (float) $score->total_skor, 0.01);
        $this->assertSame('Terakreditasi', $score->prediksi_peringkat);
    }

    public function test_partial_achievement_reflects_criteria_share_not_raw_bobot(): void
    {
        [$instrument, $prodi, $ind1, $ind2] = $this->buatFixture();
        $taId = TahunAkademik::value('id');

        // Kriteria 1 (bobot 30) penuh, Kriteria 2 (bobot 90) nol → share C1 = 30/120 = 25%.
        $admin = User::where('email', 'admin@tazkia.ac.id')->firstOrFail();
        IndicatorAchievement::create([
            'instrument_indicator_id' => $ind1->id, 'program_studi_id' => $prodi->id,
            'tahun_akademik_id' => $taId, 'skor' => 4, 'metode' => 'manual', 'created_by' => $admin->id,
        ]);
        IndicatorAchievement::create([
            'instrument_indicator_id' => $ind2->id, 'program_studi_id' => $prodi->id,
            'tahun_akademik_id' => $taId, 'skor' => 0, 'metode' => 'manual', 'created_by' => $admin->id,
        ]);

        $score = $this->hitung($prodi, $taId);

        $this->assertEqualsWithDelta(25.0, (float) $score->persentase, 0.01);
        $this->assertEqualsWithDelta(25.0, (float) $score->total_skor, 0.01);
    }
}
