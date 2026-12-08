<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Rtm extends Model
{
    use LogsActivity, SoftDeletes;
    use \App\Models\Concerns\LogsDeletionSnapshot;

    protected $table = 'rtms';

    protected $fillable = [
        'tahun_akademik_id', 'unit_kerja_id', 'nama', 'tanggal', 'tanggal_selesai', 'jam_mulai', 'jam_selesai',
        'jadwal_harian', 'tempat', 'deskripsi', 'agenda', 'notulen', 'input_review',
        'notulen_document_id', 'dokumentasi_document_id',
        'status', 'pemimpin_rapat_id', 'created_by',
    ];

    protected $casts = [
        'tanggal'         => 'date',
        'tanggal_selesai' => 'date',
        'jadwal_harian'   => 'array',
        'agenda'          => 'array',
        'input_review'    => 'array',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['nama', 'tanggal', 'tanggal_selesai', 'status', 'unit_kerja_id'])->logOnlyDirty();
    }

    /** Rangkaian acara lebih dari 1 hari? (tanggal_selesai diisi & beda dari tanggal mulai). */
    public function isMultiHari(): bool
    {
        return $this->tanggal_selesai !== null && ! $this->tanggal_selesai->isSameDay($this->tanggal);
    }

    /**
     * Jumlah hari yg BENAR-BENAR ada kegiatannya (tanggal utama + tiap entri jadwal_harian) —
     * BUKAN selisih kalender tanggal..tanggal_selesai, krn rangkaian acara bisa punya jeda
     * (mis. RTM tanggal 24 & 26, tanggal 25 tak ada rapat sama sekali).
     */
    public function jumlahHariRapat(): int
    {
        return 1 + count($this->jadwal_harian ?? []);
    }

    /** Label tanggal siap-tampil: "20 Agustus 2026" atau rentang "20–21 Agustus 2026" / lintas bulan/tahun. */
    public function rentangTanggalLabel(): string
    {
        if (! $this->tanggal) return '-';
        if (! $this->isMultiHari()) return $this->tanggal->translatedFormat('d F Y');

        $mulai = $this->tanggal;
        $selesai = $this->tanggal_selesai;
        if ($mulai->isSameMonth($selesai) && $mulai->isSameYear($selesai)) {
            return $mulai->translatedFormat('d') . '–' . $selesai->translatedFormat('d F Y');
        }
        if ($mulai->isSameYear($selesai)) {
            return $mulai->translatedFormat('d F') . ' – ' . $selesai->translatedFormat('d F Y');
        }
        return $mulai->translatedFormat('d F Y') . ' – ' . $selesai->translatedFormat('d F Y');
    }

    /**
     * Butir agenda dikelompokkan per tanggal (item tanpa 'tanggal' sendiri jatuh ke tanggal
     * mulai RTM). Hanya benar-benar berguna dipakai tampilan saat isMultiHari(); RTM 1 hari
     * tetap bisa pakai ini juga — hasilnya cuma 1 grup.
     * @return \Illuminate\Support\Collection<string,array> key = 'Y-m-d', value = agenda items (dgn 'nomor' asli)
     */
    public function agendaPerHari(): \Illuminate\Support\Collection
    {
        $tanggalDefault = $this->tanggal?->format('Y-m-d');
        return collect($this->agenda ?? [])
            ->values()
            ->map(fn ($a, $i) => $a + ['nomor' => $a['nomor'] ?? ($i + 1)])
            ->groupBy(fn ($a) => $a['tanggal'] ?? $tanggalDefault);
    }

    /**
     * Jam sesi utk tanggal tertentu — jatuh ke jadwal_harian bila ada entrinya (RTM multi-hari,
     * jam bisa beda tiap hari), atau ke jam_mulai/jam_selesai RTM utk RTM 1 hari.
     * @return array{jam_mulai: ?string, jam_selesai: ?string}
     */
    public function jamUntukTanggal(string $tanggalYmd): array
    {
        $entry = collect($this->jadwal_harian ?? [])->firstWhere('tanggal', $tanggalYmd);
        if ($entry) {
            return ['jam_mulai' => $entry['jam_mulai'] ?? null, 'jam_selesai' => $entry['jam_selesai'] ?? null];
        }
        return ['jam_mulai' => $this->jam_mulai, 'jam_selesai' => $this->jam_selesai];
    }

    /** Label jam siap-tampil utk tanggal tsb, mis. "08:00–16:00", atau null bila tak ada jam. */
    public function jamLabelUntukTanggal(string $tanggalYmd): ?string
    {
        $jam = $this->jamUntukTanggal($tanggalYmd);
        if (! $jam['jam_mulai']) return null;
        $label = substr($jam['jam_mulai'], 0, 5);
        if ($jam['jam_selesai']) $label .= '–' . substr($jam['jam_selesai'], 0, 5);
        return $label;
    }

    /**
     * Jam siap-tampil utk ringkasan singkat (hero/kartu daftar) — pada RTM 1 hari ini selalu
     * jam_mulai/jam_selesai; pada RTM multi-hari hanya dikembalikan BILA semua hari punya jam
     * sama persis (kalau beda-beda per hari, null — jangan tampilkan angka yg menyesatkan,
     * arahkan pembaca lihat rincian per-hari di tab Overview).
     */
    public function jamSeragamLabel(): ?string
    {
        if (! $this->isMultiHari()) {
            return $this->jam_mulai ? $this->jamLabelUntukTanggal($this->tanggal->format('Y-m-d')) : null;
        }
        $unik = collect($this->jadwal_harian ?? [])
            ->map(fn ($j) => ($j['jam_mulai'] ?? '') . '|' . ($j['jam_selesai'] ?? ''))
            ->unique();
        if ($unik->count() !== 1 || $unik->first() === '|') return null;
        return $this->jamLabelUntukTanggal($this->tanggal->format('Y-m-d'));
    }

    public function tahunAkademik()
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    /** Level RTM ini: Universitas (unit_kerja_id null) atau nama unit. */
    public function levelLabel(): string
    {
        return $this->unit_kerja_id === null ? 'Universitas' : ($this->unitKerja?->nama_unit ?? '-');
    }

    public function pemimpinRapat()
    {
        return $this->belongsTo(User::class, 'pemimpin_rapat_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pesertas()
    {
        return $this->hasMany(RtmPeserta::class);
    }

    public function keputusans()
    {
        return $this->hasMany(RtmKeputusan::class)->orderBy('nomor');
    }

    public function notulenDokumen()
    {
        return $this->belongsTo(Document::class, 'notulen_document_id');
    }

    public function dokumentasiDokumen()
    {
        return $this->belongsTo(Document::class, 'dokumentasi_document_id');
    }

    /** Surat/Nota Dinas undangan RTM ini (bisa lebih dari satu berkas) — dilampirkan ke email undangan peserta. */
    public function notaDinas()
    {
        return $this->morphMany(Document::class, 'kategori')
            ->where('tipe', 'nota_dinas_rtm')
            ->latest('id');
    }

    /** Bahan rapat diunggah masing-masing peserta — pakai Document agar ikut Pusat Arsip + visibilitas hierarki unit. */
    public function bahanPeserta()
    {
        return $this->morphMany(Document::class, 'kategori')
            ->where('tipe', 'bahan_rtm_peserta')
            ->latest('id');
    }

    /** Template/bahan disediakan penyelenggara RTM — terlihat semua peserta (shared_all). */
    public function bahanTemplate()
    {
        return $this->morphMany(Document::class, 'kategori')
            ->where('tipe', 'bahan_rtm_template')
            ->latest('id');
    }

    /** Dokumentasi kegiatan (foto/berkas) — diunggah penyelenggara RTM, terlihat semua peserta. */
    public function dokumentasiRtm()
    {
        return $this->morphMany(Document::class, 'kategori')
            ->where('tipe', 'dokumentasi_rtm')
            ->latest('id');
    }

    /** Absen hard copy (scan/foto lembar tanda tangan manual) — diunggah penyelenggara RTM. */
    public function absenRtm()
    {
        return $this->morphMany(Document::class, 'kategori')
            ->where('tipe', 'absen_rtm')
            ->latest('id');
    }

    public function statusLabel(): string
    {
        return match($this->status) {
            'rencana'       => 'Rencana',
            'terlaksana'    => 'Terlaksana',
            'tindak_lanjut' => 'Tindak Lanjut',
            'selesai'       => 'Selesai',
            default         => '-',
        };
    }

    public function statusColor(): array
    {
        return match($this->status) {
            'rencana'       => ['#94a3b8', '#f1f5f9', '#64748b'],
            'terlaksana'    => ['#2451a8', '#edf2fb', '#1d4ed8'],
            'tindak_lanjut' => ['#f07820', '#fff4ec', '#c2410c'],
            'selesai'       => ['#16a34a', '#dcfce7', '#15803d'],
            default         => ['#94a3b8', '#f1f5f9', '#64748b'],
        };
    }
}
