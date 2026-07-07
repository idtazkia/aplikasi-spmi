# SPMI Tazkia — Todo List & Roadmap

> Roadmap pengembangan modul SPMI lengkap sesuai Permendikbudristek 53/2023 (PPEPP).
> Status saat ini: ≈35% siap SPMI penuh.

---

## ✅ SELESAI

### Modul Inti (Fase 0)
- [x] Setup Laravel 13 + dependencies (Livewire 4, Tailwind v4, Alpine, Spatie Permission/Activitylog, openspout, dompdf)
- [x] Auth + RBAC (admin, lpm, pimpinan_unit, dosen_staf)
- [x] Layout sidebar Tazkia (warna brand biru `#2451a8` + oranye `#f07820`)
- [x] Master Data: Unit Kerja, Program Studi, Tahun Akademik, Users
- [x] Visi-Misi-Tujuan + history per unit kerja & periode
- [x] Perencanaan: RIP → Renstra → Renop + Roadmap + Sasaran Strategis + IKU
- [x] Standar Mutu + Sasaran Mutu (struktur dasar — belum SN-Dikti)
- [x] Akreditasi: 5 instrumen + 9 kriteria + indikator + scoring engine + prediksi
- [x] Dashboard manajemen
- [x] UI polish semua halaman utama

---

## 🚧 FASE 1 — Fondasi Dokumen Mutu (4-6 minggu)

### Sprint 1: DMS Foundation (1.5-2 minggu) ✅ SELESAI
**Goal:** Document Management System yang reusable untuk semua modul.

#### 1.1 Database & Backend ✅
- [x] Migration `documents` (id, nama, tipe, kategori polymorphic, file_path, versi, status, dates, audit)
- [x] Migration `document_versions` (history file)
- [x] Migration `document_approvals` (multi-step approval queue)
- [x] Model `Document` + `DocumentVersion` + `DocumentApproval` + relationships
- [x] `DocumentService` (upload, uploadNewVersion, approve, submit, dedup hash)
- [x] `DocumentController` (download, preview, downloadVersion)
- [x] Setup `php artisan storage:link` + `.env` FILESYSTEM_DISK=public

#### 1.2 Livewire UI ✅
- [x] `Dokumen/Library` — list + filter (tipe, unit, status) + pagination + stats cards
- [x] Modal upload terintegrasi (form + WithFileUploads validation)
- [x] Modal upload versi baru (changelog + file)
- [x] Modal version history (timeline + download per versi)
- [x] Modal hapus konfirmasi
- [x] Submit for review + Approve action (RBAC admin/lpm)

#### 1.3 Routes & Sidebar ✅
- [x] Routes `/dokumen` (library), `/dokumen/{doc}/download`, `/preview`, `/versi/{v}/download`
- [x] Sidebar menu item "Dokumen" (level 1, setelah Visi Misi)

**Acceptance — TESTED ✅:**
- Upload PDF/DOCX/XLSX max 25MB
- Filter multi-criteria (tipe, unit, status, search)
- Version history + download versi lama
- Approve workflow draft → review → approved
- Dedup via hash sha256
- Activity log via Spatie
- HTTP 200 di `/dokumen`

---

### Sprint 2: 3 Dokumen SPMI Wajib (1-1.5 minggu) ✅ SELESAI
**Goal:** Kebijakan, Manual, Formulir SPMI sesuai Permendikbudristek 53/2023.

#### 2.1 Database ✅
- [x] Migration `kebijakan_spmis` (judul, no_dokumen, isi longtext, rujukan_hukum json, istilah_definisi json, document_id)
- [x] Migration `manual_spmis` (5 tahapan PPEPP longtext, ruang_lingkup, tujuan, pihak_terlibat json)
- [x] Migration `formulir_spmis` (nama, kode unique, kategori, link ke Document)
- [x] Model `KebijakanSpmi` (+ casts array, relationships)
- [x] Model `ManualSpmi` (+ progressTahapan helper)
- [x] Model `FormulirSpmi` (+ aktif scope)

