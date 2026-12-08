<?php

namespace App\Livewire\Akreditasi\Proses;

use App\Models\DosenSkOverride;
use App\Models\LkpsTable;
use App\Services\DocumentService;
use App\Services\Sister\SisterSyncService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class LkpsEditor extends Component
{
    use WithFileUploads;

    public LkpsTable $tabel;

    public string $nomor_tabel = '';
    public string $nama = '';
    public string $keterangan = '';
    public array $headers = [];
    public array $data_baris = [];

    // Lampiran SK (relevan utk Tabel 1 & 2 DKPS LAMEMBA — profil dosen)
    public bool $isTabelStatusDosen = false;
    public int $statusColIdx = -1;
    public int $jabatanColIdx = -1;
    public int $akademisiColIdx = -1;
    public int $pendMagisterColIdx = -1;
    public int $pendDoktorColIdx = -1;
    public int $sertifikatPendidikColIdx = -1;
    public int $nidnColIdx = -1;
    public int $namaColIdx = -1;
    public array $namaNidnMap = []; // fallback utk tabel tanpa kolom NIDN sendiri (mis. Tabel 2) — dari Tabel 1 proses yg sama. HARUS public: Livewire cuma persist properti public antar request (wire:click = request terpisah dari saat halaman dimuat).
    public bool $showSkModal = false;
    public string $skJenis = 'status'; // 'status'|'jabatan'|'akademisi'|'ijazah' — lihat SisterSyncService::JENIS_DOKUMEN_KEYWORD
    public string $skNidn = '';
    public string $skNamaDosen = '';
    public ?array $skInfo = null; // ['sumber'=>'override'|'sister', 'nama_file'=>, 'tanggal'=>]
    public array $skIjazahList = []; // dipakai jenis='ijazah' saat tanpa override: bisa >1 dokumen
    public $skUploadFile = null;

    public function mount(LkpsTable $tabel): void
    {
        $tabel->loadMissing('proses.instrument');
        abort_unless(auth()->user()->canManageAkreditasiProdi($tabel->proses->program_studi_id), 403);
        $this->tabel       = $tabel->load('proses.programStudi');
        $this->nomor_tabel = $tabel->nomor_tabel;
        $this->nama        = $tabel->nama;
        $this->keterangan  = $tabel->keterangan ?? '';
        $this->headers     = $tabel->headers ?? [['nama' => 'Kolom 1', 'lebar' => 200]];
        $this->data_baris  = $tabel->data_baris ?? [];

        $this->isTabelStatusDosen = $this->tabel->proses->instrument?->kode === 'lamemba' && in_array($this->tabel->nomor_tabel, ['1', '2'], true);
        if ($this->isTabelStatusDosen) {
            foreach ($this->headers as $i => $h) {
                $nama = mb_strtolower((string) ($h['nama'] ?? ''));
                if (str_contains($nama, 'status')) $this->statusColIdx = $i;
                if (str_contains($nama, 'jabatan akademik')) $this->jabatanColIdx = $i;
                if (str_contains($nama, 'akademisi')) $this->akademisiColIdx = $i;
                if (str_contains($nama, 'magister')) $this->pendMagisterColIdx = $i;
                if (str_contains($nama, 'doktor')) $this->pendDoktorColIdx = $i;
                if (str_contains($nama, 'sertifikat pendidik')) $this->sertifikatPendidikColIdx = $i;
                if (str_contains($nama, 'nidn')) $this->nidnColIdx = $i;
                if (str_contains($nama, 'nama dosen')) $this->namaColIdx = $i;
            }
            $this->isTabelStatusDosen = $this->namaColIdx >= 0;

            // Tabel 2 tak punya kolom NIDN sendiri — ambil dari Tabel 1 proses yg sama (roster sumbernya identik).
            if ($this->isTabelStatusDosen && $this->nidnColIdx < 0) {
                $t1 = LkpsTable::where('akreditasi_proses_id', $this->tabel->akreditasi_proses_id)->where('nomor_tabel', '1')->first();
                if ($t1) {
                    $t1NamaIdx = -1; $t1NidnIdx = -1;
                    foreach (($t1->headers ?? []) as $i => $h) {
                        $hn = mb_strtolower((string) ($h['nama'] ?? ''));
                        if (str_contains($hn, 'nama dosen')) $t1NamaIdx = $i;
                        if (str_contains($hn, 'nidn')) $t1NidnIdx = $i;
                    }
                    if ($t1NamaIdx >= 0 && $t1NidnIdx >= 0) {
                        foreach (($t1->data_baris ?? []) as $r) {
                            $nm = trim((string) ($r[$t1NamaIdx] ?? ''));
                            if ($nm !== '') $this->namaNidnMap[$nm] = trim((string) ($r[$t1NidnIdx] ?? ''));
                        }
                    }
                }
            }
        }
    }

    /** NIDN baris: langsung dari kolom NIDN tabel ini, atau fallback peta nama→NIDN dari Tabel 1. */
    protected function resolveNidn(int $row): string
    {
        if ($this->nidnColIdx >= 0) return trim((string) ($this->data_baris[$row][$this->nidnColIdx] ?? ''));
        $nama = trim((string) ($this->data_baris[$row][$this->namaColIdx] ?? ''));
        return $this->namaNidnMap[$nama] ?? '';
    }

    public function addHeader(): void
    {
        $this->headers[] = ['nama' => 'Kolom ' . (count($this->headers) + 1), 'lebar' => 200];
        // Tambah kolom kosong di setiap baris yang ada
        foreach ($this->data_baris as &$baris) {
            $baris[] = '';
        }
    }

    public function removeHeader(int $idx): void
    {
        if (count($this->headers) <= 1) return;
        unset($this->headers[$idx]);
        $this->headers = array_values($this->headers);
        // Hapus kolom dari setiap baris
        foreach ($this->data_baris as &$baris) {
            unset($baris[$idx]);
            $baris = array_values($baris);
        }
    }

    public function updateHeaderNama(int $idx, string $nama): void
    {
        if (isset($this->headers[$idx])) {
            $this->headers[$idx]['nama'] = $nama;
        }
    }

    public function addBaris(): void
    {
        $this->data_baris[] = array_fill(0, count($this->headers), '');
    }

    public function removeBaris(int $idx): void
    {
        unset($this->data_baris[$idx]);
        $this->data_baris = array_values($this->data_baris);
    }

    public function updateCell(int $row, int $col, string $value): void
    {
        if (! isset($this->data_baris[$row])) {
            $this->data_baris[$row] = array_fill(0, count($this->headers), '');
        }
        $this->data_baris[$row][$col] = $value;
    }

    // ── Lampiran SK Dosen (Tabel 1 DKPS) ──

    public function openSkModal(int $row, string $jenis = 'status'): void
    {
        $this->resetValidation();
        $this->skUploadFile = null;
        $this->skJenis = $jenis;
        $this->skIjazahList = [];
        $this->skNidn = $this->resolveNidn($row);
        $this->skNamaDosen = trim((string) ($this->data_baris[$row][$this->namaColIdx] ?? ''));

        $override = $this->skNidn !== '' ? DosenSkOverride::where('nidn', $this->skNidn)->where('jenis', $jenis)->with('document')->first() : null;
        if ($override && $override->document) {
            $this->skInfo = ['sumber' => 'override', 'nama_file' => $override->document->nama_file, 'tanggal' => $override->created_at->format('d-m-Y')];
        } elseif ($jenis === 'ijazah') {
            $this->skInfo = null;
            $this->skIjazahList = $this->skNidn !== '' ? app(SisterSyncService::class)->cariIjazahList($this->skNidn) : [];
        } else {
            $sk = $this->skNidn !== '' ? app(SisterSyncService::class)->cariSkDosen($this->skNidn, $jenis) : null;
            $this->skInfo = $sk ? ['sumber' => 'sister', 'nama_file' => $sk['nama_file'], 'tanggal' => substr((string) $sk['tanggal_upload'], 0, 10)] : null;
        }

        $this->showSkModal = true;
    }

    public function uploadSkOverride(): void
    {
        $this->validate(['skUploadFile' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240']);
        if ($this->skNidn === '') return;

        $label = match ($this->skJenis) {
            'jabatan'   => 'SK Jabatan Fungsional',
            'akademisi' => 'Sertifikat Pendidik (Serdos)',
            'ijazah'    => 'Ijazah',
            default     => 'SK Dosen',
        };
        $doc = app(DocumentService::class)->upload($this->skUploadFile, [
            'nama' => "{$label} - {$this->skNamaDosen} ({$this->skNidn})",
            'tipe' => 'sk_dosen',
        ]);

        DosenSkOverride::updateOrCreate(
            ['nidn' => $this->skNidn, 'jenis' => $this->skJenis],
            ['document_id' => $doc->id, 'uploaded_by' => auth()->id()]
        );

        $this->skUploadFile = null;
        $this->skInfo = ['sumber' => 'override', 'nama_file' => $doc->nama_file, 'tanggal' => now()->format('d-m-Y')];
        session()->flash('success', 'SK pengganti berhasil diunggah.');
    }

    public function removeSkOverride(): void
    {
        DosenSkOverride::where('nidn', $this->skNidn)->where('jenis', $this->skJenis)->delete();
        if ($this->skJenis === 'ijazah') {
            $this->skInfo = null;
            $this->skIjazahList = app(SisterSyncService::class)->cariIjazahList($this->skNidn);
        } else {
            $sk = app(SisterSyncService::class)->cariSkDosen($this->skNidn, $this->skJenis);
            $this->skInfo = $sk ? ['sumber' => 'sister', 'nama_file' => $sk['nama_file'], 'tanggal' => substr((string) $sk['tanggal_upload'], 0, 10)] : null;
        }
        session()->flash('success', 'Pengganti dihapus — kembali memakai dokumen dari SISTER.');
    }

    public function save()
    {
        abort_unless(auth()->user()->canManageAkreditasiProdi($this->tabel->proses->program_studi_id), 403);
        $this->validate([
            'nomor_tabel' => 'required|string|max:50',
            'nama'        => 'required|string|max:255',
            'keterangan'  => 'nullable|string|max:2000',
        ]);

        $this->tabel->update([
            'nomor_tabel'     => $this->nomor_tabel,
            'nama'            => $this->nama,
            'keterangan'      => $this->keterangan ?: null,
            'headers'         => $this->headers,
            'data_baris'      => $this->data_baris,
            'last_edited_by'  => auth()->id(),
        ]);

        session()->flash('success', 'Tabel LKPS disimpan.');
        return redirect()->route('akreditasi.proses.show', $this->tabel->akreditasi_proses_id);
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.akreditasi.proses.lkps-editor');
    }
}
