<?php

namespace Database\Seeders;

use App\Models\StandarMutu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Restrukturisasi katalog Standar Mutu TA 2026/2027 sesuai naskah final
 * 5 dokumen "Standar_Mutu_*_FINAL_v2.x.xlsx" (ditetapkan Rektor 2 Desember 2026):
 * - 2 kode di-rename (standar yang sama, kode & PIC disesuaikan struktur unit terbaru)
 * - 1 kode dirapikan formatnya (hyphen -> dot, konsisten pola TAZ-XXX.SM.NN)
 * - 1 standar dihapus (Standar Pemasaran, tidak dilanjutkan TA 2026/2027)
 * - 5 standar baru (Keuangan, Ketenagaan, Sarana Prasarana & K3, Sistem Informasi, Kemahasiswaan)
 *
 * Idempotent: aman dijalankan ulang (cek kode sebelum rename/buat baru).
 */
class StandarMutuRestrukturisasi2026Seeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // Kode berubah format saja (konten/PIC sama persis).
            $this->rename('TAZ-HUM.SM.01', 'TAZ-KJM.SM.01');
            $this->rename('TAZ-PST-SM.01', 'TAZ-PST.SM.01');

            // Rename + PIC Pelaksanaan pindah dari Humas & Marketing (28) ke Admisi dan Sales (34),
            // sesuai PIC utama "ADS" pada dokumen Rekap Standar UIT 2026/2027.
            $this->renameDenganPicBaru('TAZ-HUM.SM.03', 'TAZ-ADS.SM.01', unitKerjaId: 34);

            // Tidak dilanjutkan TA 2026/2027 (konfirmasi user) — soft delete, snapshot tersimpan
            // otomatis via LogsDeletionSnapshot, bukan hard delete.
            $this->hapusJikaAda('TAZ-HUM.SM.02');

            $this->buatBaru('TAZ-KEU.SM.01', 'Standar Keuangan', 'keuangan_sarpras', 'keuangan', unitKerjaId: 23);
            $this->buatBaru('TAZ-SDM.SM.01', 'Standar Ketenagaan', 'sdm', 'ketenagaan', unitKerjaId: 22);
            $this->buatBaru('TAZ-UMU.SM.01', 'Standar Sarana Prasarana & K3', 'keuangan_sarpras', 'sarpras_k3', unitKerjaId: 25);
            $this->buatBaru('TAZ-IT.SM.01', 'Standar Sistem Informasi & Tata Kelola Data', 'sistem_informasi', 'it', unitKerjaId: 21);
            $this->buatBaru('TAZ-MHS.SM.01', 'Standar Kemahasiswaan', 'mahasiswa', 'kemahasiswaan', unitKerjaId: 29);
        });
    }

    private function rename(string $dari, string $ke): void
    {
        StandarMutu::where('kode', $dari)->update(['kode' => $ke]);
    }

    private function renameDenganPicBaru(string $dari, string $ke, int $unitKerjaId): void
    {
        $s = StandarMutu::where('kode', $dari)->first();
        if (!$s) return;

        $unitLama = $s->pic_unit_id;
        $s->update(['kode' => $ke, 'unit_kerja_id' => $unitKerjaId, 'pic_unit_id' => $unitKerjaId]);

        DB::table('standar_mutu_pics')
            ->where('standar_mutu_id', $s->id)
            ->where('peran', 'pelaksanaan')
            ->where('unit_kerja_id', $unitLama)
            ->update(['unit_kerja_id' => $unitKerjaId]);
    }

    private function hapusJikaAda(string $kode): void
    {
        StandarMutu::where('kode', $kode)->get()->each->delete();
    }

    private function buatBaru(string $kode, string $nama, string $kelompok, string $subKelompok, int $unitKerjaId): void
    {
        if (StandarMutu::withTrashed()->where('kode', $kode)->exists()) return;

        $urutan = (int) (StandarMutu::withTrashed()->max('urutan') ?? 0) + 1;
        $createdBy = \App\Models\User::where('email', 'admin@tazkia.ac.id')->value('id');

        $standar = StandarMutu::create([
            'unit_kerja_id' => $unitKerjaId,
            'kategori'      => 'tambahan_pt',
            'tahun'         => 2025,
            'kelompok'      => $kelompok,
            'sub_kelompok'  => $subKelompok,
            'urutan'        => $urutan,
            'nama'          => $nama,
            'kode'          => $kode,
            'pic_unit_id'   => $unitKerjaId,
            'created_by'    => $createdBy,
        ]);

        $now = now();
        foreach (['penetapan', 'pelaksanaan'] as $peran) {
            DB::table('standar_mutu_pics')->insertOrIgnore([
                'standar_mutu_id' => $standar->id,
                'unit_kerja_id'   => $unitKerjaId,
                'peran'           => $peran,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        }
    }
}