#### 2.2 Livewire UI ✅
- [x] `DokumenMutu/Kebijakan/Index` (list + filter + create modal sederhana)
- [x] `DokumenMutu/Kebijakan/Show` (rich view + Quill editor + dynamic rujukan_hukum + glossary + SK upload)
- [x] `DokumenMutu/Manual/Index` (list + progress PPEPP bar)
- [x] `DokumenMutu/Manual/Show` (6 tabs: 5 PPEPP + Info, Quill editor per tahap, pihak terlibat editor)
- [x] `DokumenMutu/Formulir/Index` (gallery grid berwarna per kategori + upload + edit)
- [x] Workflow: draft → submit review → approve (RBAC admin|lpm)

#### 2.3 Routes & Sidebar ✅
- [x] Routes `/dokumen-mutu/{kebijakan|manual|formulir}/*` (5 routes)
- [x] Sidebar group "Dokumen Mutu" (collapse Alpine.js): Kebijakan, Manual, Formulir
- [x] `DokumenMutuTemplateSeeder` — 1 Kebijakan, 1 Manual lengkap (5/5 PPEPP), 10 Formulir SPMI realistis

**Acceptance — TESTED ✅:**
- 6 endpoints HTTP 200 (3 index + 2 show + DMS library)
- Quill rich text editor terintegrasi (model name match)
- Manual 5 tabs PPEPP + 1 tab Info + indicator dot terisi/kosong
- Auto-attach file via DocumentService (FormulirSpmi otomatis buat Document record)
- Approval workflow (draft → review → approved)
- Activity log via Spatie
- Migration data seeded sukses

---

### Sprint 3: Restruktur Standar Mutu → SN-Dikti (1.5 minggu) ✅ SELESAI
**Goal:** Struktur 24 SN-Dikti + pernyataan ABCD + indikator + dokumen referensi.

#### 3.1 Database ✅
- [x] Migration ALTER `standar_mutus` (kategori enum, kelompok enum, parent_id, urutan, pernyataan_standar, strategi_pencapaian, pic_unit_id, softDeletes)
- [x] Migration `standar_pernyataans` (ABCD: audience, behavior, competence, degree, pernyataan_lengkap)
- [x] Migration `standar_indikators` (kode, formula, satuan, baseline, target, jenis_target enum, target_min/max, frekuensi)
- [x] Migration `standar_dokumen_referensis` (pivot ke Document + peran enum + catatan + unique pair)
- [x] Backfill existing data: deskripsi → pernyataan_standar via DB::statement

#### 3.2 Model Update ✅
- [x] Update `StandarMutu` — kategori/kelompok scopes, picUnit/parent/children/pernyataans/indikators/dokumens relationships, kategoriLabel/kelompokLabel helpers
- [x] `StandarPernyataan` — auto-generate pernyataan_lengkap via booted saving hook
- [x] `StandarIndikator` — targetLabel() helper (min/max/range)
- [x] `StandarDokumenReferensi` — peranLabel() helper

#### 3.3 Seeder ✅
- [x] `SnDiktiSeeder` — 24 standar: 8 Pendidikan (SN-PEND-01..08), 8 Penelitian (SN-LIT-01..08), 8 PkM (SN-PKM-01..08), masing-masing dengan pernyataan default sesuai Permendikbudristek 53/2023

#### 3.4 Livewire UI ✅
- [x] `Mutu/StandarIndex` — 3 tabs kategori (SN-Dikti/Tambahan PT/Unit Kerja) + stats cards berwarna + search + tree view dikelompokkan per kelompok dengan badge counter
- [x] `Mutu/StandarShow` — hero banner navy + 4 pill tabs (Pernyataan/Indikator/Dokumen/Sasaran) + counter per tab
- [x] Tab Pernyataan ABCD — 4 field warna berbeda + auto-preview kalimat real-time + CRUD
- [x] Tab Indikator — formula + satuan + baseline + jenis target (min/max/range dinamis)
- [x] Tab Dokumen — picker dari DMS Library + peran (rujukan_hukum/pendukung/turunan) + duplicate check
- [x] Tab Sasaran — list sasaran mutu yang reference standar ini

