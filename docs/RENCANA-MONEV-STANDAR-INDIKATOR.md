# Rencana Implementasi — MONEV Mengacu ke `StandarIndikator`

> **STATUS: ✅ SELESAI diimplementasikan di LOKAL (20 Jun 2026).** Migrasi `standar_indikator_id`,
> relasi model, cascade form Standar→Indikator (auto-isi target/satuan), dropdown + hint, dan
> pencocokan panel AMI per-indikator (badge "MONEV: capaian" pada butir checklist) sudah berfungsi & teruji.
> Belum deploy ke produksi. Bagian #11 (refactor `SasaranMutu`) tetap di luar lingkup.


> Rekomendasi #1: menjadikan **`StandarIndikator`** (indikator pencapaian standar yang ditetapkan
> di tahap **Penetapan** PPEPP) sebagai **sumber tunggal** indikator yang diukur MONEV dan diaudit AMI,
> menggantikan `indikator` berupa teks bebas.
>
> Status: **rencana** (belum dikoding). Dikerjakan di lokal dulu, uji, baru deploy.

---

## 1. Tujuan
- Menyatukan rantai **Penetapan → MONEV → AMI** pada satu entitas indikator (`StandarIndikator`).
- **Target/satuan/frekuensi** MONEV ditarik dari Standar (Penetapan), bukan diketik ulang.
- Memungkinkan **pencocokan per-indikator** antara capaian MONEV dan butir checklist AMI
  (menyempurnakan panel review MONEV di Pelaksanaan AMI yang kini hanya match per-standar).

## 2. Kondisi saat ini (ringkas)
| Entitas | Kunci indikator | Target |
|---|---|---|
| `MonevPelaksanaan` | `indikator` = **teks bebas** (default dari `SasaranMutu.judul`) | diketik manual di form |
| `AmiChecklist` | `standar_indikator_id` → **`StandarIndikator`** | otomatis dari `StandarIndikator.target` |

Keduanya hanya berbagi `standar_mutu_id` → tidak bisa dicocokkan per-indikator.

`StandarIndikator` sudah lengkap: `kode, nama, formula, satuan, baseline, target, jenis_target(min/max/range), target_min, target_max, frekuensi`.

## 3. Desain target
1. `MonevPelaksanaan` mendapat kolom baru **`standar_indikator_id`** (nullable FK).
2. Form MONEV memakai **cascade**: pilih **Standar** → pilih **Indikator** (dari `StandarIndikator` milik standar itu) → `target`, `satuan`, `frekuensi` **auto-terisi** (read-only/disarankan, boleh override hanya bila perlu).
3. Kolom **`indikator` (string) DIPERTAHANKAN** sebagai *snapshot label* (diisi otomatis dari `StandarIndikator.nama`) → kompatibel dengan data lama, laporan, dan panel AMI yang membaca `$m->indikator`.
4. `sasaran_mutu_id` tetap **opsional** (tautan ke sasaran Renop/akreditasi), tidak lagi menjadi sumber indikator utama.
5. Panel review MONEV di AMI dicocokkan per **`standar_indikator_id`** (fallback ke `standar_mutu_id` untuk data lama).

---

## 4. Perubahan teknis (berkas terdampak)

### 4.1 Migrasi DB (baru — additive, aman)
Berkas baru: `database/migrations/xxxx_add_standar_indikator_id_to_monev_pelaksanaans.php`
- `ALTER TABLE monev_pelaksanaans ADD standar_indikator_id BIGINT NULL` setelah `standar_mutu_id`,
  `->constrained('standar_indikators')->nullOnDelete()`, + index.
- **Tidak mengubah/menghapus** kolom lain. `down()` cukup `dropConstrainedForeignId`.
- Karena nullable → **semua data MONEV lama tetap valid** (nilainya NULL).

### 4.2 Model
- `app/Models/MonevPelaksanaan.php`
  - Tambah `standar_indikator_id` ke `$fillable`.
  - Relasi baru: `standarIndikator()` → `belongsTo(StandarIndikator::class)`.
- `app/Models/StandarIndikator.php`
  - (Opsional) relasi `monevs()` → `hasMany(MonevPelaksanaan::class)` untuk pelaporan.

### 4.3 Form MONEV — `app/Livewire/Monev/Pelaksanaan/Form.php`
- Tambah properti `public ?int $standar_indikator_id = null;`
- Ubah cascade:
  - `updatedStandarMutuId($id)` → muat daftar `StandarIndikator` untuk standar itu (ke render), reset `standar_indikator_id`.
  - **Ganti** sumber auto-fill: `updatedStandarIndikatorId($id)` → set `indikator = $ind->nama`, `target = $ind->target` (atau target_min/max sesuai `jenis_target`), `satuan = $ind->satuan`.
  - `updatedSasaranMutuId()` lama: **dipertahankan tapi diturunkan prioritas** (hanya mengisi bila indikator standar belum dipilih) — atau dijadikan jalur alternatif "indikator non-standar".
- Validasi: tambah `'standar_indikator_id' => 'nullable|exists:standar_indikators,id'`.
  `indikator` tetap `required` (terisi otomatis dari nama indikator).
- `render()`: sediakan `$indikators` (StandarIndikator untuk `standar_mutu_id` terpilih).
- Saat edit data lama (tanpa `standar_indikator_id`): form tetap menampilkan `indikator` teks lama; pelapor bisa **memetakan** ke indikator standar bila mau.

### 4.4 View Form — `resources/views/livewire/monev/pelaksanaan/form.blade.php`
- Tambah dropdown **Indikator (dari Standar)** yang muncul setelah Standar dipilih (`wire:model.live="standar_indikator_id"`).
- `target` & `satuan` ditandai "diambil dari Standar" (read-only/hint), boleh ditimpa hanya bila dicentang "override".

