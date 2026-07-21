<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            UnitKerjaSeeder::class,
            UnitPendukungSeeder::class,
            AkreditasiInstrumentSeeder::class,
            UserSeeder::class,
            ProgramStudiSeeder::class,
            InstrumentIndicatorSeeder::class,
            TahunAkademikSeeder::class,
            VisiMisiSeeder::class,
            RipSeeder::class,
            RenstraSeeder::class,
            RenopSeeder::class,
            DokumenMutuTemplateSeeder::class,
            SnDiktiSeeder::class,
            StandarMutuTazkiaSeeder::class,       // katalog Standar Mutu resmi Tazkia (Permendiktisaintek 39/2025, Rev.0 22 Nov 2025)
            StandarPernyataanTazkiaSeeder::class,   // Stage 2: detail pernyataan+indikator per standar
            StrukturInstitusiTazkiaSeeder::class, // struktur fakultas/prodi + pemetaan lembaga akreditasi
            SasaranMutuLinkSeeder::class,         // Sasaran Mutu → Standar Mutu + Indikator Akreditasi
            LamembaAlignmentSeeder::class,        // alignment LAMEMBA end-to-end (metode skor + mapping)
            LembagaIndikatorSeeder::class,        // indikator BAN-PT IAPT, LAMDIK, LAMSOSHUM + mapping
            LkpsMetrikSeeder::class,              // metrik LKPS (PDDikti) + formula/ambang indikator auto_lkps
            JabatanAkademikSeeder::class,         // metrik + indikator Jabatan Akademik DTPS (Lektor ke atas) dari SISTER
            LamdikMatrixSeeder::class,            // lengkapi indikator auto-skor LAMDIK (rasio dosen, %doktor, riset/PkM/publikasi)
            LamsoshumMatrixSeeder::class,         // lengkapi indikator auto-skor LAMSOSHUM (idem, prodi sosial-humaniora)
            BanptMatrixSeeder::class,             // lengkapi indikator auto-skor BAN-PT IAPS 5.0 (produktivitas riset)
            AmiLingkupSeeder::class,              // template Lingkup Audit AMI (Tabel 1 Panduan AMI Tazkia 2025)
            IndikatorRentangSeeder::class,        // rentang_tahun per indikator (TS/3thn/5thn) sesuai pola matriks
            StandarPicSeeder::class,              // PIC Penetapan & Pelaksanaan per standar (penggerak eligibilitas MONEV & auto-scope auditi AMI)
            StandarDetailSeeder::class,           // indikator placeholder (preferensi-AI) — diganti per standar oleh StandarIndikatorPdfSeeder
            StandarIndikatorPdfSeeder::class,     // indikator RESMI dari PDF Standar Mutu Tazkia (override per standar, klasifikasi dokumen/kuantitatif)
            StandarPernyataanPdfSeeder::class,    // pernyataan isi standar (bagian 5) RESMI dari PDF (override per standar; PDK.01 dari seeder ABCD lama)
            StandarRationaleSeeder::class,        // pernyataan_standar (header) = kalimat pembuka Rationale PDF (17 standar TAZ)
        ]);

        // Koreksi ambang & satuan indikator akreditasi agar SESUAI matriks resmi LAM
        // (keketatan, rasio dosen rentang, %doktor, dll). Dijalankan SETELAH matrix seeder.
        \Illuminate\Support\Facades\Artisan::call('akreditasi:perbaiki-ambang');
    }
}