**Acceptance — TESTED ✅:**
- 24 SN-Dikti ter-seed terverifikasi (8+8+8)
- HTTP 200 di `/mutu/standar` (index) + `/mutu/standar/1` + `/mutu/standar/24`
- Tree view per kategori + kelompok berwarna
- ABCD auto-generate kalimat lengkap via saving hook
- Indikator dengan formula + target dinamis (min/max/range)
- DMS picker terintegrasi dengan duplicate prevention
- Activity log via Spatie
- Existing data tidak hilang (deskripsi → pernyataan_standar copied)

---

## 📋 FASE 2 — AMI Lengkap (6-8 minggu)

### Sprint 4: Master Auditor + Perencanaan Audit (2 minggu) ✅ SELESAI
- [x] Tabel `auditors` (status lead/member/trainee, sertifikasi, bidang_kompetensi json, aktif)
- [x] Tabel `auditor_pelatihans` (riwayat pelatihan + sertifikat document_id)
- [x] Tabel `ami_periodes` (tahun_akademik_id, status draft/aktif/selesai, sk_no, ruang_lingkup json)
- [x] Tabel `ami_jadwals` (auditi_unit, lead_auditor, jam, ruangan, scope_standar_ids json, status)
- [x] Tabel `ami_tim_auditors` (pivot dengan role lead/member/observer + unique pair)
- [x] 5 models dengan helpers (statusLabel, sertifikatExpiringSoon, scopeStandars)
- [x] Livewire `Ami/Auditor/Index` (CRUD + dynamic bidang_kompetensi + stats 4 cards + alert sertifikat expired)
- [x] Livewire `Ami/Periode/Index` (CRUD + banner aktif + progress bar jadwal selesai)
- [x] Livewire `Ami/Jadwal/Index` (List/Calendar toggle + scope picker 3 kategori standar + tim auditor checkbox + lead auditor)
- [x] Routes `/ami/{auditor|periode|jadwal}`
- [x] Sidebar group "AMI" dengan collapse 3 submenu

**Acceptance — TESTED ✅:**
- 3 endpoints HTTP 200
- Master auditor dengan kualifikasi + sertifikasi tracking + expiring alert (≤3 bulan)
- Periode AMI dengan banner aktif + progress bar
- Jadwal AMI list view + calendar view (agenda grouped by date)
- Scope picker per kategori (SN-Dikti/Tambahan PT/Unit Kerja)
- Tim auditor multi-select dengan role lead/member/observer
- AmiTimAuditor sync otomatis saat save

### Sprint 5: Pelaksanaan + Checklist (2 minggu) ✅ SELESAI
- [x] Tabel `ami_checklists` (per indikator + status_pemenuhan + bukti_document)
- [x] Tabel `ami_visit_logs` (opening/audit_visit/closing + peserta json + notulen rich text)
- [x] Livewire `Ami/Pelaksanaan/Show` dengan 3 tabs (Opening/Checklist/Closing)
- [x] Sidebar standar scope dengan progress bar per standar
- [x] Generate checklist otomatis dari indikator standar
- [x] Form penilaian (status sesuai/sebagian/tidak_sesuai + bukti upload via DMS)
- [x] Quill rich text untuk notulen visit log
- [x] Stats 5 cards (total/sesuai/sebagian/tidak_sesuai/belum)

### Sprint 6: Temuan + CAR/RTL (2 minggu) ✅ SELESAI
- [x] Tabel `ami_temuans` (kode_temuan auto-generate, 5 kategori KTS Major/Minor/Observasi/AOC/OFI + akar_masalah + dampak + rekomendasi + klausul)
- [x] Tabel `ami_car_rtls` (rencana + pic + target + verifikasi auditor + bukti_penyelesaian)
- [x] Model `AmiTemuan::generateKode()` auto-increment (AMI-2025-TEM-001)
- [x] Livewire `Ami/Temuan/Index` dengan stats 5 kategori + filter periode/kategori/status
- [x] Modal Temuan + Modal RTL + Modal Verifikasi (RBAC admin|lpm)
- [x] Action "Mark Realized" → status in_progress → menunggu verifikasi
- [x] Auto-close temuan saat semua RTL closed

