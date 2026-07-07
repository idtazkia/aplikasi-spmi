<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AmiChecklist extends Model
{
    protected $table = 'ami_checklists';

    protected $fillable = [
        'ami_jadwal_id', 'standar_mutu_id', 'standar_indikator_id',
        'pertanyaan', 'kriteria_pemenuhan',
        'jawaban_auditi', 'temuan_auditor',
        'status_pemenuhan', 'bukti_document_id', 'urutan',
        'dinilai_oleh', 'dinilai_at',
    ];

    protected $casts = [
        'dinilai_at' => 'datetime',
    ];

    public function jadwal()
    {
        return $this->belongsTo(AmiJadwal::class, 'ami_jadwal_id');
    }

    public function standarMutu()
    {
        return $this->belongsTo(StandarMutu::class);
    }

    public function standarIndikator()
    {
        return $this->belongsTo(StandarIndikator::class);
    }

    public function buktiDokumen()
    {
        return $this->belongsTo(Document::class, 'bukti_document_id');
    }

    public function penilai()
    {
        return $this->belongsTo(User::class, 'dinilai_oleh');
    }

    /** Temuan AMI yang berasal dari (tertaut ke) checklist ini. */
    public function temuan()
    {
        return $this->hasOne(AmiTemuan::class, 'ami_checklist_id');
    }

    /** Teks "klausul standar yang dilanggar" dari standar + indikator/kriteria checklist. */
    public function klausulDilanggar(): string
    {
        $this->loadMissing(['standarMutu', 'standarIndikator']);
        $klausul = trim(($this->standarMutu->kode ?? '') . ' ' . ($this->standarMutu->nama ?? ''));
        if ($this->standarIndikator?->nama) {
            $klausul = trim($klausul . ' — ' . $this->standarIndikator->nama);
        } elseif (!empty($this->kriteria_pemenuhan)) {
            $klausul = trim($klausul . ' — ' . $this->kriteria_pemenuhan);
        }
        return \Illuminate\Support\Str::limit($klausul, 250, '');
    }

    /** Saran rekomendasi awal dari kriteria pemenuhan checklist. */
    public function rekomendasiAwal(): ?string
    {
        return !empty($this->kriteria_pemenuhan)
            ? ('Pastikan terpenuhinya: ' . $this->kriteria_pemenuhan)
            : null;
    }

    public function statusLabel(): string
    {
        return match($this->status_pemenuhan) {
            'memenuhi'       => 'Memenuhi',
            'melampaui'      => 'Melampaui',
            'belum_memenuhi' => 'Belum Memenuhi',
            'menyimpang'     => 'Menyimpang',
            'belum_dinilai'  => 'Belum Dinilai',
            default          => '-',
        };
    }

    public function statusColor(): array
    {
        return match($this->status_pemenuhan) {
            'memenuhi'       => ['#16a34a', '#dcfce7', '#15803d'],
            'melampaui'      => ['#0d9488', '#ccfbf1', '#0f766e'],
            'belum_memenuhi' => ['#f07820', '#fff4ec', '#c2410c'],
            'menyimpang'     => ['#dc2626', '#fee2e2', '#dc2626'],
            'belum_dinilai'  => ['#94a3b8', '#f1f5f9', '#64748b'],
            default          => ['#94a3b8', '#f1f5f9', '#64748b'],
        };
    }
}
