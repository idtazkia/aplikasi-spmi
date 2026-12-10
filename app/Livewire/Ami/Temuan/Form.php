<?php

namespace App\Livewire\Ami\Temuan;

use App\Models\AmiJadwal;
use App\Models\AmiTemuan;
use App\Models\SasaranMutu;
use App\Models\StandarMutu;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public ?AmiTemuan $temuan = null;

    public ?int    $ami_jadwal_id      = null;
    public ?int    $standar_mutu_id    = null;
    public string  $kategori           = 'kts_minor';
    public string  $deskripsi_temuan   = '';
    public string  $akar_masalah       = '';
    public string  $dampak             = '';
    public string  $rekomendasi        = '';
    public string  $klausul_dilanggar  = '';
    public string  $status_tindak_lanjut = 'open';
    public ?string $deadline_closing   = null;   // batas waktu closing (ditetapkan auditor)

    public function mount(?AmiTemuan $temuan = null): void
    {
        $u = auth()->user();
        if ($temuan && $temuan->exists) {
            $jadwal = AmiJadwal::find($temuan->ami_jadwal_id);
            abort_unless($jadwal && $u->canConductAmi($jadwal), 403);
            $this->temuan = $temuan;
            $this->ami_jadwal_id        = $this->temuan->ami_jadwal_id;
            $this->standar_mutu_id      = $this->temuan->standar_mutu_id;
            $this->kategori             = $this->temuan->kategori;
            $this->deskripsi_temuan     = $this->temuan->deskripsi_temuan;
            $this->akar_masalah         = $this->temuan->akar_masalah ?? '';
            $this->dampak               = $this->temuan->dampak ?? '';
            $this->rekomendasi          = $this->temuan->rekomendasi ?? '';
            $this->klausul_dilanggar    = $this->temuan->klausul_dilanggar ?? '';
            $this->status_tindak_lanjut = $this->temuan->status_tindak_lanjut;
            $this->deadline_closing     = $this->temuan->deadline_closing?->format('Y-m-d');

            // Temuan tertaut checklist tapi field konteks audit belum terisi
            // (mis. dibuat sebelum fitur prefill) → tarik dari Audit Checklist.
            if ($this->temuan->ami_checklist_id && ($c = $this->temuan->checklist)) {
                if ($this->klausul_dilanggar === '') {
                    $this->klausul_dilanggar = $c->klausulDilanggar();
                }
                if ($this->rekomendasi === '' && $c->rekomendasiAwal()) {
                    $this->rekomendasi = $c->rekomendasiAwal();
                }
            }
        } else {
            // Buat temuan: pengelola atau auditor — TAPI tidak saat bertindak sebagai auditee (mode unit).
            abort_unless($u->canCreateTemuan(), 403);
            $this->saranDeadline();   // isi awal sesuai kategori default
        }
    }

    /** Saat kategori diganti, sarankan ulang deadline (auditor tetap bisa menimpa). */
    public function updatedKategori(): void
    {
        $this->saranDeadline();
    }

    /** Hitung saran deadline = tanggal audit (atau hari ini) + lama hari per kategori. */
    protected function saranDeadline(): void
    {
        $base = optional(AmiJadwal::find($this->ami_jadwal_id))->tanggal_pelaksanaan ?? now();
        $this->deadline_closing = \Illuminate\Support\Carbon::parse($base)
            ->addDays(AmiTemuan::defaultDeadlineDays($this->kategori))->format('Y-m-d');
    }

    public function save()
    {
        $this->validate([
            'ami_jadwal_id'        => 'required|exists:ami_jadwals,id',
            'standar_mutu_id'      => 'nullable|exists:standar_mutus,id',
            'kategori'             => 'required|in:kts_major,kts_minor,observasi,positif',
            'deskripsi_temuan'     => 'required|string|max:5000',
            'akar_masalah'         => 'nullable|string|max:2000',
            'dampak'               => 'nullable|string|max:2000',
            'rekomendasi'          => 'nullable|string|max:2000',
            'klausul_dilanggar'    => 'nullable|string|max:255',
            'status_tindak_lanjut' => 'required|in:open,in_progress,closed,overdue',
            'deadline_closing'     => 'nullable|date',
        ]);

        // Jadwal yang dipilih harus jadwal yang boleh dijalankan user (ditugaskan/Ketua/Anggota atau pengelola).
        abort_unless(auth()->user()->canConductAmi(AmiJadwal::findOrFail($this->ami_jadwal_id)), 403);
        // Membuat temuan baru tidak boleh saat bertindak sebagai auditee (mode unit/pimpinan).
        if (! $this->temuan) {
            abort_unless(auth()->user()->canCreateTemuan(), 403);
        }

        $data = [
            'ami_jadwal_id'        => $this->ami_jadwal_id,
            'standar_mutu_id'      => $this->standar_mutu_id,
            'kategori'             => $this->kategori,
            'deskripsi_temuan'     => $this->deskripsi_temuan,
            'akar_masalah'         => $this->akar_masalah ?: null,
            'dampak'               => $this->dampak ?: null,
            'rekomendasi'          => $this->rekomendasi ?: null,
            'klausul_dilanggar'    => $this->klausul_dilanggar ?: null,
            'status_tindak_lanjut' => $this->status_tindak_lanjut,
            'deadline_closing'     => $this->deadline_closing ?: null,
        ];

        if ($this->temuan) {
            $this->temuan->update($data);
            session()->flash('success', 'Temuan diperbarui.');
        } else {
            $data['kode_temuan'] = AmiTemuan::generateKode();
            $data['temukan_oleh'] = auth()->id();
            $created = AmiTemuan::create($data);
            session()->flash('success', "Temuan {$created->nomorPtk()} dibuat.");
        }

        return redirect()->route('ami.temuan.index');
    }

    public function render(): \Illuminate\View\View
    {
        // Auditor non-pengelola hanya bisa memilih jadwal yang ditugaskan padanya.
        $u = auth()->user();
        $auditorId = $u->can('ami.view') ? null : $u->auditor()->value('id');
        $jadwals = AmiJadwal::with(['auditiUnit', 'periode'])
            ->when($auditorId !== null, fn($q) => $q->where(fn($w) => $w
                ->where('lead_auditor_id', $auditorId)
                ->orWhereHas('auditors', fn($a) => $a->where('auditors.id', $auditorId))))
            ->orderByDesc('tanggal_pelaksanaan')->get();
        $standars = StandarMutu::orderBy('kategori')->orderBy('kelompok')->orderBy('urutan')->get();

        // Butir Renop terkait Standar Mutu terpilih — konteks saja, sama pola dgn
        // Monev\Pelaksanaan\Form & AMI Pelaksanaan Show (lihat RenopStandarMutuMappingSeeder).
        $renopTerkait = $this->standar_mutu_id
            ? SasaranMutu::where('standar_mutu_id', $this->standar_mutu_id)
                ->orWhereJsonContains('related_standar_mutu_ids', $this->standar_mutu_id)
                ->with('renop')
                ->get()
            : collect();

        return view('livewire.ami.temuan.form', compact('jadwals', 'standars', 'renopTerkait'));
    }
}