### Sprint 7: Laporan AMI (1 minggu) ✅ SELESAI
- [x] Tabel `ami_laporans` (statistik json + ringkasan_eksekutif + rekomendasi + pdf/excel document_id)
- [x] Model `AmiLaporan` + relationships
- [x] `AmiLaporanService` (generateStatistik, buildPdf, buildExcel)
- [x] PDF Template `exports/ami-laporan-pdf.blade.php` (4 section: Ringkasan, Statistik, Detail Temuan, Rekomendasi) via dompdf
- [x] Excel export 3 sheets (Ringkasan, Temuan Detail, RTL Detail) via openspout v5 (withFontBold/withFontColor/withBackgroundColor)
- [x] Livewire `Ami/Laporan/Index` dengan generator modal (pilih periode + tipe + format)
- [x] Auto-save ke Document Library (tipe='laporan')
- [x] Quick stats card per laporan

---

## 📋 FASE 3 — Pengendalian & Peningkatan (3-4 minggu)

### Sprint 8: RTM (1 minggu) ✅ SELESAI
- [x] Tabel `rtms` (agenda json, notulen rich text, input_review json, status 4 stage)
- [x] Tabel `rtm_pesertas` (user_id atau eksternal + status kehadiran)
- [x] Tabel `rtm_keputusans` (PIC unit/user + target + tindak lanjut + bukti)
- [x] 3 models dengan helpers
- [x] Livewire RTM Index + Form (agenda dinamis) + Show (4 tabs: Overview/Peserta/Notulen Quill/Keputusan)
- [x] Sidebar group "Pengendalian"

### Sprint 9: Continuous Improvement + Benchmarking (1 minggu) ✅ SELESAI
- [x] Tabel `ci_aktivitas` (sumber 7 enum + kategori + baseline + target + strategi + dampak_terukur json)
- [x] Tabel `benchmarkings` (PT pembanding + jenis + hasil_observasi json + rekomendasi json)
- [x] 2 models dengan helpers
- [x] Livewire CI Index + Form (dampak terukur dinamis)
- [x] Livewire Benchmarking Index + Form (observasi & rekomendasi dinamis)

### Sprint 10: Workflow Revisi Standar (1-1.5 minggu) ✅ SELESAI
- [x] Tabel `standar_revisi_requests` (usulan_perubahan json diff + sumber_referensi json + 6 status workflow)
- [x] Tabel `standar_versi_histories` (snapshot json + versi auto-increment)
- [x] 2 models dengan relationships
- [x] `StandarRevisiService` (snapshot, apply transactional, restore versi lama)
- [x] Livewire Index + Form (multi-field diff dengan live nilai_lama autofill)
- [x] Livewire Show (4-stage workflow timeline + side-by-side diff view + action modal)
- [x] 5 action: submit_review, approve, reject, revisi_lagi, apply (RBAC admin|lpm)
- [x] Approval flow lengkap dengan reviewer + approver + timestamps

---

## 📋 FASE 4 — Monev + Survei (4-5 minggu)

### Sprint 11: Monev Terjadwal (2 minggu) ✅ SELESAI
- [x] Tabel `monev_periodes` (frekuensi 4 enum + status 4-stage) + `monev_pelaksanaans` (auto-compute deviasi/persen/status via booted hook)
- [x] Livewire Periode Index modal + Pelaksanaan Index/Form page + upload bukti via DMS

### Sprint 12: Survei Kepuasan (2 minggu) ✅ SELESAI
- [x] 4 tabel (`templates`, `pertanyaans`, `respons`, `jawabans`) + slug publik auto-generate
- [x] 6 tipe pertanyaan (likert/rating/nps/pilihan_ganda/multi/essay) + kategori_dimensi utk IKM
- [x] 4 Livewire: Index, Builder (inline editor + reorder + opsi dinamis), PublicForm anonim di /s/{slug}, Analisis (IKM keseluruhan + per dimensi + distribusi)
- [x] Public route tanpa auth + layout auth + thank you page

