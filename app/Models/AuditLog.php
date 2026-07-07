<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id', 'aksi', 'model', 'model_id',
        'data_lama', 'data_baru', 'ip_address', 'user_agent',
    ];

    protected function casts(): array
    {
        return ['data_lama' => 'array', 'data_baru' => 'array'];
    }

    public function user() { return $this->belongsTo(User::class); }

    public static function catat(string $aksi, ?Model $model = null, array $dataLama = [], array $dataBaru = []): void
    {
        static::create([
            'user_id'    => auth()->id(),
            'aksi'       => $aksi,
            'model'      => $model ? get_class($model) : null,
            'model_id'   => $model?->getKey(),
            'data_lama'  => $dataLama ?: null,
            'data_baru'  => $dataBaru ?: null,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
