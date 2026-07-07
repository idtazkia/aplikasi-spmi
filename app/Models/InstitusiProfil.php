<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstitusiProfil extends Model
{
    protected $table = 'institusi_profils';

    protected $fillable = [
        'unit_kerja_id', 'nama_resmi', 'nama_singkat', 'kode_pt', 'npsn',
        'badan_penyelenggara', 'alamat', 'kota', 'provinsi', 'kode_pos',
        'telepon', 'email', 'website', 'nama_pimpinan', 'jabatan_pimpinan',
        'tahun_berdiri', 'no_sk_pendirian', 'tanggal_sk_pendirian',
        'logo_document_id', 'catatan',
    ];

    protected $casts = [
        'tanggal_sk_pendirian' => 'date',
    ];

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function logoDocument()
    {
        return $this->belongsTo(Document::class, 'logo_document_id');
    }

    /** Profil institusi tunggal (singleton). Dibuat otomatis dari unit Universitas bila belum ada. */
    public static function current(): self
    {
        return static::first() ?? static::create([
            'unit_kerja_id' => UnitKerja::where('tipe_unit', 'universitas')->value('id'),
            'nama_resmi'    => UnitKerja::where('tipe_unit', 'universitas')->value('nama_unit') ?? 'Universitas Islam Tazkia',
            'nama_singkat'  => 'Tazkia',
        ]);
    }
}
