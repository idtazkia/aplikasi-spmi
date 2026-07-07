<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class TracerAlumni extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $fillable = [
        'nim', 'nama_lengkap', 'email', 'no_hp',
        'program_studi_id', 'tahun_lulus', 'tanggal_lulus', 'ipk',
        'masa_tunggu_bulan', 'status_pekerjaan', 'nama_perusahaan',
        'posisi_jabatan', 'jenis_perusahaan', 'kesesuaian_bidang', 'gaji_range',
        'kota_kerja', 'provinsi_kerja', 'negara_kerja',
        'catatan_alumni', 'skill_yang_dibutuhkan',
        'tanggal_pengisian', 'terverifikasi', 'verifikator_id',
    ];

    protected $casts = [
        'tanggal_lulus'         => 'date',
        'tanggal_pengisian'     => 'date',
        'ipk'                   => 'decimal:2',
        'terverifikasi'         => 'boolean',
        'skill_yang_dibutuhkan' => 'array',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['nama_lengkap', 'status_pekerjaan'])->logOnlyDirty();
    }

    public function programStudi() { return $this->belongsTo(ProgramStudi::class); }
    public function verifikator() { return $this->belongsTo(User::class, 'verifikator_id'); }
    public function kepuasanPengguna() { return $this->hasMany(TracerKepuasanPengguna::class); }

    public function statusLabel(): string
    {
        return match($this->status_pekerjaan) {
            'bekerja'           => 'Bekerja',
            'wirausaha'         => 'Wirausaha',
            'melanjutkan_studi' => 'Lanjut Studi',
            'belum_bekerja'     => 'Belum Bekerja',
            'lainnya'           => 'Lainnya',
            default             => '-',
        };
    }

    /** [border, background, text] — selaras palet status modul lain. */
    public function statusColor(): array
    {
        return match($this->status_pekerjaan) {
            'bekerja'           => ['#16a34a', '#dcfce7', '#15803d'],
            'wirausaha'         => ['#f07820', '#fff4ec', '#c2410c'],
            'melanjutkan_studi' => ['#7c3aed', '#ede9fe', '#6d28d9'],
            'belum_bekerja'     => ['#dc2626', '#fee2e2', '#dc2626'],
            default             => ['#64748b', '#f1f5f9', '#64748b'],
        };
    }

    public function kesesuaianLabel(): string
    {
        return match($this->kesesuaian_bidang) {
            'sangat_sesuai'  => 'Sangat Sesuai',
            'sesuai'         => 'Sesuai',
            'kurang_sesuai'  => 'Kurang Sesuai',
            'tidak_sesuai'   => 'Tidak Sesuai',
            default          => '-',
        };
    }
}
