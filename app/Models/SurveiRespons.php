<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveiRespons extends Model
{
    protected $table = 'survei_respons';

    protected $fillable = [
        'survei_template_id', 'responden_id', 'token_anonim',
        'nama_responden', 'email_responden', 'identifier_responden',
        'demografi', 'ip_address', 'completed_at',
    ];

    protected $casts = [
        'demografi'    => 'array',
        'completed_at' => 'datetime',
    ];

    public function template() { return $this->belongsTo(SurveiTemplate::class, 'survei_template_id'); }
    public function responden() { return $this->belongsTo(User::class, 'responden_id'); }
    public function jawabans() { return $this->hasMany(SurveiJawaban::class); }
}
