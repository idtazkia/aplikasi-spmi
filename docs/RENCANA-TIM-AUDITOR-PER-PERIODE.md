# Rencana Implementasi — Tim Auditor per Periode AMI (Opsi B)

> **STATUS: ✅ SELESAI di LOKAL (20 Jun 2026).** Keputusan: peran Ketua+Sekretaris+Anggota; independensi
> **blokir keras**; penjadwalan **wajib dari tim periode** (fallback pool bila tim belum dibentuk); master
> `status` direlabel **Kapasitas**; cetak **SK PDF** (ReportController). Belum deploy ke produksi.


> Membuat entitas **Tim Auditor per Periode**: keanggotaan + peran (Ketua/Sekretaris/Anggota) ditetapkan
> per `ami_periode_id` (analog SK Rektor tiap siklus), penjadwalan hanya memilih dari anggota tim periode itu,
> mendukung rotasi & cetak "SK Tim". Selaras praktik AMI: tim ditetapkan ulang tiap siklus, auditor tidak
> mengaudit unit sendiri (independensi).
>
> Status: **RENCANA** (belum dikoding). Dikerjakan di lokal dulu, uji, baru deploy.

---

## 1. Tujuan
- Tim auditor (siapa + peran + Ketua) ditetapkan **per periode**, bisa berbeda tiap siklus.
- **Master Auditor** tetap sebagai **pool** persisten (kualifikasi/sertifikasi); peran Ketua tidak lagi atribut permanen.
- Penjadwalan audit hanya memilih auditor dari **tim periode** yang bersangkutan.
- Mendukung **rotasi & independensi** (auditor tidak mengaudit unit sendiri) dan **cetak SK Tim**.

## 2. Kondisi saat ini
- `Auditor` (master) = pool global; kolom `status` (lead/member/trainee) dipakai sebagai peran **permanen**.
- `isKetuaAuditor()` membaca `status=lead` master → **Ketua bersifat global/permanen** (kurang tepat).
- Penugasan tim hanya per-jadwal (`AmiTimAuditor`: ami_jadwal_id, auditor_id, role lead/member); belum ada "tim periode".
- `AmiPeriode` sudah punya `sk_no` & `sk_document_id` (metadata SK tersedia).

## 3. Desain target
1. Tabel baru **`ami_periode_auditors`** = keanggotaan tim per periode (auditor_id, peran).
2. **Master `status`** dimaknai ulang sebagai **kapasitas/kualifikasi** ("mampu jadi Ketua") — bukan peran aktual.
3. **Ketua aktual** = anggota tim periode ber-peran `ketua`. Hak *plotting* jadwal mengikuti Ketua **periode itu**.
4. **Penjadwalan** (`Ami/Jadwal/Form`): pilihan lead + anggota dibatasi ke **anggota tim periode** jadwal tsb.
5. **Cetak SK Tim** per periode (Ketua/Sekretaris/Anggota + sk_no + tanda tangan).
6. **Independensi**: tandai/cegah penugasan auditor pada jadwal yang auditi-nya = unit auditor sendiri.

---

## 4. Perubahan teknis

### 4.1 Migrasi DB (additive)
Berkas: `xxxx_create_ami_periode_auditors_table.php`
```
ami_periode_auditors
  id
  ami_periode_id  FK → ami_periodes  (cascadeOnDelete)
  auditor_id      FK → auditors      (cascadeOnDelete)
  peran           ENUM('ketua','sekretaris','anggota')  default 'anggota'
  timestamps
  unique(ami_periode_id, auditor_id)         // satu auditor satu peran per periode
  index(ami_periode_id, peran)
```
(SK no/tanggal sudah ada di `ami_periodes.sk_no`; bila perlu tanggal SK → tambah kolom `sk_tanggal` nullable.)

### 4.2 Model
- **`AmiPeriode`**:
  - `timAuditors()` → belongsToMany(Auditor, 'ami_periode_auditors')->withPivot('peran').
  - `ketua()` → timAuditors()->wherePivot('peran','ketua') (ambil pertama).
  - helper `auditorIds()`, `isAnggotaTim(int $auditorId)`, `syncTim(array $ketua, array $sekretaris, array $anggota)`.
- **`Auditor`**: `periodes()` → belongsToMany(AmiPeriode, ...)->withPivot('peran').
- **`User`**:
  - `isKetuaAuditorDi(?AmiPeriode $p)`: auditor user ber-peran 'ketua' di periode itu.
  - `isKetuaAuditor()` (dipakai luas) → **period-aware**: true bila Ketua pada **periode AMI aktif**; *fallback* ke master `status=lead` bila periode aktif belum punya tim (masa transisi) agar tak ada yang patah.
  - `canPlanAmi()` → pengelola (`ami.view`) ATAU Ketua tim periode aktif.
  - `auditorRoleIn(AmiJadwal)` tetap (per jadwal) — tak berubah.

### 4.3 UI — kelola Tim Auditor per Periode
- Komponen baru **`App\Livewire\Ami\Periode\Tim`** (atau bagian di `Ami/Periode/Index`), akses `ami.view`.
- Pilih periode → kelola anggota dari **pool master auditor aktif**: tetapkan **Ketua (1)**, **Sekretaris (0–1)**, **Anggota (≥1)**; isi/lihat `sk_no` & tanggal.
- Validasi: tepat 1 Ketua; auditor unik; minimal jumlah anggota (mis. ≥2).
- Route: `ami/periode/{periode}/tim` (name `ami.periode.tim`), di grup `permission:ami.view`.
- Sidebar/menu "Periode" diberi aksi "Kelola Tim".

