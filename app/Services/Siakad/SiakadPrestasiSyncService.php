<?php

namespace App\Services\Siakad;

use App\Models\Document;
use App\Models\PrestasiMahasiswa;
use App\Models\ProgramStudi;
use App\Services\DocumentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Sinkronkan prestasi mahasiswa dari SIAKAD ke tabel lokal prestasi_mahasiswas,
 * dan salin PERMANEN tiap berkas bukti baru ke Pusat Arsip (Document) — bukan
 * di-proxy live, supaya tetap ada riwayatnya & tak gantung ke ketersediaan SIAKAD.
 */
class SiakadPrestasiSyncService
{
    public function __construct(
        protected SiakadClient $client,
        protected DocumentService $documents,
    ) {}

    public function isConfigured(): bool
    {
        return $this->client->isConfigured();
    }

    /**
     * @return array{diisi:int, dilewati:int, bukti_baru:int, error:?string}
     */
    public function sync(?string $prodiId = null, ?int $tahunMulai = null, ?int $tahunAkhir = null): array
    {
        $hasil = ['diisi' => 0, 'dilewati' => 0, 'bukti_baru' => 0, 'error' => null];

        if (!$this->isConfigured()) {
            $hasil['error'] = 'Konektor SIAKAD belum dikonfigurasi.';
            return $hasil;
        }

        try {
            $rows = $this->client->get('/api/integrasi/prestasi', [
                'prodiId' => $prodiId, 'tahunMulai' => $tahunMulai, 'tahunAkhir' => $tahunAkhir,
            ]);
        } catch (SiakadException $e) {
            $hasil['error'] = $e->getMessage();
            return $hasil;
        }

        $prodiByKode = ProgramStudi::pluck('id', 'kode');

        foreach ($rows as $row) {
            try {
                $prodiId2 = $prodiByKode[$row['prodiKode'] ?? ''] ?? null;

                $rec = PrestasiMahasiswa::updateOrCreate(
                    ['siakad_id' => $row['id']],
                    [
                        'nim'              => $row['nim'] ?? null,
                        'nama'             => $row['nama'] ?? null,
                        'program_studi_id' => $prodiId2,
                        'prodi_kode'       => $row['prodiKode'] ?? null,
                        'prodi_nama'       => $row['prodiNama'] ?? null,
                        'kegiatan'         => $row['kegiatan'] ?? '',
                        'kategori'         => $row['kategori'] ?? null,
                        'tahun'            => $row['tahun'] ?? null,
                        'tingkat'          => $row['tingkat'] ?? null,
                        'peringkat'        => $row['peringkat'] ?? null,
                        'penyelenggara'    => $row['penyelenggara'] ?? null,
                        'jenis'            => $row['jenis'] ?? null,
                        'last_synced_at'   => now(),
                    ]
                );
                $hasil['diisi']++;

                // Salin bukti yang belum pernah diunduh (cek by nama_file, sumber tak punya versi/etag).
                $existing = $rec->documents()->pluck('nama_file')->filter()->all();
                foreach ((array) ($row['bukti'] ?? []) as $b) {
                    if (in_array($b['nama'] ?? null, $existing, true)) continue; // sudah ada

                    $hasil['bukti_baru'] += $this->salinBukti($rec, $b) ? 1 : 0;
                }
            } catch (\Throwable $e) {
                $hasil['dilewati']++;
            }
        }

        return $hasil;
    }

    /** Unduh satu berkas bukti dari SIAKAD & simpan sbg Document di Pusat Arsip. */
    private function salinBukti(PrestasiMahasiswa $rec, array $bukti): bool
    {
        if (empty($bukti['url'])) return false;

        try {
            $file = $this->client->download($bukti['url']);
        } catch (SiakadException) {
            return false;
        }

        $namaFile = $bukti['nama'] ?? 'bukti';
        $tmpPath = tempnam(sys_get_temp_dir(), 'siakad_bukti_');
        file_put_contents($tmpPath, $file['content']);

        try {
            $uploaded = new UploadedFile($tmpPath, $namaFile, $bukti['contentType'] ?? $file['mime'], null, true);

            DB::transaction(function () use ($uploaded, $rec, $namaFile) {
                $this->documents->upload($uploaded, [
                    'nama'      => "Bukti Prestasi — {$rec->kegiatan}" . ($rec->nama ? " ({$rec->nama})" : ''),
                    'nama_file' => $namaFile,
                    'tipe'      => 'prestasi_mahasiswa',
                    'status'    => 'approved',
                    'is_public' => false,
                    'shared_all' => true,
                    'unit_kerja_id' => $rec->programStudi?->unit_kerja_id,
                ], $rec);
            });

            return true;
        } finally {
            @unlink($tmpPath);
        }
    }
}
