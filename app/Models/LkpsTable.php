<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LkpsTable extends Model
{
    protected $table = 'lkps_tables';

    protected $fillable = [
        'akreditasi_proses_id', 'nomor_tabel', 'nama', 'keterangan',
        'headers', 'data_baris', 'file_pendukung_id', 'last_edited_by',
    ];

    protected $casts = [
        'headers'    => 'array',
        'data_baris' => 'array',
    ];

    public function proses() { return $this->belongsTo(AkreditasiProses::class, 'akreditasi_proses_id'); }
    public function filePendukung() { return $this->belongsTo(Document::class, 'file_pendukung_id'); }
    public function lastEditor() { return $this->belongsTo(User::class, 'last_edited_by'); }
}
