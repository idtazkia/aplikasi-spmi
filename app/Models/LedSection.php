<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LedSection extends Model
{
    protected $fillable = [
        'akreditasi_proses_id', 'bab', 'sub_bab', 'urutan',
        'judul', 'konten_rich_text', 'document_id',
        'last_edited_by', 'last_edited_at',
    ];

    protected $casts = [
        'last_edited_at' => 'datetime',
    ];

    public function proses() { return $this->belongsTo(AkreditasiProses::class, 'akreditasi_proses_id'); }
    public function dokumen() { return $this->belongsTo(Document::class, 'document_id'); }
    public function lastEditor() { return $this->belongsTo(User::class, 'last_edited_by'); }

    public function isEmpty(): bool
    {
        return empty(trim(strip_tags($this->konten_rich_text ?? '')));
    }
}
