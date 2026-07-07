<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TracerKepuasanPengguna extends Model
{
    use SoftDeletes;

    protected $table = 'tracer_kepuasan_penggunas';

    protected $fillable = [
        'tracer_alumni_id', 'nama_perusahaan', 'nama_atasan_penilai',
        'jabatan_penilai', 'email_penilai',
        'nilai_etika', 'nilai_keahlian_bidang', 'nilai_bahasa_asing',
        'nilai_penggunaan_teknologi', 'nilai_komunikasi',
        'nilai_kerjasama_tim', 'nilai_pengembangan_diri',
        'catatan_penilai', 'saran_pengembangan', 'tanggal_pengisian',
    ];

    protected $casts = [
        'tanggal_pengisian'           => 'date',
        'nilai_etika'                 => 'decimal:2',
        'nilai_keahlian_bidang'       => 'decimal:2',
        'nilai_bahasa_asing'          => 'decimal:2',
        'nilai_penggunaan_teknologi'  => 'decimal:2',
        'nilai_komunikasi'            => 'decimal:2',
        'nilai_kerjasama_tim'         => 'decimal:2',
        'nilai_pengembangan_diri'     => 'decimal:2',
    ];

    public function alumni() { return $this->belongsTo(TracerAlumni::class, 'tracer_alumni_id'); }

    public function rataRata(): ?float
    {
        $nilai = [
            $this->nilai_etika, $this->nilai_keahlian_bidang, $this->nilai_bahasa_asing,
            $this->nilai_penggunaan_teknologi, $this->nilai_komunikasi,
            $this->nilai_kerjasama_tim, $this->nilai_pengembangan_diri,
        ];
        $nilai = array_filter($nilai, fn($v) => $v !== null);
        return count($nilai) > 0 ? round(array_sum($nilai) / count($nilai), 2) : null;
    }
}
