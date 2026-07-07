<?php

namespace App\Livewire\Tracer;

use App\Models\ProgramStudi;
use App\Models\TracerAlumni;
use App\Models\TracerKepuasanPengguna;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public ?TracerAlumni $alumni = null;

    // Alumni
    public string $nim = '';
    public string $nama_lengkap = '';
    public string $email = '';
    public string $no_hp = '';
    public ?int $program_studi_id = null;
    public ?int $tahun_lulus = null;
    public ?string $tanggal_lulus = null;
    public ?float $ipk = null;
    public ?int $masa_tunggu_bulan = null;
    public string $status_pekerjaan = 'bekerja';
    public string $nama_perusahaan = '';
    public string $posisi_jabatan = '';
    public string $jenis_perusahaan = 'swasta';
    public string $kesesuaian_bidang = 'sesuai';
    public string $gaji_range = '5-7jt';
    public string $kota_kerja = '';
    public string $provinsi_kerja = '';
    public string $negara_kerja = 'Indonesia';
    public string $catatan_alumni = '';

    // Kepuasan Pengguna (inline)
    public bool $tambah_kepuasan = false;
    public string $kp_nama_perusahaan = '';
    public string $kp_nama_atasan = '';
    public string $kp_jabatan = '';
    public string $kp_email = '';
    public ?float $kp_etika = null;
    public ?float $kp_keahlian = null;
    public ?float $kp_bahasa = null;
    public ?float $kp_teknologi = null;
    public ?float $kp_komunikasi = null;
    public ?float $kp_kerjasama = null;
    public ?float $kp_pengembangan = null;
    public string $kp_catatan = '';
    public string $kp_saran = '';

    public function mount(?TracerAlumni $alumni = null): void
    {
        if ($alumni && $alumni->exists) {
            abort_unless(auth()->user()->canManageTracerProdi($alumni->program_studi_id), 403);
            $this->alumni = $alumni;
            $this->nim                = $this->alumni->nim ?? '';
            $this->nama_lengkap       = $this->alumni->nama_lengkap;
            $this->email              = $this->alumni->email ?? '';
            $this->no_hp              = $this->alumni->no_hp ?? '';
            $this->program_studi_id   = $this->alumni->program_studi_id;
            $this->tahun_lulus        = $this->alumni->tahun_lulus;
            $this->tanggal_lulus      = $this->alumni->tanggal_lulus?->format('Y-m-d');
            $this->ipk                = $this->alumni->ipk ? (float) $this->alumni->ipk : null;
            $this->masa_tunggu_bulan  = $this->alumni->masa_tunggu_bulan;
            $this->status_pekerjaan   = $this->alumni->status_pekerjaan ?? 'bekerja';
            $this->nama_perusahaan    = $this->alumni->nama_perusahaan ?? '';
            $this->posisi_jabatan     = $this->alumni->posisi_jabatan ?? '';
            $this->jenis_perusahaan   = $this->alumni->jenis_perusahaan ?? 'swasta';
            $this->kesesuaian_bidang  = $this->alumni->kesesuaian_bidang ?? 'sesuai';
            $this->gaji_range         = $this->alumni->gaji_range ?? '5-7jt';
            $this->kota_kerja         = $this->alumni->kota_kerja ?? '';
            $this->provinsi_kerja     = $this->alumni->provinsi_kerja ?? '';
            $this->negara_kerja       = $this->alumni->negara_kerja ?? 'Indonesia';
            $this->catatan_alumni     = $this->alumni->catatan_alumni ?? '';
        } else {
            abort_unless(auth()->user()->can('tracer.manage'), 403);
            $this->tahun_lulus = now()->year;
        }
    }

    public function save()
    {
        $u = auth()->user();
        if ($this->alumni) {
            abort_unless($u->canManageTracerProdi($this->alumni->program_studi_id), 403);
        } else {
            abort_unless($u->can('tracer.manage'), 403);
        }
        $this->validate([
            'nama_lengkap'      => 'required|string|max:255',
            'program_studi_id'  => 'required|exists:program_studis,id',
            'tahun_lulus'       => 'required|integer|min:1990|max:2099',
            'nim'               => 'nullable|string|max:50',
            'email'             => 'nullable|email|max:255',
            'no_hp'             => 'nullable|string|max:30',
            'tanggal_lulus'     => 'nullable|date',
            'ipk'               => 'nullable|numeric|min:0|max:4',
            'masa_tunggu_bulan' => 'nullable|integer|min:0|max:120',
            'status_pekerjaan'  => 'nullable|in:bekerja,wirausaha,melanjutkan_studi,belum_bekerja,lainnya',
        ]);

        // Prodi tujuan harus dalam lingkup yang boleh dikelola pengguna.
        abort_unless($u->canManageTracerProdi($this->program_studi_id), 403);

        $data = [
            'nim'                => $this->nim ?: null,
            'nama_lengkap'       => $this->nama_lengkap,
            'email'              => $this->email ?: null,
            'no_hp'              => $this->no_hp ?: null,
            'program_studi_id'   => $this->program_studi_id,
            'tahun_lulus'        => $this->tahun_lulus,
            'tanggal_lulus'      => $this->tanggal_lulus ?: null,
            'ipk'                => $this->ipk,
            'masa_tunggu_bulan'  => $this->masa_tunggu_bulan,
            'status_pekerjaan'   => $this->status_pekerjaan,
            'nama_perusahaan'    => $this->nama_perusahaan ?: null,
            'posisi_jabatan'     => $this->posisi_jabatan ?: null,
            'jenis_perusahaan'   => $this->jenis_perusahaan,
            'kesesuaian_bidang'  => $this->kesesuaian_bidang,
            'gaji_range'         => $this->gaji_range,
            'kota_kerja'         => $this->kota_kerja ?: null,
            'provinsi_kerja'     => $this->provinsi_kerja ?: null,
            'negara_kerja'       => $this->negara_kerja ?: 'Indonesia',
            'catatan_alumni'     => $this->catatan_alumni ?: null,
            'tanggal_pengisian'  => now(),
        ];

        if ($this->alumni) {
            $this->alumni->update($data);
            $alumni = $this->alumni;
        } else {
            $alumni = TracerAlumni::create($data);
        }

        // Simpan kepuasan pengguna kalau diisi
        if ($this->tambah_kepuasan && !empty($this->kp_nama_perusahaan)) {
            TracerKepuasanPengguna::create([
                'tracer_alumni_id'           => $alumni->id,
                'nama_perusahaan'            => $this->kp_nama_perusahaan,
                'nama_atasan_penilai'        => $this->kp_nama_atasan ?: null,
                'jabatan_penilai'            => $this->kp_jabatan ?: null,
                'email_penilai'              => $this->kp_email ?: null,
                'nilai_etika'                => $this->kp_etika,
                'nilai_keahlian_bidang'      => $this->kp_keahlian,
                'nilai_bahasa_asing'         => $this->kp_bahasa,
                'nilai_penggunaan_teknologi' => $this->kp_teknologi,
                'nilai_komunikasi'           => $this->kp_komunikasi,
                'nilai_kerjasama_tim'        => $this->kp_kerjasama,
                'nilai_pengembangan_diri'    => $this->kp_pengembangan,
                'catatan_penilai'            => $this->kp_catatan ?: null,
                'saran_pengembangan'         => $this->kp_saran ?: null,
                'tanggal_pengisian'          => now(),
            ]);
        }

        session()->flash('success', $this->alumni ? 'Data alumni diperbarui.' : 'Data alumni disimpan.');
        return redirect()->route('tracer.index');
    }

    public function render(): \Illuminate\View\View
    {
        $prodis = ProgramStudi::orderBy('nama')->get();
        if (($ids = auth()->user()->accessibleProdiIds()) !== null) {
            $prodis = $prodis->whereIn('id', array_map('intval', $ids))->values();
        }
        return view('livewire.tracer.form', compact('prodis'));
    }
}
