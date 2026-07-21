<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class FormulirSpmi extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'formulir_spmis';

    protected $fillable = [
        'nama', 'kode', 'kategori', 'deskripsi', 'cara_pengisian',
        'document_id', 'unit_kerja_id', 'aktif', 'versi', 'is_publik', 'created_by',
    ];

    protected $casts = [
        'aktif'     => 'boolean',
        'is_publik' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['nama', 'kode', 'kategori', 'aktif', 'versi'])
            ->logOnlyDirty();
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeAktif($q)
    {
        return $q->where('aktif', true);
    }
}
