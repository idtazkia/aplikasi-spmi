<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StandarVersiHistory extends Model
{
    protected $table = 'standar_versi_histories';

    protected $fillable = [
        'standar_mutu_id', 'versi', 'snapshot',
        'standar_revisi_request_id', 'changelog', 'created_by',
    ];

    protected $casts = [
        'snapshot' => 'array',
    ];

    public function standarMutu() { return $this->belongsTo(StandarMutu::class); }
    public function revisiRequest() { return $this->belongsTo(StandarRevisiRequest::class, 'standar_revisi_request_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
