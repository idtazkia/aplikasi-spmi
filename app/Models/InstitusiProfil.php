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
        'logo_document_id', 'catatan', 'standar_mutu_publik',
    ];

    protected $casts = [
        'tanggal_sk_pendirian' => 'date',
        'standar_mutu_publik'  => 'boolean',
    ];

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function logoDocument()
    {
        return $this->belongsTo(Document::class, 'logo_document_id');
    }

    /**
     * Logo institusi sebagai data-URI base64 — aman untuk DomPDF, termasuk saat isPhpEnabled
     * (yang menolak memuat gambar dari path file). Sumber: logoDocument; fallback public/logo.png.
     * Di-cache per-request agar tak baca file berulang saat kop dirender banyak kali.
     */
    public static function logoSrc(): ?string
    {
        static $resolved = false;
        static $src = null;
        if ($resolved) {
            return $src;
        }
        $resolved = true;

        $inst = static::with('logoDocument')->first();
        $file = public_path('logo.png');
        $mime = 'image/png';
        if ($inst?->logoDocument?->file_path) {
            $lp = \Illuminate\Support\Facades\Storage::disk('public')->path($inst->logoDocument->file_path);
            if (is_file($lp)) {
                $file = $lp;
                $mime = $inst->logoDocument->mime_type ?: 'image/jpeg';
            }
        }
        $src = is_file($file) ? 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($file)) : null;

        return $src;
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
