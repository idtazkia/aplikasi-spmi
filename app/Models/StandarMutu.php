<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class StandarMutu extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $fillable = [
        'unit_kerja_id', 'kategori', 'kelompok', 'sub_kelompok', 'parent_id', 'urutan',
        'nama', 'kode', 'deskripsi',
        'pernyataan_standar', 'strategi_pencapaian', 'pic_unit_id',
        'dokumen_acuan', 'created_by',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['nama', 'kode', 'kategori', 'kelompok', 'parent_id', 'pic_unit_id'])
            ->logOnlyDirty();
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function picUnit()
    {
        return $this->belongsTo(UnitKerja::class, 'pic_unit_id');
    }

    /** Semua unit PIC (kedua peran), dengan info peran di pivot. */
    public function picUnits()
    {
        return $this->belongsToMany(UnitKerja::class, 'standar_mutu_pics', 'standar_mutu_id', 'unit_kerja_id')
            ->withPivot('peran')->withTimestamps();
    }

    /** Unit PIC Penetapan (perumus/penetap standar). */
    public function picPenetapan()
    {
        return $this->picUnits()->wherePivot('peran', 'penetapan');
    }

    /** Unit PIC Pelaksanaan (yang wajib memenuhi/mencapai standar; menggerakkan MONEV & auditi AMI). */
    public function picPelaksanaan()
    {
        return $this->picUnits()->wherePivot('peran', 'pelaksanaan');
    }

    /** Sinkronkan PIC kedua peran dari array unit id. */
    public function syncPics(array $penetapanUnitIds, array $pelaksanaanUnitIds): void
    {
        $sync = [];
        foreach (array_unique(array_filter($penetapanUnitIds)) as $uid) {
            $sync[] = ['unit_kerja_id' => (int) $uid, 'peran' => 'penetapan'];
        }
        foreach (array_unique(array_filter($pelaksanaanUnitIds)) as $uid) {
            $sync[] = ['unit_kerja_id' => (int) $uid, 'peran' => 'pelaksanaan'];
        }
        $this->picUnits()->detach();
        $now = now();
        foreach ($sync as $row) {
            \DB::table('standar_mutu_pics')->insertOrIgnore(array_merge($row, [
                'standar_mutu_id' => $this->id,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]));
        }
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function parent()
    {
        return $this->belongsTo(StandarMutu::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(StandarMutu::class, 'parent_id')->orderBy('urutan');
    }

    public function pernyataans()
    {
        return $this->hasMany(StandarPernyataan::class)->orderBy('urutan');
    }

    public function akreditasiMappings()
    {
        return $this->morphMany(AkreditasiMapping::class, 'mappable');
    }

    public function indikators()
    {
        return $this->hasMany(StandarIndikator::class)->orderBy('urutan');
    }

    public function dokumenReferensis()
    {
        return $this->hasMany(StandarDokumenReferensi::class);
    }

    public function buktiDokumens()
    {
        return $this->hasMany(StandarBuktiDokumen::class);
    }

    public function dokumens()
    {
        return $this->belongsToMany(Document::class, 'standar_dokumen_referensis')
                    ->withPivot('peran', 'catatan')
                    ->withTimestamps();
    }

    public function pemenuhans()
    {
        return $this->hasMany(StandarMutuPemenuhan::class);
    }

    public function sasaranMutus()
    {
        return $this->hasMany(SasaranMutu::class);
    }

    public function scopeSnDikti($q)
    {
        return $q->where('kategori', 'sn_dikti');
    }

    public function scopeTambahan($q)
    {
        return $q->where('kategori', 'tambahan_pt');
    }

    public function scopeKelompok($q, string $kelompok)
    {
        return $q->where('kelompok', $kelompok);
    }

    /** Standar yang unit-unit ini menjadi PIC Pelaksanaan-nya (penggerak MONEV & auditi AMI). */
    public function scopePelaksanaUnit($q, array $unitIds)
    {
        return $q->whereHas('picPelaksanaan', fn($w) => $w->whereIn('unit_kerjas.id', $unitIds));
    }

    public function kategoriLabel(): string
    {
        return match($this->kategori) {
            'sn_dikti'    => 'SN-Dikti',
            'tambahan_pt' => 'Tambahan PT',
            'unit_kerja'  => 'Unit Kerja',
            default       => 'Lainnya',
        };
    }

    public function kelompokLabel(): string
    {
        return match($this->kelompok) {
            'pendidikan'       => 'Pendidikan',
            'penelitian'       => 'Penelitian',
            'pkm'              => 'PkM',
            'tata_pamong'      => 'Tata Pamong',
            'sdm'              => 'SDM',
            'keuangan_sarpras' => 'Keuangan & Sarpras',
            'mahasiswa'        => 'Mahasiswa',
            'kerjasama'        => 'Kerjasama',
            default            => 'Lainnya',
        };
    }
}
