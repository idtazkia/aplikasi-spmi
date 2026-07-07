<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class UnitKerja extends Model
{
    use LogsActivity;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $fillable = ['nama_unit', 'tipe_unit', 'parent_id', 'kode', 'is_active', 'urutan'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['nama_unit', 'tipe_unit', 'parent_id', 'kode', 'is_active'])
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn(string $e) => "Unit kerja {$e}");
    }

    public function parent()
    {
        return $this->belongsTo(UnitKerja::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(UnitKerja::class, 'parent_id')->orderBy('urutan');
    }

    /** ID semua unit turunan (anak, cucu, dst). Pohon dangkal (universitas→fakultas→prodi). */
    public function descendantIds(): array
    {
        $ids = [];
        $queue = [$this->id];
        while (! empty($queue)) {
            $children = static::whereIn('parent_id', $queue)->pluck('id')->map(fn ($v) => (int) $v)->all();
            $children = array_diff($children, $ids);   // jaga-jaga loop
            if (empty($children)) break;
            $ids = array_merge($ids, $children);
            $queue = $children;
        }
        return array_values($ids);
    }

    public function programStudis()
    {
        return $this->hasMany(ProgramStudi::class);
    }

    public function users()
    {
        return $this->hasMany(\App\Models\User::class);
    }

    /**
     * Pimpinan unit: pengguna pada unit ini (sebagai unit primer ATAU unit tambahan via pivot user_units)
     * yang memegang salah satu peran pimpinan. Mengembalikan User pertama yang cocok, atau null.
     */
    public function pimpinan(): ?\App\Models\User
    {
        $roles = ['pimpinan_universitas', 'pimpinan_fakultas', 'pimpinan_prodi', 'pimpinan_unit'];

        // Unit primer (kolom unit_kerja_id).
        $primer = $this->users()->with('roles')->get()
            ->first(fn ($u) => $u->hasAnyRole($roles));
        if ($primer) {
            return $primer;
        }

        // Unit tambahan (pivot user_units).
        return \App\Models\User::with('roles')
            ->whereHas('units', fn ($q) => $q->where('unit_kerjas.id', $this->id))
            ->get()
            ->first(fn ($u) => $u->hasAnyRole($roles));
    }

    /** Sebutan jabatan pimpinan unit (untuk formulir resmi). Mis. "Koordinator Program Studi Ekonomi Syariah". */
    public function jabatanPimpinan(): string
    {
        $n = trim((string) $this->nama_unit);
        $low = mb_strtolower($n);
        return match ($this->tipe_unit) {
            'program_studi' => str_starts_with($low, 'program studi') ? 'Koordinator ' . $n : 'Koordinator Program Studi ' . $n,
            'fakultas'      => str_starts_with($low, 'fakultas') ? 'Dekan ' . $n : 'Dekan Fakultas ' . $n,
            'universitas'   => 'Rektor',
            'wakil_rektor'  => $n,
            'lembaga', 'unit_pendukung' => 'Kepala ' . $n,
            default         => 'Pimpinan ' . $n,
        };
    }

    public function rips()
    {
        return $this->hasMany(Rip::class);
    }

    public function renops()
    {
        return $this->hasMany(Renop::class);
    }
}
