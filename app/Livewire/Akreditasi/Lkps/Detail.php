<?php

namespace App\Livewire\Akreditasi\Lkps;

use App\Models\ProgramStudi;
use App\Services\Pddikti\PddiktiSyncService;
use App\Services\Sister\SisterSyncService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Detail extends Component
{
    public ProgramStudi $prodi;
    public string $kode;
    public string $jenis = '';   // mahasiswa | dosen | portofolio
    public string $judul = '';
    public array $rows = [];
    public ?string $error = null;

    #[Url(as: 'q')]
    public string $search = '';

    public const METRIK_PDDIKTI = ['JML_MHS_AKTIF', 'JML_DOSEN_TETAP', 'JML_DOSEN_S3'];
    public const METRIK_SISTER  = ['JML_PUBLIKASI', 'JML_PENELITIAN', 'JML_PKM', 'JML_DOSEN_LEKTOR', 'JML_DOSEN_SERDOS'];
    public const METRIK_PMB     = ['JML_DITERIMA', 'JML_PENDAFTAR'];

    public function mount(ProgramStudi $prodi, string $kode): void
    {
        $this->prodi = $prodi;
        $this->kode = $kode;

        if (!in_array($kode, [...self::METRIK_PDDIKTI, ...self::METRIK_SISTER, ...self::METRIK_PMB], true)) {
            abort(404);
        }

        $this->jenis = match (true) {
            $kode === 'JML_DOSEN_LEKTOR'               => 'jabatan',
            $kode === 'JML_DOSEN_SERDOS'               => 'serdos',
            in_array($kode, self::METRIK_PMB, true)    => 'diterima',
            $kode === 'JML_DOSEN_S3'                   => config('sister.enabled') ? 'pendidikan' : 'dosen',
            in_array($kode, self::METRIK_SISTER, true) => 'portofolio',
            $kode === 'JML_MHS_AKTIF'                  => 'mahasiswa',
            default                                    => 'dosen',
        };

        $this->judul = match ($kode) {
            'JML_MHS_AKTIF'    => 'Mahasiswa Aktif',
            'JML_DOSEN_TETAP'  => 'Dosen Tetap (Homebase)',
            'JML_DOSEN_S3'     => 'Pendidikan Terakhir Dosen',
            'JML_PUBLIKASI'    => 'Publikasi Ilmiah Dosen',
            'JML_PENELITIAN'   => 'Penelitian Dosen',
            'JML_PKM'          => 'Pengabdian kepada Masyarakat (PkM) Dosen',
            'JML_DOSEN_LEKTOR' => 'Jabatan Akademik DTPS (Lektor ke atas)',
            'JML_DOSEN_SERDOS' => 'Sertifikasi Pendidik (Serdos) DTPS',
            'JML_DITERIMA'     => 'Mahasiswa Diterima per Tahun (SPMB)',
            'JML_PENDAFTAR'    => 'Jumlah Pendaftar per Tahun (SPMB)',
            default            => 'Detail',
        };

        $this->muat();
    }

    public function muat(): void
    {
        $this->error = null;
        $this->rows = [];

        // Penerimaan (diterima) → dari SPMB (cocok by nama, tak butuh id PDDikti)
        if ($this->jenis === 'diterima') {
            if (!config('pmb.enabled')) {
                $this->error = 'Konektor SPMB belum diaktifkan.';
                return;
            }
            try {
                $this->rows = app(\App\Services\Pmb\PmbSyncService::class)->detail($this->prodi, $this->kode);
            } catch (\Throwable $e) {
                $this->error = 'Gagal mengambil data dari SPMB: ' . $e->getMessage();
            }
            return;
        }

        if (empty($this->prodi->id_prodi_pddikti)) {
            $this->error = 'Prodi belum punya ID PDDikti (untuk daftar dosen).';
            return;
        }

        // Portofolio / jabatan / serdos / pendidikan → dari SISTER
        if (in_array($this->jenis, ['portofolio', 'jabatan', 'serdos', 'pendidikan'], true)) {
            if (!config('sister.enabled')) {
                $this->error = 'Konektor SISTER belum diaktifkan.';
                return;
            }
            try {
                $svc = app(SisterSyncService::class);
                $this->rows = match ($this->jenis) {
                    'jabatan'    => $svc->detailJabatan($this->prodi),
                    'serdos'     => $svc->detailSerdos($this->prodi),
                    'pendidikan' => $svc->detailPendidikan($this->prodi),
                    default      => $svc->detailPortofolio($this->prodi, (string) config('sister.metric_queries.' . $this->kode . '.path')),
                };
            } catch (\Throwable $e) {
                $this->error = 'Gagal mengambil data dari SISTER: ' . $e->getMessage();
            }
            return;
        }

        // Mahasiswa / dosen → dari PDDikti Feeder
        if (!config('pddikti.enabled')) {
            $this->error = 'Konektor PDDikti belum diaktifkan.';
            return;
        }
        try {
            $svc = app(PddiktiSyncService::class);
            if ($this->kode === 'JML_MHS_AKTIF') {
                $this->rows = $svc->detailMahasiswa($this->prodi->id_prodi_pddikti);
            } else {
                $rows = $svc->detailDosen($this->prodi->id_prodi_pddikti);
                $this->rows = $this->kode === 'JML_DOSEN_S3'
                    ? array_values(array_filter($rows, fn ($r) => $r['s3'] === 'Ya'))
                    : $rows;
            }
        } catch (\Throwable $e) {
            $this->error = 'Gagal mengambil data dari Feeder: ' . $e->getMessage();
        }
    }

    public function render(): \Illuminate\View\View
    {
        $rows = collect($this->rows);
        if ($this->search !== '') {
            $q = mb_strtolower($this->search);
            $rows = $rows->filter(fn ($r) => str_contains(mb_strtolower(implode(' ', $r)), $q));
        }

        return view('livewire.akreditasi.lkps.detail', [
            'data'  => $rows->values()->all(),
            'total' => count($this->rows),
        ]);
    }
}