### Sprint 13: Tracer Study (1 minggu) ✅ SELESAI
- [x] Tabel `tracer_alumnis` (status pekerjaan 5 enum + kesesuaian bidang + gaji range + lokasi) + `tracer_kepuasan_penggunas` (7 dimensi SN-Dikti)
- [x] Livewire Index dengan 4 stats (total/bekerja/avg_masa_tunggu/sesuai_bidang) + filter prodi/tahun/status
- [x] Form alumni dengan opsi inline tambah kuesioner kepuasan pengguna lulusan dalam 1 submit

---

## 📋 FASE 5 — Akreditasi Lanjutan (5-6 minggu)

### Sprint 14: Master Akreditasi Prodi (1 minggu)
- [ ] Tabel `akreditasi_prodi_aktifs`, `akreditasi_histori`
- [ ] Reminder otomatis (12, 6, 3 bulan sebelum expired)

### Sprint 15: LED & LKPS (3-4 minggu)
- [ ] Tabel `akreditasi_proses`, `led_sections`, `lkps_tables`, `akreditasi_bukti_evidences`
- [ ] Rich editor LED per bagian + spreadsheet LKPS + evidence upload

---

## 📋 FASE 6 — Fitur Pendukung Cross-Cutting (3-4 minggu)

### Sprint 16: Notification System ✅ (1 minggu)
- [x] Tabel `app_notifications` (id, user_id, tipe, judul, pesan, level, aksi_url, related polymorphic, read_at)
- [x] Model `AppNotification` (helpers: isRead, markAsRead, levelColor, tipeIcon)
- [x] `NotificationService` (notify + dedup 7 hari + broadcastToAdmins + 5 generator)
- [x] Trigger generator: RTL overdue, akreditasi expired (≤1 thn), monev due, audit upcoming, RTM keputusan overdue
- [x] Artisan command `notif:generate` + scheduled daily 07:00
- [x] Livewire Bell topbar (badge + dropdown 10 terbaru + mark read)
- [x] Livewire Index page (filter tipe/status/search + stats 4-card + bulk action)

### Sprint 17: Workflow Approval Engine ✅ (1.5 minggu)
- [x] Tabel `approval_workflows`, `approval_workflow_steps`, `approval_requests`, `approval_actions`
- [x] Model dengan helpers: statusColor, progress, canActBy, eligibleApprovers
- [x] `ApprovalService` (createRequest, submit, approve, reject, requestRevision, cancel) + notify ke approver
- [x] Workflow Template CRUD (Index + Form) — drag-urutan step, role/user approver, tipe (review/approval/signoff), SLA hari
- [x] Approval Center Inbox (3 tab: Inbox Saya / Permohonan Saya / Semua) + stats 4-card
- [x] Detail Show page: Tahapan workflow visual, Timeline aksi, Action modal (approve/reject/revisi/cancel)
- [x] Route + sidebar integration (`Approval Center` untuk semua, `Workflow Template` untuk admin|lpm)

### Sprint 18: Report Generator ✅ (1 minggu)
- [x] `ReportController` dengan 10 endpoint (Monev/AMI/IKM/Tracer PDF+XLSX, LED PDF, LKPS XLSX)
- [x] Template PDF reuseable (`reports._layout`) dengan header + footer + stat-grid + badge styling
- [x] Template Monev PDF (capaian + status status_capaian + rekap 6-card)
- [x] Template AMI PDF (kategori M/Mi/O + status tindak lanjut)
- [x] Template IKM PDF (konversi PermenPAN 14/2017: Mean × 25, mutu A-D)
- [x] Template Tracer PDF (status pekerjaan, masa tunggu, gaji)
- [x] Template LED PDF (rich text dari `isi` per section)
- [x] Excel via openspout streaming (low memory): Monev, AMI, IKM, Tracer + LKPS multi-tabel
- [x] Report Center Livewire (`/reports`) dengan kartu per kategori + tombol PDF/XLSX inline
- [x] Sidebar entry "Report Center"

