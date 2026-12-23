<?php

namespace App\Livewire\Ami\Pelaksanaan;

use App\Models\AmiChecklist;
use App\Models\AmiJadwal;
use App\Models\AmiTemuan;
use App\Models\AmiVisitLog;
use App\Models\SasaranMutu;
use App\Models\StandarMutu;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Show extends Component
{
    use WithFileUploads;

    public AmiJadwal $jadwal;
    public string $activeTab = 'checklist'; // checklist (absensi & dokumentasi menyatu di sini)
    public ?int $activeStandarId = null; // standar yg sedang dilihat di tab checklist

    // Absensi pelaksanaan audit (disatukan di halaman checklist)
    public array $pesertaList = [];
    public string $absensiPesan = ''; // umpan balik inline di dekat tombol Simpan Absensi

    // Upload foto dokumentasi (bisa lebih dari satu)
    public array $fotoUploads = [];

    // Checklist edit modal
    public bool $showChecklistModal = false;
    public ?int $editingChecklistId = null;
    public string $checklistPertanyaan    = '';
    public string $checklistKriteria      = '';
    public ?int $checklistStandarId       = null;
    public ?int $checklistIndikatorId     = null;

    // Checklist isi (saat audit)
    public bool $showAssessModal = false;
    public ?int $assessId = null;
    public string $assessJawaban    = '';
    public string $assessTemuan     = '';
    public string $assessStatus     = 'belum_dinilai';
    public $assessBukti = null;
    public array $assessReferensi   = []; // saran referensi (dari indikator + pernyataan) untuk auditor
    public array $assessData        = []; // meta + data MONEV untuk modal penilaian
    public string $filterPenilaian = 'semua'; // semua | belum | temuan — filter daftar butir checklist
    public string $cariButir = '';            // cari indikator/kode pada butir checklist
    public array $selectedChecklistIds = [];  // hapus massal — hanya butir berstatus belum_dinilai

    public function updatedActiveStandarId(): void { $this->selectedChecklistIds = []; }
    public function updatedFilterPenilaian(): void { $this->selectedChecklistIds = []; }
    public function updatedCariButir(): void { $this->selectedChecklistIds = []; }

    public function mount(AmiJadwal $jadwal): void
    {
        abort_unless(auth()->user()->canViewAmiPelaksanaan($jadwal), 403);
        $this->jadwal = $jadwal->load(['periode.skDocument', 'periode.korespondensiDocs', 'auditiUnit', 'leadAuditor.user', 'auditors.user']);
        // Default ke standar pertama di scope
        $scopeIds = $jadwal->scope_standar_ids ?? [];
        $this->activeStandarId = $scopeIds[0] ?? null;

        // Muat absensi tersimpan; bila belum ada, sarankan tim auditor + pimpinan auditi.
        $log = $jadwal->attendanceLog()->first();
        $this->pesertaList = $log && !empty($log->peserta)
            ? collect($log->peserta)->map(function ($p) {
                if (empty($p['user_id']) && !empty($p['nama'])) {
                    $p['user_id'] = \App\Models\User::where('nama_lengkap', $p['nama'])->value('id');
                }
                return $p;
            })->all()
            : $this->prefillPeserta();
    }

    /** Saran awal peserta absensi: tim auditor jadwal + pimpinan unit auditi. */
    protected function prefillPeserta(): array
    {
        $peserta = [];
        foreach ($this->jadwal->auditors as $a) {
            if (! $a->user) continue;
            $peserta[] = [
                'user_id' => $a->user->id,
                'nama'    => $a->user->nama_lengkap,
                'jabatan' => ($a->pivot->role ?? null) === 'lead' ? 'Ketua Auditor' : 'Anggota Auditor',
                'pihak'   => 'auditor',
            ];
        }
        $pimpinan = $this->jadwal->auditiUnit?->pimpinan();
        if ($pimpinan) {
            $peserta[] = [
                'user_id' => $pimpinan->id,
                'nama'    => $pimpinan->nama_lengkap,
                'jabatan' => 'Pimpinan ' . ($this->jadwal->auditiUnit?->nama_unit ?? 'Unit Auditi'),
                'pihak'   => 'auditi',
            ];
        }
        return $peserta;
    }

    // ─── Absensi (disatukan di halaman checklist) ───

    public function addPeserta(): void
    {
        abort_unless(auth()->user()->canConductAmi($this->jadwal), 403);
        $this->pesertaList[] = ['user_id' => null, 'nama' => '', 'jabatan' => '', 'pihak' => 'auditi'];
    }

    public function removePeserta(int $idx): void
    {
        abort_unless(auth()->user()->canConductAmi($this->jadwal), 403);
        unset($this->pesertaList[$idx]);
        $this->pesertaList = array_values($this->pesertaList);
    }

    public function saveAbsensi(): void
    {
        abort_unless(auth()->user()->canConductAmi($this->jadwal), 403);

        $peserta = collect($this->pesertaList)
            ->filter(fn ($p) => ! empty($p['user_id']))
            ->map(function ($p) {
                $user = \App\Models\User::find($p['user_id']);
                return [
                    'user_id' => (int) $p['user_id'],
                    'nama'    => $user?->nama_lengkap ?? ($p['nama'] ?? ''),
                    'jabatan' => $p['jabatan'] ?? '',
                    'pihak'   => $p['pihak'] ?? 'auditi',
                ];
            })->values()->all();

        AmiVisitLog::updateOrCreate(
            ['ami_jadwal_id' => $this->jadwal->id, 'jenis' => 'audit_visit'],
            [
                'tanggal_jam'  => $this->jadwal->tanggal_pelaksanaan ?? now(),
                'peserta'      => $peserta,
                'dicatat_oleh' => auth()->id(),
            ]
        );

        $this->absensiPesan = 'Absensi tersimpan (' . count($peserta) . ' peserta) · ' . now()->format('H:i');
        session()->flash('success', 'Absensi pelaksanaan audit disimpan (' . count($peserta) . ' peserta).');
    }

    // ─── Dokumentasi foto pelaksanaan audit ───

    /** Unggah otomatis (akumulatif) setiap kali foto dipilih — mendukung banyak foto & beberapa kali pilih. */
    public function updatedFotoUploads(): void
    {
        abort_unless(auth()->user()->canConductAmi($this->jadwal), 403);

        $files = is_array($this->fotoUploads) ? $this->fotoUploads : [$this->fotoUploads];
        $files = array_filter($files);
        if (empty($files)) return;

        $this->validate([
            'fotoUploads'   => 'array',
            'fotoUploads.*' => 'image|max:10240', // maks 10MB/foto
        ], [], ['fotoUploads.*' => 'foto']);

        $service = app(\App\Services\DocumentService::class);
        foreach ($files as $foto) {
            $service->upload($foto, [
                'nama'          => 'Dokumentasi Audit - ' . $this->jadwal->auditiUnit?->nama_unit . ' - ' . now()->format('d/m H:i:s'),
                'tipe'          => 'dokumentasi_ami',
                'unit_kerja_id' => $this->jadwal->auditi_unit_id,
                'status'        => 'approved',
            ], $this->jadwal);
        }

        $jml = count($files);
        $this->fotoUploads = [];
        session()->flash('success', "{$jml} foto dokumentasi diunggah.");
    }

    public function deleteFoto(int $documentId): void
    {
        abort_unless(auth()->user()->canConductAmi($this->jadwal), 403);
        $doc = \App\Models\Document::where('id', $documentId)
            ->where('kategori_type', AmiJadwal::class)
            ->where('kategori_id', $this->jadwal->id)
            ->where('tipe', 'dokumentasi_ami')
            ->firstOrFail();
        $doc->delete();
        session()->flash('success', 'Foto dokumentasi dihapus.');
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function setStandar(int $id): void
    {
        $this->activeStandarId = $id;
    }

    // ─── Visit log ───

    public function deleteVisit(int $id): void
    {
        abort_unless(auth()->user()->canFinalizeAmi($this->jadwal), 403);
        AmiVisitLog::findOrFail($id)->delete();
        session()->flash('success', 'Catatan visit dihapus.');
    }

    // ─── Checklist ───

    public function openChecklistCreate(): void
    {
        abort_unless(auth()->user()->canConductAmi($this->jadwal), 403);
        $this->resetValidation();
        $this->reset(['editingChecklistId', 'checklistPertanyaan', 'checklistKriteria', 'checklistIndikatorId']);
        $this->checklistStandarId = $this->activeStandarId;
        $this->showChecklistModal = true;
    }

    public function openChecklistEdit(int $id): void
    {
        abort_unless(auth()->user()->canConductAmi($this->jadwal), 403);
        $this->resetValidation();
        $c = AmiChecklist::findOrFail($id);
        $this->editingChecklistId  = $id;
        $this->checklistPertanyaan = $c->pertanyaan;
        $this->checklistKriteria   = $c->kriteria_pemenuhan ?? '';
        $this->checklistStandarId  = $c->standar_mutu_id;
        $this->checklistIndikatorId = $c->standar_indikator_id;
        $this->showChecklistModal = true;
    }

    public function generateChecklistFromIndikator(): void
    {
        abort_unless(auth()->user()->canConductAmi($this->jadwal), 403);
        if (! $this->activeStandarId) return;
        $standar = StandarMutu::find($this->activeStandarId);
        if (! $standar) return;

        // Edisi Indikator sesuai tahun akademik periode AMI ini (lihat catatan yang sama
        // di Monev\Pelaksanaan\Form::edisiIndikatorTahun) — supaya tak dobel lama+baru.
        $tsMulai = $this->jadwal->periode?->tahunAkademik?->tahun_mulai;
        $edisiTahun = ($tsMulai !== null && $tsMulai >= 2026) ? 2026 : 2025;
        $indikators = $standar->indikators()->where('tahun', $edisiTahun)->orderBy('urutan')->get();

        $count = 0;
        foreach ($indikators as $i => $ind) {
            // Skip kalau sudah ada
            $exists = AmiChecklist::where('ami_jadwal_id', $this->jadwal->id)
                ->where('standar_indikator_id', $ind->id)
                ->exists();
            if ($exists) continue;

            AmiChecklist::create([
                'ami_jadwal_id'        => $this->jadwal->id,
                'standar_mutu_id'      => $this->activeStandarId,
                'standar_indikator_id' => $ind->id,
                'pertanyaan'           => "Bagaimana pemenuhan indikator: {$ind->nama}?",
                'kriteria_pemenuhan'   => 'Target: ' . $ind->targetLabel(),
                'status_pemenuhan'     => 'belum_dinilai',
                'urutan'               => $i,
            ]);
            $count++;
        }

        session()->flash('success', "{$count} checklist di-generate dari indikator standar.");
    }

    /** Muat daftar tilik dari Template Lingkup AMI (Tabel 1 Panduan AMI Tazkia) ke standar aktif. */
    public function muatTemplateLingkup(): void
    {
        abort_unless(auth()->user()->canConductAmi($this->jadwal), 403);
        if (! $this->activeStandarId) {
            session()->flash('error', 'Pilih standar dulu, lalu muat template lingkup ke standar tersebut.');
            return;
        }

        $count = 0;
        foreach (\App\Models\AmiLingkupReferensi::where('is_active', true)->orderBy('no_lingkup')->get() as $it) {
            $exists = AmiChecklist::where('ami_jadwal_id', $this->jadwal->id)
                ->where('standar_mutu_id', $this->activeStandarId)
                ->where('pertanyaan', $it->lingkup)->exists();
            if ($exists) continue;

            AmiChecklist::create([
                'ami_jadwal_id'      => $this->jadwal->id,
                'standar_mutu_id'    => $this->activeStandarId,
                'pertanyaan'         => $it->lingkup,
                'kriteria_pemenuhan' => "Dokumen: {$it->dokumen}",
                'status_pemenuhan'   => 'belum_dinilai',
                'urutan'             => 100 + $it->no_lingkup,
            ]);
            $count++;
        }

        session()->flash('success', "{$count} butir lingkup audit dimuat dari Template Panduan AMI Tazkia 2025.");
    }

    public function saveChecklist(): void
    {
        abort_unless(auth()->user()->canConductAmi($this->jadwal), 403);
        $this->validate([
            'checklistStandarId'  => 'required|exists:standar_mutus,id',
            'checklistPertanyaan' => 'required|string|max:2000',
            'checklistKriteria'   => 'nullable|string|max:2000',
        ]);

        $data = [
            'standar_mutu_id'      => $this->checklistStandarId,
            'standar_indikator_id' => $this->checklistIndikatorId,
            'pertanyaan'           => $this->checklistPertanyaan,
            'kriteria_pemenuhan'   => $this->checklistKriteria ?: null,
        ];

        if ($this->editingChecklistId) {
            AmiChecklist::findOrFail($this->editingChecklistId)->update($data);
            session()->flash('success', 'Pertanyaan checklist diperbarui.');
        } else {
            $data['ami_jadwal_id'] = $this->jadwal->id;
            $data['status_pemenuhan'] = 'belum_dinilai';
            $data['urutan'] = AmiChecklist::where('ami_jadwal_id', $this->jadwal->id)
                ->where('standar_mutu_id', $this->checklistStandarId)
                ->max('urutan') + 1;
            AmiChecklist::create($data);
            session()->flash('success', 'Pertanyaan checklist ditambahkan.');
        }

        $this->showChecklistModal = false;
    }

    public function deleteChecklist(int $id): void
    {
        // Auditor pelaksana audit (Ketua/Anggota) atau pengelola — sama seperti tambah/edit checklist.
        abort_unless(auth()->user()->canConductAmi($this->jadwal), 403);
        AmiChecklist::findOrFail($id)->delete();
        session()->flash('success', 'Checklist dihapus.');
    }

    /** Hapus massal — hanya butir yang masih belum_dinilai (safety: filter ulang di server, bukan percaya UI). */
    public function bulkDeleteChecklist(): void
    {
        abort_unless(auth()->user()->canConductAmi($this->jadwal), 403);
        $ids = AmiChecklist::where('ami_jadwal_id', $this->jadwal->id)
            ->whereIn('id', $this->selectedChecklistIds)
            ->where('status_pemenuhan', 'belum_dinilai')
            ->pluck('id');
        $jml = $ids->count();
        AmiChecklist::whereIn('id', $ids)->delete();
        $this->selectedChecklistIds = [];
        session()->flash('success', $jml > 0 ? "{$jml} butir checklist dihapus." : 'Tidak ada butir yang dihapus.');
    }

    // ─── Penilaian (saat audit) ───

    public function openAssess(int $id): void
    {
        abort_unless(auth()->user()->canConductAmi($this->jadwal), 403);
        $this->resetValidation();
        $c = AmiChecklist::with('standarIndikator.pernyataan')->findOrFail($id);
        $this->assessId       = $id;
        $this->assessJawaban  = $c->jawaban_auditi ?? '';
        $this->assessTemuan   = $c->temuan_auditor ?? '';
        $this->assessStatus   = $c->status_pemenuhan;
        $this->assessBukti    = null;
        $this->assessReferensi = $this->kumpulkanReferensi($c);

        // Data untuk header modal + panel "Klaim Auditi / Detail MONEV".
        $mv = $c->standar_indikator_id
            ? \App\Models\MonevPelaksanaan::with('buktiDokumen')
                ->where('unit_kerja_id', $this->jadwal->auditi_unit_id)
                ->where('standar_indikator_id', $c->standar_indikator_id)
                ->orderByDesc('tanggal_monev')->first()
            : null;

        $this->assessData = [
            'pertanyaan'  => $c->pertanyaan,
            'ind_kode'    => $c->standarIndikator?->kode,
            'kriteria'    => $c->kriteria_pemenuhan,
            'penilai'     => $c->penilai?->nama_lengkap,
            'dinilai_at'  => $c->dinilai_at?->diffForHumans(),
            'monev'       => $mv ? [
                'target'   => $mv->targetTampil(),
                'capaian'  => $mv->capaianTampil(),
                'status'   => $mv->statusLabel(),
                'warna'    => $mv->statusColor(),
                'analisis' => $mv->analisis,
                'kendala'  => $mv->kendala,
                'rencana'  => $mv->rencana_perbaikan,
                'bukti'    => $mv->buktiDokumen?->fileUrl(),
            ] : null,
        ];

        // Prefill status dari MONEV (klaim auditi) bila butir ini belum dinilai — auditor konfirmasi/override.
        if ($this->assessStatus === 'belum_dinilai' && $mv
            && in_array($mv->status_capaian, ['memenuhi', 'melampaui', 'belum_memenuhi', 'menyimpang'], true)) {
            $this->assessStatus = $mv->status_capaian;
        }

        $this->showAssessModal = true; // edit penilaian lewat MODAL (mengikuti referensi)
    }

    /** Tutup modal penilaian. */
    public function batalAssess(): void
    {
        $this->assessId = null;
        $this->showAssessModal = false;
        $this->resetValidation();
    }

    /** Gabungan referensi indikator + landasan pernyataan induk, untuk saran auditor. */
    private function kumpulkanReferensi(AmiChecklist $c): array
    {
        $out = [];
        $ind = $c->standarIndikator;
        foreach (($ind?->referensi ?? []) as $r) {
            $teks = trim(($r['jenis'] ?? '') . ' ' . ($r['rincian'] ?? ''));
            if ($teks !== '') $out[] = $teks;
        }
        foreach (($ind?->pernyataan?->landasan ?? []) as $l) {
            $teks = trim(($l['jenis'] ?? '') . ' ' . ($l['rincian'] ?? ''));
            if ($teks !== '') $out[] = $teks;
        }
        return array_values(array_unique($out));
    }

    public function saveAssess(\App\Services\DocumentService $service): void
    {
        abort_unless(auth()->user()->canConductAmi($this->jadwal), 403);
        $this->validate([
            'assessJawaban' => 'nullable|string|max:5000',
            'assessTemuan'  => 'nullable|string|max:5000',
            'assessStatus'  => 'required|in:belum_dinilai,memenuhi,melampaui,belum_memenuhi,menyimpang',
            'assessBukti'   => 'nullable|file|max:25600|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg',
        ]);

        $c = AmiChecklist::findOrFail($this->assessId);
        $buktiId = $c->bukti_document_id;

        if ($this->assessBukti) {
            $doc = $service->upload($this->assessBukti, [
                'nama'          => 'Bukti Audit - ' . Str::limit($c->pertanyaan, 50),
                'tipe'          => 'bukti',
                'unit_kerja_id' => $this->jadwal->auditi_unit_id,
                'status'        => 'approved',
            ], $c);
            $buktiId = $doc->id;
        }

        // Header terstruktur temuan dari nilai LAMA (sebelum update) — untuk sinkronisasi aman.
        $oldHeader = $this->deskripsiTemuanDari($c);

        $c->update([
            'jawaban_auditi'    => $this->assessJawaban ?: null,
            'temuan_auditor'    => $this->assessTemuan ?: null,
            'status_pemenuhan'  => $this->assessStatus,
            'bukti_document_id' => $buktiId,
            'dinilai_oleh'      => auth()->id(),
            'dinilai_at'        => now(),
        ]);

        $pesan = 'Penilaian disimpan.';
        if ($temuan = AmiTemuan::where('ami_checklist_id', $c->id)->first()) {
            $statusKiniPositif = in_array($this->assessStatus, ['memenuhi', 'melampaui'], true);
            $temuanAdalahPositif = $temuan->isPositif();

            if ($this->assessStatus !== 'belum_dinilai' && $statusKiniPositif !== $temuanAdalahPositif) {
                // Temuan tak lagi cocok dgn status barunya (negatif→positif atau sebaliknya).
                $labelKini = $statusKiniPositif
                    ? ($this->assessStatus === 'melampaui' ? 'melampaui' : 'memenuhi')
                    : ($this->assessStatus === 'menyimpang' ? 'menyimpang' : 'belum memenuhi');
                if ($temuan->carRtls()->exists()) {
                    // Ada RTL/tindak lanjut → jangan hapus, beri peringatan agar ditinjau manual.
                    $pesan = "Penilaian disimpan. Perhatian: temuan {$temuan->nomorPtk()} sudah memiliki RTL/tindak lanjut — tinjau/tutup manual bila item ini benar sudah {$labelKini}.";
                } else {
                    // Belum ada RTL → hapus otomatis (soft-delete, dapat dipulihkan).
                    $kode = $temuan->nomorPtk();
                    $temuan->delete();
                    $pesan = "Penilaian disimpan. Temuan {$kode} dihapus otomatis karena item kini {$labelKini}.";
                }
            } elseif ($this->assessStatus !== 'belum_dinilai') {
                // Masih konsisten (negatif↔negatif atau positif↔positif) → sinkron HANYA blok header terstruktur; pertahankan narasi manual.
                $newHeader = $this->deskripsiTemuanDari($c->fresh());
                $desk = (string) $temuan->deskripsi_temuan;
                if ($oldHeader !== '' && str_starts_with($desk, $oldHeader)) {
                    $temuan->update(['deskripsi_temuan' => $newHeader . substr($desk, strlen($oldHeader))]);
                }
                // Bila auditor sudah mengubah header manual (tak cocok), sync dilewati agar tak menimpa.
            } else {
                // Item di-reset ke "Belum Dinilai" tapi temuan masih menggantung → ingatkan auditor.
                $pesan = "Penilaian disimpan. Perhatian: temuan {$temuan->nomorPtk()} masih tertaut pada item yang kini Belum Dinilai — tinjau bila perlu.";
            }
        }

        session()->flash('success', $pesan);
        $this->assessId = null;        // tutup panel penilaian inline
        $this->showAssessModal = false;
    }

    /** Susun blok header terstruktur deskripsi temuan dari checklist (dipakai buat & sinkron). */
    private function deskripsiTemuanDari(AmiChecklist $c): string
    {
        $deskripsi = $c->temuan_auditor ?: $c->pertanyaan;
        if ($c->temuan_auditor && $c->pertanyaan) {
            $deskripsi = "Pertanyaan audit: {$c->pertanyaan}\nTemuan auditor: {$c->temuan_auditor}";
        }
        if (! empty($c->jawaban_auditi)) {
            $deskripsi .= "\nJawaban auditi: {$c->jawaban_auditi}";
        }
        return $deskripsi;
    }

    /**
     * Buat Temuan AMI dari checklist — tertaut & pre-fill, lalu ke form Temuan untuk dilengkapi.
     * Status menyimpang/belum_memenuhi → temuan negatif (kts_minor/observasi, ada PTK/RTL).
     * Status memenuhi/melampaui → Temuan Positif (praktik baik, tak butuh PTK/RTL).
     */
    public function jadikanTemuan(int $checklistId)
    {
        abort_unless(auth()->user()->canConductAmi($this->jadwal) && auth()->user()->canCreateTemuan(), 403);
        $c = AmiChecklist::with(['standarMutu', 'standarIndikator'])->findOrFail($checklistId);
        abort_unless((int) $c->ami_jadwal_id === (int) $this->jadwal->id, 404);
        abort_unless(in_array($c->status_pemenuhan, ['menyimpang', 'belum_memenuhi', 'memenuhi', 'melampaui'], true), 422);

        // Cegah duplikat: bila sudah ada temuan untuk checklist ini, buka di tab baru.
        if ($ada = AmiTemuan::where('ami_checklist_id', $c->id)->first()) {
            session()->flash('success', "Temuan {$ada->nomorPtk()} sudah ada untuk checklist ini — dibuka di tab baru.");
            $this->dispatch('open-tab', url: route('ami.temuan.edit', $ada));
            return;
        }

        // Deskripsi temuan: catatan auditor + konteks pertanyaan/jawaban auditi (blok header terstruktur).
        $deskripsi = $this->deskripsiTemuanDari($c);

        $kategori = match ($c->status_pemenuhan) {
            'menyimpang' => 'kts_minor',
            'belum_memenuhi' => 'observasi',
            default => 'positif', // memenuhi / melampaui
        };
        $positif = $kategori === 'positif';

        $temuan = AmiTemuan::create([
            'ami_jadwal_id'        => $this->jadwal->id,
            'ami_checklist_id'     => $c->id,
            'standar_mutu_id'      => $c->standar_mutu_id,
            'kode_temuan'          => AmiTemuan::generateKode(),
            'kategori'             => $kategori,
            'deskripsi_temuan'     => $deskripsi,
            'klausul_dilanggar'    => $positif ? null : $c->klausulDilanggar(),
            'rekomendasi'          => $positif ? null : $c->rekomendasiAwal(),
            'status_tindak_lanjut' => $positif ? 'closed' : 'open', // temuan positif tak butuh PTK/RTL
            'temukan_oleh'         => auth()->id(),
        ]);

        $label = $positif ? 'Temuan Positif' : 'Temuan';
        session()->flash('success', "{$label} {$temuan->nomorPtk()} dibuat dari checklist — detail dibuka di tab baru, halaman audit tetap terbuka.");
        // Komponen re-render: baris checklist berubah jadi tautan \"Lihat Temuan\".
        $this->dispatch('open-tab', url: route('ami.temuan.edit', $temuan));
    }

    public function render(): \Illuminate\View\View
    {
        $scopeIds = $this->jadwal->scope_standar_ids ?? [];
        $scopeStandars = StandarMutu::whereIn('id', $scopeIds)
            ->orderBy('kategori')->orderBy('kelompok')->orderBy('urutan')
            ->get();

        $checklistsByStandarCount = AmiChecklist::where('ami_jadwal_id', $this->jadwal->id)
            ->selectRaw('standar_mutu_id, COUNT(*) as total, SUM(CASE WHEN status_pemenuhan != "belum_dinilai" THEN 1 ELSE 0 END) as dinilai')
            ->groupBy('standar_mutu_id')
            ->get()->keyBy('standar_mutu_id');

        $activeChecklists = collect();
        $activeStandar = null;
        $checklistTotal = 0;
        $checklistDinilai = 0;
        if ($this->activeStandarId) {
            $activeStandar = StandarMutu::with('indikators')->find($this->activeStandarId);
            $semua = AmiChecklist::with(['standarIndikator', 'penilai', 'buktiDokumen'])
                ->where('ami_jadwal_id', $this->jadwal->id)
                ->where('standar_mutu_id', $this->activeStandarId)
                ->orderBy('urutan')->get();

            $checklistTotal   = $semua->count();
            $checklistDinilai = $semua->where('status_pemenuhan', '!=', 'belum_dinilai')->count();
            $filterBelumCount  = $semua->where('status_pemenuhan', 'belum_dinilai')->count();
            $filterTemuanCount = $semua->whereIn('status_pemenuhan', ['menyimpang', 'belum_memenuhi'])->count();

            // Filter tampilan: semua | belum dinilai | jadi temuan (menyimpang/belum_memenuhi).
            $activeChecklists = match ($this->filterPenilaian) {
                'belum'  => $semua->where('status_pemenuhan', 'belum_dinilai')->values(),
                'temuan' => $semua->whereIn('status_pemenuhan', ['menyimpang', 'belum_memenuhi'])->values(),
                default  => $semua,
            };
            // Pencarian teks pada pertanyaan / kode & nama indikator.
            if (trim($this->cariButir) !== '') {
                $q = mb_strtolower(trim($this->cariButir));
                $activeChecklists = $activeChecklists->filter(function ($c) use ($q) {
                    $hay = mb_strtolower(($c->pertanyaan ?? '') . ' ' . ($c->standarIndikator?->kode ?? '') . ' ' . ($c->standarIndikator?->nama ?? ''));
                    return str_contains($hay, $q);
                })->values();
            }
        }
        $filterBelumCount  = $filterBelumCount ?? 0;
        $filterTemuanCount = $filterTemuanCount ?? 0;

        // Hasil MONEV (evaluasi diri) unit auditi untuk standar aktif — bahan desk evaluation auditor.
        $monevCapaian = collect();
        $monevByIndikator = collect();
        if ($this->activeStandarId) {
            $monevCapaian = \App\Models\MonevPelaksanaan::with(['buktiDokumen', 'periode', 'sasaranMutu', 'pelapor', 'standarIndikator'])
                ->where('unit_kerja_id', $this->jadwal->auditi_unit_id)
                ->where('standar_mutu_id', $this->activeStandarId)
                ->orderByDesc('tanggal_monev')
                ->get();
            // Capaian MONEV terbaru per indikator → ditautkan ke butir checklist yang ber-standar_indikator_id sama.
            $monevByIndikator = $monevCapaian->whereNotNull('standar_indikator_id')->keyBy('standar_indikator_id');
        }
        // Butir Renop (SasaranMutu) yg merujuk standar aktif — konteks desk evaluation tambahan bagi
        // auditor, sama pola dgn Monev\Pelaksanaan\Form (lihat RenopStandarMutuMappingSeeder).
        $renopTerkait = collect();
        if ($this->activeStandarId) {
            $renopTerkait = SasaranMutu::where('standar_mutu_id', $this->activeStandarId)
                ->orWhereJsonContains('related_standar_mutu_ids', $this->activeStandarId)
                ->with('renop')
                ->get();
        }

        // Capaian MONEV yang TIDAK terpetakan ke butir checklist mana pun (tetap ditampilkan agar tak hilang).
        $indikatorDiChecklist = $activeChecklists->pluck('standar_indikator_id')->filter()->unique();
        $monevTakTerpetakan = $monevCapaian->filter(
            fn ($m) => ! $m->standar_indikator_id || ! $indikatorDiChecklist->contains($m->standar_indikator_id)
        )->values();

        $visitLogs = AmiVisitLog::with('pencatat')
            ->where('ami_jadwal_id', $this->jadwal->id)
            ->orderBy('tanggal_jam')
            ->get()
            ->groupBy('jenis');

        // Stats keseluruhan — HANYA butir yang standarnya ada di SCOPE jadwal, agar hero &
        // kartu Progres Penilaian selalu sinkron dengan daftar yang ditampilkan. Butir "yatim"
        // (standar sudah dikeluarkan dari scope) tidak dihitung.
        $statusCounts = AmiChecklist::where('ami_jadwal_id', $this->jadwal->id)
            ->whereIn('standar_mutu_id', $scopeIds)
            ->selectRaw('status_pemenuhan, COUNT(*) as total')
            ->groupBy('status_pemenuhan')->pluck('total', 'status_pemenuhan');
        $stats = [
            'total'          => (int) $statusCounts->sum(),
            'memenuhi'       => (int) ($statusCounts['memenuhi'] ?? 0),
            'melampaui'      => (int) ($statusCounts['melampaui'] ?? 0),
            'belum_memenuhi' => (int) ($statusCounts['belum_memenuhi'] ?? 0),
            'menyimpang'     => (int) ($statusCounts['menyimpang'] ?? 0),
            'belum'          => (int) ($statusCounts['belum_dinilai'] ?? 0),
        ];

        // Temuan yang sudah dibuat dari checklist (untuk menandai tombol "Jadikan Temuan" vs "Lihat Temuan").
        $temuanByChecklist = AmiTemuan::where('ami_jadwal_id', $this->jadwal->id)
            ->whereNotNull('ami_checklist_id')
            ->get()->keyBy('ami_checklist_id');

        // Jumlah temuan per standar (untuk badge di daftar Scope Standar).
        $temuanByStandar = AmiTemuan::where('ami_jadwal_id', $this->jadwal->id)
            ->selectRaw('standar_mutu_id, COUNT(*) as total')
            ->groupBy('standar_mutu_id')->pluck('total', 'standar_mutu_id');

        $daftarUser = \App\Models\User::orderBy('nama_lengkap')->get(['id', 'nama_lengkap']);
        $dokumentasiFotos = $this->jadwal->dokumentasiFotos()->get();

        return view('livewire.ami.pelaksanaan.show', compact(
            'scopeStandars', 'checklistsByStandarCount', 'activeChecklists', 'activeStandar', 'visitLogs', 'stats', 'temuanByChecklist', 'temuanByStandar', 'monevCapaian', 'monevByIndikator', 'monevTakTerpetakan', 'checklistTotal', 'checklistDinilai', 'filterBelumCount', 'filterTemuanCount', 'daftarUser', 'dokumentasiFotos', 'renopTerkait'
        ));
    }
}