### 4.5 Index/daftar MONEV — `resources/views/livewire/monev/pelaksanaan/index.blade.php`
- Tampilkan nama indikator dari relasi bila ada: `$m->standarIndikator?->nama ?? $m->indikator`.
- (Opsional) badge "indikator standar" vs "indikator bebas (legacy)".

### 4.6 Panel review MONEV di AMI — `app/Livewire/Ami/Pelaksanaan/Show.php` + `show.blade.php`
- Saat ini: `MonevPelaksanaan::where('unit_kerja_id', …)->where('standar_mutu_id', activeStandarId)`.
- Tambahan: kelompokkan/cocokkan per `standar_indikator_id` sehingga **tiap butir checklist**
  (yang punya `standar_indikator_id`) bisa menampilkan capaian MONEV indikator yang sama persis.
- Tetap sediakan fallback per-standar untuk indikator/data lama yang `standar_indikator_id`-nya NULL.

---

## 5. Backward-compatibility data MONEV lama
- Kolom baru **nullable** → tidak ada data yang rusak; record lama: `standar_indikator_id = NULL`, `indikator` (teks) tetap tampil.
- Kolom `indikator` (string) **tidak dihapus** → laporan & panel lama tetap jalan.
- **Opsional (skrip best-effort, terpisah, tidak wajib):** memetakan data lama dengan mencocokkan
  `monev.indikator` (teks) ↔ `StandarIndikator.nama` pada `standar_mutu_id` yang sama; bila cocok unik,
  isi `standar_indikator_id`. Dijalankan manual + laporan hasil (berapa cocok/ambigu), **tanpa** menimpa teks.
- Tidak ada perubahan paksa: pelapor dapat melengkapi `standar_indikator_id` saat mengedit record lama.

## 6. Strategi target (single source)
- Default: `target`/`satuan` MONEV = nilai dari `StandarIndikator` saat indikator dipilih.
- `capaian` tetap diisi unit. `deviasi`/`persen_capaian` dihitung otomatis (sudah ada di `booted()` model).
- Override target hanya lewat aksi eksplisit (mis. checkbox), agar konsistensi target Penetapan terjaga.

---

## 7. Urutan eksekusi (bertahap, lokal dulu)
1. Migrasi tambah `standar_indikator_id` (+ jalankan `php artisan migrate` lokal).
2. Model: fillable + relasi.
3. Form MONEV: properti, cascade, auto-fill, validasi, render `$indikators`.
4. View form: dropdown indikator + hint target.
5. Index MONEV: tampilkan nama indikator dari relasi.
6. Panel AMI: pencocokan per-indikator + fallback.
7. (Opsional) skrip pemetaan data lama — laporan saja, tidak menimpa.

## 8. Pengujian
- **Unit/flow (tinker, rollback):**
  - Pilih Standar→Indikator → `target/satuan/indikator` auto-terisi; simpan → `standar_indikator_id` terisi.
  - Edit record lama (NULL) → tetap tampil, bisa dipetakan.
  - Render Form, Index, dan Panel AMI sebagai pengelola institusi & pengelola unit.
- **Panel AMI:** butir checklist dengan `standar_indikator_id` menampilkan capaian MONEV indikator yang sama; indikator tanpa MONEV → state kosong.
- **Regresi:** data MONEV lama tetap tampil di Index & Panel (lewat fallback `standar_mutu_id`).

## 9. Deploy
- **Berbeda dari deploy sebelumnya: ADA migrasi DB.** Setelah sinkron berkas ke server:
  `php artisan migrate --force` (additive, nullable → aman, tanpa downtime), lalu rebuild cache
  (`config:cache`, `route:cache`, `view:cache`).
- Backup tabel `monev_pelaksanaans` sebelum migrasi (mis. `mysqldump … monev_pelaksanaans`).
- Rollback: `php artisan migrate:rollback --step=1` (drop kolom baru) — data `indikator` lama utuh.

## 10. Risiko & mitigasi
| Risiko | Mitigasi |
|---|---|
| Standar belum punya `StandarIndikator` (Stage 2 import belum lengkap) | Jalur "indikator bebas (legacy)" tetap tersedia; dorong impor indikator standar |
| Pelapor terbiasa mengetik indikator | Dropdown indikator + auto-fill mempercepat; teks bebas tetap fallback |
| Target di MONEV pernah di-override beda dari Standar | Tampilkan target Standar sebagai acuan; override eksplisit & tercatat |
| Data lama tak bisa dicocokkan otomatis | Pemetaan bersifat opsional & best-effort; tidak memblokir |

## 11. Di luar lingkup (item terpisah)
- **Rekomendasi #2** (refactor `SasaranMutu` agar tertaut `StandarIndikator`) — dokumen/PR terpisah.
- **Stage 2 impor `StandarIndikator`** untuk 16 standar sisanya — prasyarat agar dropdown indikator kaya;
  bisa berjalan paralel.
- Prefill checklist AMI dari MONEV (Opsi 2) & auto-flag temuan (Opsi 3) — tahap lanjutan setelah rantai menyatu.

## 12. Definition of Done
- [ ] Kolom `standar_indikator_id` ada & terisi untuk record baru.
- [ ] Form MONEV cascade Standar→Indikator dengan target/satuan auto.
- [ ] Index & Panel AMI menampilkan indikator dari relasi; data lama tetap tampil.
- [ ] Panel AMI mencocokkan capaian MONEV per-indikator pada butir checklist.
- [ ] Semua uji lokal hijau; migrasi teruji + rollback teruji.
- [ ] Deploy: berkas sinkron, `migrate --force` sukses, cache dibangun, health check 200/302.
