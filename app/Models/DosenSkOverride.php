<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DosenSkOverride extends Model
{
    protected $fillable = ['nidn', 'jenis', 'document_id', 'uploaded_by'];

    public function document() { return $this->belongsTo(Document::class); }
    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }
}
