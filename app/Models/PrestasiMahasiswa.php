<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrestasiMahasiswa extends Model
{
    protected $fillable = [
        'siakad_id', 'nim', 'nama', 'program_studi_id', 'prodi_kode', 'prodi_nama',
        'kegiatan', 'kategori', 'tahun', 'tingkat', 'peringkat', 'penyelenggara',
        'jenis', 'last_synced_at',
    ];

    protected $casts = [
        'last_synced_at' => 'datetime',
    ];

    public function programStudi() { return $this->belongsTo(ProgramStudi::class); }

    /** Berkas bukti (sertifikat/surat keterangan), sudah disalin permanen ke Pusat Arsip. */
    public function documents() { return $this->morphMany(Document::class, 'kategori'); }
}
