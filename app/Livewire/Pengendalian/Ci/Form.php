<?php

namespace App\Livewire\Pengendalian\Ci;

use App\Models\CiAktivitas;
use App\Models\UnitKerja;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public ?CiAktivitas $ci = null;

    public string $judul              = '';
    public string $sumber              = 'inisiatif_internal';
    public string $sumber_referensi    = '';
    public string $kategori_peningkatan = 'lainnya';
    public string $deskripsi           = '';
    public string $baseline            = '';
    public string $target_peningkatan  = '';
    public string $strategi            = '';
    public ?int $pic_unit_id           = null;
    public ?int $pic_user_id           = null;
    public ?string $target_selesai     = null;
    public string $status              = 'rencana';
    public string $hasil_capaian       = '';
    public ?string $tanggal_selesai    = null;
    public array $dampak_terukur       = [];

    public array $sumberOptions = [
        'rtm'                => 'RTM',
        'ami'                => 'AMI',
        'monev'              => 'Monev',
        'survei'             => 'Survei',
        'tracer'             => 'Tracer Study',
        'benchmarking'       => 'Benchmarking',
        'inisiatif_internal' => 'Inisiatif Internal',
    ];

    public array $kategoriOptions = [
        'kurikulum'    => 'Kurikulum',
        'sdm'          => 'SDM',
        'sarpras'      => 'Sarpras',
        'penelitian'   => 'Penelitian',
        'pkm'          => 'PkM',
        'tata_kelola'  => 'Tata Kelola',
        'mahasiswa'    => 'Mahasiswa',
        'kerjasama'    => 'Kerjasama',
        'lainnya'      => 'Lainnya',
    ];

    public function mount(?CiAktivitas $ci = null): void
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        if ($ci) {
            $this->ci = $ci;
            $this->judul                 = $this->ci->judul;
            $this->sumber                = $this->ci->sumber;
            $this->sumber_referensi      = $this->ci->sumber_referensi ?? '';
            $this->kategori_peningkatan  = $this->ci->kategori_peningkatan;
            $this->deskripsi             = $this->ci->deskripsi;
            $this->baseline              = $this->ci->baseline ?? '';
            $this->target_peningkatan    = $this->ci->target_peningkatan;
            $this->strategi              = $this->ci->strategi ?? '';
            $this->pic_unit_id           = $this->ci->pic_unit_id;
            $this->pic_user_id           = $this->ci->pic_user_id;
            $this->target_selesai        = $this->ci->target_selesai?->format('Y-m-d');
            $this->status                = $this->ci->status;
            $this->hasil_capaian         = $this->ci->hasil_capaian ?? '';
            $this->tanggal_selesai       = $this->ci->tanggal_selesai?->format('Y-m-d');
            $this->dampak_terukur        = $this->ci->dampak_terukur ?? [];
        }
    }

    public function addDampak(): void
    {
        $this->dampak_terukur[] = ['indikator' => '', 'sebelum' => '', 'sesudah' => '', 'satuan' => ''];
    }

    public function removeDampak(int $idx): void
    {
        unset($this->dampak_terukur[$idx]);
        $this->dampak_terukur = array_values($this->dampak_terukur);
    }

    public function save()
    {
        abort_unless(auth()->user()->can('pengendalian.manage'), 403);
        $this->validate([
            'judul'              => 'required|string|max:255',
            'sumber'             => 'required|in:' . implode(',', array_keys($this->sumberOptions)),
            'kategori_peningkatan' => 'required|in:' . implode(',', array_keys($this->kategoriOptions)),
            'deskripsi'          => 'required|string|max:5000',
            'target_peningkatan' => 'required|string|max:2000',
            'baseline'           => 'nullable|string|max:2000',
            'strategi'           => 'nullable|string|max:2000',
            'pic_unit_id'        => 'nullable|exists:unit_kerjas,id',
            'pic_user_id'        => 'nullable|exists:users,id',
            'target_selesai'     => 'nullable|date',
            'status'             => 'required|in:rencana,in_progress,selesai,ditunda,dibatalkan',
            'hasil_capaian'      => 'nullable|string|max:5000',
            'tanggal_selesai'    => 'nullable|date',
        ]);

        $data = [
            'judul'                => $this->judul,
            'sumber'               => $this->sumber,
            'sumber_referensi'     => $this->sumber_referensi ?: null,
            'kategori_peningkatan' => $this->kategori_peningkatan,
            'deskripsi'            => $this->deskripsi,
            'baseline'             => $this->baseline ?: null,
            'target_peningkatan'   => $this->target_peningkatan,
            'strategi'             => $this->strategi ?: null,
            'pic_unit_id'          => $this->pic_unit_id,
            'pic_user_id'          => $this->pic_user_id,
            'target_selesai'       => $this->target_selesai ?: null,
            'status'               => $this->status,
            'hasil_capaian'        => $this->hasil_capaian ?: null,
            'tanggal_selesai'      => $this->tanggal_selesai ?: null,
            'dampak_terukur'       => array_values(array_filter($this->dampak_terukur, fn($d) => !empty(trim($d['indikator'] ?? '')))),
        ];

        if ($this->ci) {
            $this->ci->update($data);
        } else {
            $data['created_by'] = auth()->id();
            CiAktivitas::create($data);
        }

        session()->flash('success', $this->ci ? 'Aktivitas CI diperbarui.' : 'Aktivitas CI dibuat.');
        return redirect()->route('pengendalian.ci.index');
    }

    public function render(): \Illuminate\View\View
    {
        $unitKerjas = UnitKerja::where('is_active', true)->orderBy('nama_unit')->get();
        $users = User::orderBy('nama_lengkap')->get();
        return view('livewire.pengendalian.ci.form', compact('unitKerjas', 'users'));
    }
}