### 4.4 Penjadwalan (`Ami/Jadwal/Form`)
- Daftar `lead_auditor_id` & `tim_auditor_ids` **difilter** ke `AmiPeriode::find($ami_periode_id)->auditorIds()`.
- `lead_auditor_id` default = Ketua tim periode (boleh diganti ke anggota tim).
- Validasi `save()`: lead & anggota yang dipilih **harus** anggota tim periode → else error.
- **Independensi**: bila auditor (unit user-nya) == `auditi_unit_id` → tampilkan peringatan; opsi blokir (lihat keputusan #2).

### 4.5 Cetak SK Tim
- View cetak `resources/views/ami/periode/sk-tim.blade.php` (atau route PDF via ReportController):
  periode, `sk_no`, tanggal, daftar Ketua/Sekretaris/Anggota (nama + unit/kualifikasi), blok tanda tangan Rektor/Ketua LPM.
- Tombol "Cetak SK" di halaman Tim.

### 4.6 Master Auditor (`Ami/Auditor`)
- Tetap mengelola pool: identitas, NIP, kualifikasi, sertifikasi, `aktif`.
- Label `status` diubah menjadi **"Kapasitas"** (lead = layak Ketua) + keterangan bahwa **peran aktual ditetapkan per periode**.

---

## 5. Backward-compatibility
- Tabel baru + kolom nullable → tidak mengubah data lama.
- `AmiTimAuditor` (penugasan per jadwal) **tetap**; hanya pilihan auditornya kini dibatasi tim periode untuk jadwal **baru**.
- `isKetuaAuditor()` **fallback** ke master `status=lead` saat periode aktif belum punya tim → perilaku lama (oversight Ketua, plotting) tetap berfungsi sampai admin mengisi tim periode.
- **Seeder transisi opsional**: bentuk tim periode AKTIF dari master sekarang (semua `status=lead` → Ketua/anggota) agar langsung setara perilaku lama.

## 6. Urutan eksekusi (lokal dulu)
1. Migrasi `ami_periode_auditors` (+ `sk_tanggal` bila perlu) → `migrate`.
2. Model: relasi + helper (AmiPeriode, Auditor, User period-aware).
3. Komponen + view kelola Tim Periode + route + menu.
4. Penyesuaian Jadwal Form (filter + validasi + default Ketua + cek independensi).
5. Cetak SK Tim.
6. Penyesuaian label Master Auditor.
7. (Opsional) seeder transisi tim periode aktif.

## 7. Pengujian (tinker + Livewire, rollback)
- Kelola tim: set Ketua/Sekretaris/Anggota → tersimpan; validasi 1 Ketua.
- `isKetuaAuditor()`/`canPlanAmi()` period-aware: Ketua periode A bisa plotting di periode A; bukan-Ketua tidak.
- Jadwal Form: hanya anggota tim periode muncul; pilih luar-tim → ditolak; default lead = Ketua.
- Independensi: auditor unit X dijadwalkan mengaudit unit X → peringatan/blokir.
- Cetak SK menampilkan komposisi benar.
- Regresi: periode tanpa tim → fallback master tetap jalan.

## 8. Deploy
- **Ada migrasi DB** → `php artisan migrate --force`, lalu (opsional) seeder transisi `--class=...`, lalu sinkron berkas + rebuild cache.
- Backup tabel terdampak (`auditors`, `ami_periodes`, `ami_tim_auditors`) / full dump sebelum migrasi.
- Rollback: `migrate:rollback --step=1`.

## 9. Risiko & mitigasi
| Risiko | Mitigasi |
|---|---|
| Perilaku Ketua/plotting berubah saat rilis | Fallback ke master `status=lead` bila tim periode belum diisi |
| Pool kecil → susah penuhi independensi | Independensi sebagai peringatan (default), blokir opsional |
| Auditor lama ter-assign di jadwal lama di luar tim | Hanya berlaku untuk jadwal baru; jadwal lama tidak divalidasi ulang |

## 10. Di luar lingkup
- Workflow persetujuan/penerbitan SK elektronik (tanda tangan digital).
- Penilaian kinerja auditor antar-periode.

## 11. Definition of Done
- [ ] Tabel `ami_periode_auditors` + relasi/he­lper.
- [ ] Halaman kelola Tim per Periode (Ketua/Sekretaris/Anggota + SK).
- [ ] `isKetuaAuditor`/`canPlanAmi` period-aware (dengan fallback).
- [ ] Jadwal Form memfilter ke tim periode + validasi + default Ketua + cek independensi.
- [ ] Cetak SK Tim.
- [ ] Master Auditor relabel "Kapasitas".
- [ ] Uji lokal hijau (termasuk regresi fallback) + migrasi/rollback teruji.

## 12. Keputusan yang perlu Anda tetapkan
1. **Peran**: `Ketua + Sekretaris + Anggota` (rekomendasi) atau cukup `Ketua + Anggota`?
2. **Independensi** saat auditor = unit sendiri: **peringatan saja** (rekomendasi) atau **blokir keras**?
3. **Penjadwalan**: **wajib** dari tim periode (rekomendasi) atau masih boleh dari seluruh pool (longgar)?
4. **Master `status`**: dipertahankan sebagai **Kapasitas** (rekomendasi) atau dihapus sepenuhnya?
5. **Cetak SK**: HTML print biasa (rekomendasi, cepat) atau PDF via ReportController (seperti laporan AMI)?
