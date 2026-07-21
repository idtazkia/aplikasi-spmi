<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles, LogsActivity;

    protected $fillable = ['nama_lengkap', 'email', 'nip', 'password', 'unit_kerja_id', 'is_active', 'google_id', 'avatar'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['nama_lengkap', 'email', 'nip', 'unit_kerja_id', 'is_active'])
            ->logOnlyDirty();
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class);
    }

    /** Semua unit kerja yang dijabat user (many-to-many; mencakup unit utama). */
    public function units()
    {
        return $this->belongsToMany(UnitKerja::class, 'user_units', 'user_id', 'unit_kerja_id')
            ->withPivot('jabatan')->withTimestamps();
    }

    /** ID semua unit yang dijabat user (untuk independensi & cakupan multi-unit). Fallback ke unit utama. */
    public function allUnitIds(): array
    {
        $ids = $this->relationLoaded('units') ? $this->units->pluck('id') : $this->units()->pluck('unit_kerjas.id');
        $ids = $ids->map(fn ($v) => (int) $v)->all();
        if (empty($ids) && $this->unit_kerja_id) $ids = [(int) $this->unit_kerja_id];
        return array_values(array_unique($ids));
    }

    /**
     * Unit yang sedang AKTIF (konteks pilihan setelah login). Disimpan di session 'active_unit_id'.
     * Default/fallback: unit utama (users.unit_kerja_id). Selalu divalidasi termasuk milik user.
     */
    public function activeUnitId(): ?int
    {
        $sessId = (int) session('active_unit_id');
        $mine = $this->allUnitIds();
        if ($sessId && in_array($sessId, $mine, true)) return $sessId;
        return $this->unit_kerja_id ? (int) $this->unit_kerja_id : ($mine[0] ?? null);
    }

    public function activeUnit(): ?UnitKerja
    {
        $id = $this->activeUnitId();
        return $id ? UnitKerja::find($id) : null;
    }

    /**
     * Daftar konteks yang bisa dipilih user setelah login:
     * tiap unit yang ia jabat (+ jabatan), dan "Auditor" bila ia auditor.
     * @return array<int,array{type:string,id:?int,label:string,sub:?string}>
     */
    public function availableContexts(): array
    {
        $ctx = [];
        foreach ($this->units()->orderBy('nama_unit')->get() as $unit) {
            $ctx[] = [
                'type'  => 'unit',
                'id'    => (int) $unit->id,
                'label' => $unit->nama_unit,
                'sub'   => $unit->pivot->jabatan ?: ucfirst(str_replace('_', ' ', $unit->tipe_unit)),
            ];
        }
        if ($this->isAuditor()) {
            $ctx[] = ['type' => 'auditor', 'id' => null, 'label' => 'Auditor', 'sub' => 'Audit Mutu Internal'];
        }
        return $ctx;
    }

    public function hasMultipleContexts(): bool
    {
        return count($this->availableContexts()) > 1;
    }

    /** Mode konteks aktif: 'auditor' (hanya bila ia auditor) atau 'unit'. */
    public function activeMode(): string
    {
        return (session('active_mode') === 'auditor' && $this->isAuditor()) ? 'auditor' : 'unit';
    }

    /**
     * Sedang bertindak sebagai AUDITEE (pimpinan unit), bukan auditor?
     * True hanya untuk pengguna multi-konteks yang memilih mode unit — saat itu fungsi
     * auditor (mis. membuat temuan) dinonaktifkan walau ia punya hak auditor.
     */
    public function inAuditeeMode(): bool
    {
        return $this->hasMultipleContexts() && $this->activeMode() === 'unit';
    }

    /**
     * Boleh MEMBUAT temuan audit? HANYA auditor (terdaftar & aktif) yang menjalankan audit,
     * dan TIDAK sedang bertindak sebagai auditee (mode unit/pimpinan). Pengelola (admin/LPM)
     * yang bukan auditor tidak membuat temuan — mereka mengelola/meninjau, bukan mengaudit.
     */
    public function canCreateTemuan(): bool
    {
        return $this->isAuditor() && ! $this->inAuditeeMode();
    }

    /**
     * Unit yang menjadi KONFLIK KEPENTINGAN bila orang ini menjadi auditor:
     * semua unit yang ia jabat (allUnitIds) + seluruh turunannya.
     * Dipakai untuk menegakkan independensi AMI (mis. Dekan tak boleh audit prodi di bawahnya).
     */
    public function auditConflictUnitIds(): array
    {
        $result = [];
        foreach (UnitKerja::whereIn('id', $this->allUnitIds())->get() as $unit) {
            $result[] = (int) $unit->id;
            $result = array_merge($result, $unit->descendantIds());
        }
        return array_values(array_unique($result));
    }

    /** True bila user boleh melihat SEMUA prodi (level universitas / penjaminan mutu / LPPM). */
    public function canAccessAllProdi(): bool
    {
        if ($this->hasAnyRole(['admin', 'lpm', 'pimpinan_universitas'])) return true;
        return $this->activeUnit()?->tipe_unit === 'universitas';
    }

    /**
     * ID prodi yang boleh diakses user sesuai unit kerjanya.
     * null = tak dibatasi (semua prodi). Array = hanya prodi dalam lingkup unit
     * (fakultas → prodi di bawahnya; prodi → dirinya; unit pendukung → tak ada prodi).
     */
    public function accessibleProdiIds(): ?array
    {
        if ($this->canAccessAllProdi()) return null;

        $unit = $this->activeUnit();   // konteks aktif (fallback ke unit utama)
        if (!$unit) return [];

        if ($unit->tipe_unit === 'program_studi') {
            return ProgramStudi::where('unit_kerja_id', $unit->id)->pluck('id')->all();
        }
        if ($unit->tipe_unit === 'fakultas') {
            $prodiUnitIds = UnitKerja::where('parent_id', $unit->id)->pluck('id');
            return ProgramStudi::whereIn('unit_kerja_id', $prodiUnitIds)->pluck('id')->all();
        }
        return []; // unit pendukung / lembaga lain → tak ada prodi
    }

    public function getNameAttribute()
    {
        return $this->nama_lengkap;
    }

    /** Pengelola tingkat institusi (admin/LPM/Rektorat) — boleh kelola lintas unit. */
    public function isInstitutionalManager(): bool
    {
        return $this->hasAnyRole(['admin', 'lpm', 'pimpinan_universitas']);
    }

    /** Pengelola standar tingkat institusi (boleh kelola SN-Dikti & Tambahan PT, semua unit). */
    public function isInstitutionalStandarManager(): bool
    {
        return $this->isInstitutionalManager();
    }

    /** Boleh kelola Visi-Misi-Tujuan unit ini? (institusi: semua; unit: hanya unitnya). */
    public function canManageVisiMisiUnit(?int $unitId): bool
    {
        if (!$this->can('visi_misi.manage')) return false;
        if ($this->isInstitutionalManager()) return true;
        return $unitId !== null && (int) $unitId === (int) $this->unit_kerja_id;
    }

    /** Periode VMT (rentang renstra) = institusi saja. */
    public function canManageVisiMisiPeriode(): bool
    {
        return $this->isInstitutionalManager() && $this->can('visi_misi.manage');
    }

    /** Boleh kelola monev capaian unit ini? (institusi: semua; unit: lingkup unitnya + anak unit). */
    public function canManageMonevUnit(?int $unitId): bool
    {
        // Staf yang menerima disposisi MONEV untuk unit ini boleh mengisi, meski tanpa peran.
        if ($unitId !== null && $this->hasDisposisiAktif('monev', $unitId)) return true;
        if (!$this->can('monev.manage')) return false;
        if ($this->isInstitutionalManager()) return true;
        if ($unitId === null) return false;
        $units = $this->accessibleUnitIds();
        return $units === null || in_array((int) $unitId, array_map('intval', $units), true);
    }

    // ─── Disposisi (delegasi pekerjaan pimpinan → staf) ───

    public function disposisiMasuk()
    {
        return $this->hasMany(\App\Models\Disposisi::class, 'penerima_user_id');
    }

    public function disposisiDiberikan()
    {
        return $this->hasMany(\App\Models\Disposisi::class, 'pemberi_user_id');
    }

    /** Punya disposisi AKTIF berjenis tertentu (untuk membuka akses modul via Gate::before)? */
    public function hasDisposisiAktifJenis(string $jenis): bool
    {
        return $this->disposisiMasuk()->where('jenis', $jenis)
            ->whereIn('status', \App\Models\Disposisi::AKTIF)->exists();
    }

    /** Punya disposisi AKTIF apa pun (jenis apa saja)? Untuk membuka akses baca Dokumen & AMI unit. */
    public function hasAnyDisposisiAktif(): bool
    {
        return $this->disposisiMasuk()
            ->whereIn('status', \App\Models\Disposisi::AKTIF)->exists();
    }

    /** Punya disposisi AKTIF berjenis tertentu untuk unit tertentu (untuk scoping unit)? */
    public function hasDisposisiAktif(string $jenis, ?int $unitId): bool
    {
        if ($unitId === null) return false;
        return $this->disposisiMasuk()->where('jenis', $jenis)
            ->where('unit_kerja_id', $unitId)
            ->whereIn('status', \App\Models\Disposisi::AKTIF)->exists();
    }

    /** Label tampilan untuk satu kunci peran (sumber tunggal penamaan peran). */
    public static function roleName(?string $key): string
    {
        return [
            'admin'                => 'Administrator',
            'lpm'                  => 'Lembaga Penjaminan Mutu (LPM)',
            'pimpinan_universitas' => 'Rektor',
            'wakil_rektor'         => 'Wakil Rektor',
            'pimpinan_fakultas'    => 'Dekan',
            'pimpinan_prodi'       => 'Kaprodi',
            'pimpinan_unit'        => 'Pimpinan Unit',
            'dosen'                => 'Dosen',
            'staf'                 => 'Staf',
            'asesor_internal'      => 'Asesor Internal',
        ][$key] ?? \Illuminate\Support\Str::headline((string) $key);
    }

    /** Label peran yang ramah ditampilkan (gabungan bila multi-peran). */
    public function roleLabel(): string
    {
        $names = $this->getRoleNames();
        if ($names->isEmpty()) return 'Pengguna';
        return $names->map(fn ($n) => self::roleName($n))->implode(' · ');
    }

    /** Boleh memberi disposisi? (pimpinan berjenjang / pengelola). */
    public function canDisposisi(): bool
    {
        return $this->hasAnyRole(['admin', 'lpm', 'pimpinan_universitas', 'wakil_rektor', 'pimpinan_fakultas', 'pimpinan_prodi', 'pimpinan_unit']);
    }

    /** Kandidat penerima disposisi: pengguna pada unit lingkup pemberi (mis. staf/dosen), kecuali diri & pengelola institusi. */
    public function bawahanCandidates()
    {
        $unitIds = $this->accessibleUnitIds(); // null = semua (admin/lpm/pimpinan universitas)
        $q = \App\Models\User::where('id', '!=', $this->id)
            ->whereDoesntHave('roles', fn ($r) => $r->whereIn('name', ['admin', 'lpm', 'pimpinan_universitas']));
        if ($unitIds !== null) {
            $q->where(function ($w) use ($unitIds) {
                $w->whereIn('unit_kerja_id', $unitIds)
                  ->orWhereHas('units', fn ($u) => $u->whereIn('unit_kerjas.id', $unitIds));
            });
        }
        return $q->orderBy('nama_lengkap')->get();
    }

    /** Periode monev (jadwal institusi) = institusi saja. */
    public function canManageMonevPeriode(): bool
    {
        return $this->isInstitutionalManager() && $this->can('monev.manage');
    }

    /** Boleh kelola akreditasi (Master/Proses/LED/LKPS/evidence) prodi ini? (institusi: semua; unit: prodi lingkupnya). */
    public function canManageAkreditasiProdi(?int $prodiId): bool
    {
        if (!$this->can('akreditasi.manage')) return false;
        if ($this->canAccessAllProdi()) return true;
        if ($prodiId === null) return false;
        $ids = $this->accessibleProdiIds();
        return $ids === null || in_array((int) $prodiId, array_map('intval', $ids), true);
    }

    /** Boleh kelola Akreditasi Institusi & Profil Institusi? (admin/LPM/Pimpinan Universitas dengan izin akreditasi). */
    public function canManageAkreditasiInstitusi(): bool
    {
        return $this->can('akreditasi.manage')
            && $this->hasAnyRole(['admin', 'lpm', 'pimpinan_universitas']);
    }

    /** Boleh kelola data tracer alumni prodi ini? (institusi/universitas: semua; unit: prodi lingkupnya). */
    public function canManageTracerProdi(?int $prodiId): bool
    {
        if (!$this->can('tracer.manage')) return false;
        if ($this->canAccessAllProdi()) return true;
        if ($prodiId === null) return false;
        $ids = $this->accessibleProdiIds();
        return $ids === null || in_array((int) $prodiId, array_map('intval', $ids), true);
    }

    /** Boleh kelola dokumen unit ini (DMS & Dokumen Mutu)? (institusi: semua; unit: lingkupnya). */
    public function canManageDokumenUnit(?int $unitId): bool
    {
        if ($unitId !== null && $this->hasDisposisiAktif('dokumen', $unitId)) return true;
        if (!$this->can('dokumen.manage')) return false;
        if ($this->isInstitutionalManager()) return true;
        if ($unitId === null) return false;
        $units = $this->accessibleUnitIds();
        return $units === null || in_array((int) $unitId, array_map('intval', $units), true);
    }

    /** Boleh menyetujui/mengesahkan dokumen (gatekeeper tingkat institusi). */
    public function canApproveDokumen(): bool
    {
        return $this->isInstitutionalManager() && $this->can('dokumen.manage');
    }

    /** Boleh kelola Renstra (& sasaran strategis/IKU/roadmap) unit ini? (institusi: semua; unit: lingkupnya). */
    public function canManageRenstraUnit(?int $unitId): bool
    {
        if (!$this->can('renstra.manage')) return false;
        if ($this->isInstitutionalManager()) return true;
        if ($unitId === null) return false;
        $units = $this->accessibleUnitIds();
        return $units === null || in_array((int) $unitId, array_map('intval', $units), true);
    }

    /** Boleh kelola Renop (& sasaran mutunya) unit ini? (institusi: semua; unit: lingkupnya). */
    public function canManageRenopUnit(?int $unitId): bool
    {
        if (!$this->can('renop.manage')) return false;
        if ($this->isInstitutionalManager()) return true;
        if ($unitId === null) return false;
        $units = $this->accessibleUnitIds();
        return $units === null || in_array((int) $unitId, array_map('intval', $units), true);
    }

    /**
     * Boleh kelola RTM (Rapat Tinjauan Manajemen) unit ini? RTM berjenjang: Universitas,
     * Fakultas, dan Prodi masing-masing punya RTM sendiri (praktik lazim SPMI Indonesia).
     * unitId=null = RTM tingkat Universitas (unit payung) — institusi selalu boleh; unit lain tidak.
     */
    public function canManageRtmUnit(?int $unitId): bool
    {
        if (!$this->can('pengendalian.manage')) return false;
        if ($this->isInstitutionalManager()) return true;
        if ($unitId === null) return false;
        $units = $this->accessibleUnitIds();
        return $units === null || in_array((int) $unitId, array_map('intval', $units), true);
    }

    /** Boleh kelola siklus AMI penuh (periode, jadwal, auditor, temuan, laporan, verifikasi RTL). */
    public function canManageAmi(): bool
    {
        return $this->can('ami.view');
    }

    // ───────────────────────── Auditor AMI (Ketua/Anggota) ─────────────────────────

    /** Record auditor (master) milik user, bila ia terdaftar sebagai auditor. */
    public function auditor()
    {
        return $this->hasOne(Auditor::class);
    }

    /** Apakah user terdaftar sebagai auditor aktif? */
    public function isAuditor(): bool
    {
        return (bool) $this->auditor()->where('aktif', true)->first();
    }

    /**
     * Ketua tim audit — kini ditetapkan PER PERIODE (tabel ami_periode_auditors, peran 'ketua').
     * True bila user menjadi Ketua pada periode AMI yang masih aktif.
     * Fallback (masa transisi): bila BELUM ada satu pun tim periode terdefinisi, pakai master status='lead'.
     */
    public function isKetuaAuditor(): bool
    {
        $auditorId = $this->auditor()->value('id');
        if (! $auditorId) return false;

        $adaTimPeriode = \DB::table('ami_periode_auditors')->exists();
        if ($adaTimPeriode) {
            return \DB::table('ami_periode_auditors')
                ->join('ami_periodes', 'ami_periodes.id', '=', 'ami_periode_auditors.ami_periode_id')
                ->where('ami_periode_auditors.auditor_id', $auditorId)
                ->where('ami_periode_auditors.peran', 'ketua')
                ->where('ami_periodes.status', 'aktif')
                ->whereNull('ami_periodes.deleted_at')
                ->exists();
        }

        // Fallback transisi: belum ada tim periode mana pun.
        return $this->auditor()->where('aktif', true)->where('status', 'lead')->exists();
    }

    /** Apakah user Ketua tim pada periode tertentu? */
    public function isKetuaAuditorDi(?AmiPeriode $periode): bool
    {
        if (! $periode) return false;
        $auditorId = $this->auditor()->value('id');
        return $auditorId !== null
            && $periode->ketuaTim()->where('auditors.id', $auditorId)->exists();
    }

    /** Peran user pada satu jadwal AMI: 'lead' (Ketua) | 'member' (Anggota) | 'observer' | null. */
    public function auditorRoleIn(AmiJadwal $jadwal): ?string
    {
        $auditorId = $this->auditor()->value('id');
        if (! $auditorId) return null;
        if ((int) $jadwal->lead_auditor_id === (int) $auditorId) return 'lead';
        $role = \DB::table('ami_tim_auditors')
            ->where('ami_jadwal_id', $jadwal->id)
            ->where('auditor_id', $auditorId)
            ->value('role');
        return $role ?: null;
    }

    /**
     * Boleh MEMBUKA (lihat) pelaksanaan audit jadwal ini?
     * Pengelola (ami.view) & Ketua tim (yang plotting/mengawasi) boleh membuka jadwal mana pun (oversight, read-only
     * bila tak ditugaskan). Auditor/observer lain hanya jadwal yang ditugaskan padanya.
     */
    public function canViewAmiPelaksanaan(AmiJadwal $jadwal): bool
    {
        if ($this->can('ami.view') || $this->isKetuaAuditor()) return true;
        return $this->auditorRoleIn($jadwal) !== null;
    }

    /** Boleh MENJALANKAN audit (visit, checklist, penilaian, buat temuan)? (pengelola atau Ketua/Anggota; observer tidak). */
    public function canConductAmi(AmiJadwal $jadwal): bool
    {
        if ($this->can('ami.view')) return true;
        return in_array($this->auditorRoleIn($jadwal), ['lead', 'member'], true);
    }

    /** Boleh FINALISASI/hapus (closing) audit jadwal ini? (pengelola atau Ketua). */
    public function canFinalizeAmi(AmiJadwal $jadwal): bool
    {
        if ($this->can('ami.view')) return true;
        return $this->auditorRoleIn($jadwal) === 'lead';
    }

    /** Auditor yang tergabung di tim AMI periode AKTIF mana pun (peran apa saja: ketua/sekretaris/anggota)? */
    public function isAuditorTimAktif(): bool
    {
        $auditorId = $this->auditor()->value('id');
        if (! $auditorId) return false;

        return \DB::table('ami_periode_auditors')
            ->join('ami_periodes', 'ami_periodes.id', '=', 'ami_periode_auditors.ami_periode_id')
            ->where('ami_periode_auditors.auditor_id', $auditorId)
            ->where('ami_periodes.status', 'aktif')
            ->whereNull('ami_periodes.deleted_at')
            ->exists();
    }

    /**
     * Boleh PLOTTING jadwal audit secara umum? (untuk akses menu/tombol).
     * Pengelola AMI (admin/LPM) ATAU seluruh anggota tim auditor periode aktif.
     * Pimpinan universitas TIDAK termasuk (mereka bukan pelaksana audit).
     */
    public function canPlanAmi(): bool
    {
        return $this->hasAnyRole(['admin', 'lpm']) || $this->isAuditorTimAktif();
    }

    /**
     * Boleh PLOTTING jadwal pada PERIODE tertentu?
     * Pengelola (admin/LPM): semua periode. Auditor: HANYA periode tempat ia menjadi anggota tim.
     */
    public function canPlanAmiPeriode(?AmiPeriode $periode): bool
    {
        // Hanya periode berstatus AKTIF yang boleh dijadwalkan (bukan draft/selesai/dibatalkan).
        if (! $periode || $periode->status !== 'aktif') return false;
        if ($this->hasAnyRole(['admin', 'lpm'])) return true;
        return $periode->isAnggotaTim($this->auditor()->value('id'));
    }

    /** Boleh menangani RTL (Rencana Tindak Lanjut) atas temuan unit ini? Ini wewenang AUDITEE (unit teraudit), bukan auditor. */
    public function canHandleRtl(?int $auditiUnitId): bool
    {
        if ($auditiUnitId !== null && $this->hasDisposisiAktif('ami_rtl', $auditiUnitId)) return true;
        if ($this->can('ami.view')) return true;            // pengelola (atas nama)
        if ($auditiUnitId === null) return false;
        $units = $this->accessibleUnitIds();
        return $units !== null && in_array((int) $auditiUnitId, array_map('intval', $units), true);
    }

    /**
     * Boleh VERIFIKASI (approve/tolak) RTL atas temuan jadwal ini?
     * Wewenang AUDITOR yang menjalankan audit (Ketua/Anggota) atau pengelola (LPM/admin). Auditi & observer tidak.
     */
    public function canVerifyRtl(?AmiJadwal $jadwal): bool
    {
        if ($this->can('ami.view')) return true;        // pengelola
        if ($this->isKetuaAuditor()) return true;       // Ketua tim (oversight)
        if (!$jadwal) return false;
        return in_array($this->auditorRoleIn($jadwal), ['lead', 'member'], true);
    }

    /**
     * Boleh MELIHAT detail satu temuan?
     * Sejalan dengan lingkup daftar /ami/temuan: pengelola & Ketua tim audit melihat semua;
     * auditee melihat temuan unit lingkupnya; auditor melihat temuan jadwal yang ditugaskan padanya / yang ia temukan.
     */
    public function canViewTemuan(AmiTemuan $temuan): bool
    {
        if ($this->canManageAmi() || $this->isKetuaAuditor()) return true;

        $units = $this->accessibleUnitIds();
        if ($units === null) return true;

        $jadwal = $temuan->jadwal;
        if ($jadwal && in_array((int) $jadwal->auditi_unit_id, array_map('intval', $units), true)) return true;

        if ($this->isAuditor()) {
            if ((int) $temuan->temukan_oleh === (int) $this->id) return true;
            if ($jadwal && $this->auditorRoleIn($jadwal) !== null) return true;
        }

        return false;
    }

    /**
     * Unit yang menjadi lingkup user (untuk membatasi temuan/RTL yang ditangani sebagai teraudit).
     * null = semua unit (admin/lpm/pimpinan universitas). Fakultas → termasuk prodi di bawahnya.
     */
    public function accessibleUnitIds(): ?array
    {
        if ($this->hasAnyRole(['admin', 'lpm', 'pimpinan_universitas'])) return null;
        $unit = $this->activeUnit();   // konteks aktif (fallback ke unit utama)
        if (!$unit) return [];
        return array_merge([$unit->id], UnitKerja::where('parent_id', $unit->id)->pluck('id')->all());
    }

    /**
     * Lingkup unit untuk MELIHAT laporan/capaian (read-only) — REKURSIF ke seluruh turunan.
     * Dipakai dashboard & laporan agar atasan (Wakil Rektor/Dekan) melihat capaian semua unit di bawahnya
     * berjenjang, tanpa menambah hak kelola. null = semua unit (admin/lpm/rektor).
     */
    public function reportableUnitIds(): ?array
    {
        if ($this->hasAnyRole(['admin', 'lpm', 'pimpinan_universitas'])) return null;
        $unit = $this->activeUnit();
        if (!$unit) return [];
        return array_merge([$unit->id], $unit->descendantIds());
    }

    /** Boleh menambah standar pada kategori ini? (institusi: semua; unit: hanya 'unit_kerja'). */
    public function canManageStandarKategori(string $kategori): bool
    {
        if (!$this->can('standar_mutu.manage')) return false;
        if ($this->isInstitutionalStandarManager()) return true;
        // Ikuti unit KONTEKS AKTIF (mis. saat pindah mode ke LPM), bukan unit primer.
        return $kategori === 'unit_kerja' && $this->activeUnitId() !== null;
    }

    /** Boleh edit/hapus standar tertentu? (unit: hanya standar internal milik unitnya). */
    public function canManageStandar(StandarMutu $s): bool
    {
        if (!$this->can('standar_mutu.manage')) return false;
        if ($this->isInstitutionalStandarManager()) return true;
        return $s->kategori === 'unit_kerja' && (int) $s->unit_kerja_id === (int) $this->activeUnitId();
    }
}
