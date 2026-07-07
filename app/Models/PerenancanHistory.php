<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PerenancanHistory extends Model
{
    protected $table = 'perencanaan_histories';

    protected $fillable = [
        'historiable_type', 'historiable_id', 'aksi',
        'data_snapshot', 'perubahan', 'catatan', 'diubah_oleh',
    ];

    protected function casts(): array
    {
        return [
            'data_snapshot' => 'array',
            'perubahan' => 'array',
            'waktu_perubahan' => 'datetime',
        ];
    }

    public function historiable(): MorphTo { return $this->morphTo(); }
    public function pengubah() { return $this->belongsTo(User::class, 'diubah_oleh'); }
}
