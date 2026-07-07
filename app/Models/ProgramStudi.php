<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class ProgramStudi extends Model
{
    use LogsActivity;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $fillable = ['unit_kerja_id', 'akreditasi_instrument_id', 'nama', 'kode', 'id_prodi_pddikti', 'jenjang', 'status_akreditasi', 'akreditasi_berlaku_sampai', 'is_active'];

    protected function casts(): array
    {
        return [
            'akreditasi_berlaku_sampai' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['nama', 'status_akreditasi', 'akreditasi_berlaku_sampai'])
            ->logOnlyDirty();
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function instrument()
    {
        return $this->belongsTo(AkreditasiInstrument::class, 'akreditasi_instrument_id');
    }

    public function indicatorAchievements()
    {
        return $this->hasMany(IndicatorAchievement::class);
    }

    public function accreditationScores()
    {
        return $this->hasMany(AccreditationScore::class);
    }

    /** SK akreditasi aktif terbaru (sumber resmi dari /akreditasi/master). */
    public function akreditasiAktif()
    {
        return $this->hasOne(AkreditasiProdiAktif::class)->latestOfMany('masa_berlaku_akhir');
    }

    /** Peringkat akreditasi — diambil dari SK (akreditasi master), fallback ke field legacy. */
    public function peringkatAkreditasi(): ?string
    {
        return $this->akreditasiAktif?->peringkat ?: ($this->status_akreditasi ?: null);
    }

    /** Masa berlaku akreditasi — dari SK (akreditasi master), fallback ke field legacy. */
    public function akreditasiBerlakuSampai(): ?\Illuminate\Support\Carbon
    {
        return $this->akreditasiAktif?->masa_berlaku_akhir ?? $this->akreditasi_berlaku_sampai;
    }

    public function isAkreditasiExpiringSoon(int $days = 180): bool
    {
        $sampai = $this->akreditasiBerlakuSampai();
        return $sampai && $sampai->diffInDays(now()) <= $days;
    }
}