### Sprint 19: Calendar & Schedule ✅ (0.5 minggu)
- [x] `CalendarService` (agregator 7 sumber event: AMI jadwal, Monev periode, Monev deadline, RTL target, RTM target, Akreditasi expired, Akreditasi target)
- [x] JSON endpoint `/api/calendar/events?start&end&sources` untuk FullCalendar consume
- [x] Livewire Calendar Index page dengan FullCalendar v6 (CDN) — locale id, 3 view: Month/Week/List
- [x] Filter source dengan checkbox + color-coded legend (auto-refetch saat toggle)
- [x] Sidebar "30 Hari ke Depan" inline upcoming events
- [x] Event detail modal (Alpine.js) dengan judul, tanggal, detail + tombol "Buka Detail" deep-link
- [x] Highlight RTL/RTM overdue (warna merah + ⚠ emoji)
- [x] Layout `@stack('scripts')` ditambahkan untuk inject FullCalendar assets

---

## 📊 Progress Summary

| Fase | Status | Estimasi | % Selesai |
|------|--------|----------|-----------|
| Fase 0 (Inti) | ✅ Selesai | - | 100% |
| Fase 1 (Dokumen Mutu) | ✅ Selesai | 4-6 minggu | 100% |
| Fase 2 (AMI) | ✅ Selesai | 6-8 minggu | 100% |
| Fase 3 (Pengendalian) | ✅ Selesai | 3-4 minggu | 100% |
| Fase 4 (Monev + Survei) | ✅ Selesai | 4-5 minggu | 100% |
| Fase 5 (Akreditasi Lanjutan) | ✅ Selesai | 5-6 minggu | 100% |
| Fase 6 (Pendukung) | ✅ Selesai | 3-4 minggu | 100% (Sprint 16-19 ✅) |

**Total estimasi sisa: 25-33 minggu (6-8 bulan)**

---

## 🎯 Aktif Sekarang

### 🎉 FASE 1 SELESAI (4 Juni 2026)
- **Sprint 1** ✅ DMS Foundation
- **Sprint 2** ✅ 3 Dokumen SPMI Wajib (Kebijakan + Manual 5 tabs PPEPP + Formulir)
- **Sprint 3** ✅ Restruktur Standar Mutu → 24 SN-Dikti + ABCD

### 🎉 FASE 2 SELESAI (4 Juni 2026)
- **Sprint 4** ✅ Master Auditor + Periode AMI + Jadwal
- **Sprint 5** ✅ Pelaksanaan Audit (3 tabs Opening/Checklist/Closing)
- **Sprint 6** ✅ Temuan AMI 5 kategori + CAR/RTL + Verifikasi
- **Sprint 7** ✅ Laporan AMI + Export PDF (dompdf) + Excel (openspout)

### 🎉 FASE 3 SELESAI (5 Juni 2026)
- **Sprint 8** ✅ RTM (4 tabs: Overview/Peserta/Notulen Quill/Keputusan) + agenda dinamis
- **Sprint 9** ✅ Continuous Improvement (sumber 7 enum + dampak terukur) + Benchmarking (observasi + gap + rekomendasi)
- **Sprint 10** ✅ Workflow Revisi Standar (4-stage timeline + diff view + RBAC approval + versi history snapshot)

**Aplikasi sekarang ≈ 85% siap SPMI penuh** (dari sebelumnya 75%).

**Berikutnya: FASE 4 — Monev + Survei + Tracer Study (4-5 minggu)**
- Sprint 11: Monev Terjadwal (bulanan/triwulan/semester/tahunan)
- Sprint 12: Survei Kepuasan (5 audience + builder + analisis IKM)
- Sprint 13: Tracer Study Alumni + Kepuasan Pengguna Lulusan

Last updated: 2026-06-05
