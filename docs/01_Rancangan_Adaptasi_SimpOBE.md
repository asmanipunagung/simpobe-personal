---
title: Rancangan Adaptasi Teknis & Roadmap — SimpOBE Personal SI UNDA
category: active-project
author: Agung Purwanto & K.I.N.A.N.T.I
updated: 2026-12-11
status: Approved
tags: [rancangan, adaptasi, simpobe, obe, podman, roadmap, si-unda]
---

# Rancangan Adaptasi Teknis & Peta Jalan Implementasi
## Adaptasi `Poekes/simpobe` → `simpobe-personal` (Khusus Dosen Pengampu SI UNDA)

> **Lokasi Repositori Target (Nanti Setelah Disetujui):** `~/workspace/simpobe-personal`  
> **PRD & SRS:** [[00a_PRD_SimpOBE_Personal|PRD]] · [[00b_SRS_SimpOBE_Personal|SRS]]

---

## 1. Peta Delta Adaptasi terhadap Upstream (`Poekes/simpobe`)

### A. Yang Dipertahankan Utuh (*Keep*)
- Seluruh struktur 16 tabel OBE (`profil_lulusan`, `cpl_prodi`, `cpl_pl`, `bahan_kajian`, `cpl_bk`, `mata_kuliah`, `bk_mk`, `cpl_mk`, `cpl_bk_mk`, `cpmk`, `sub_cpmk`, `relasi_capaian`, `metode_penilaian`).
- Editor RPS Livewire (`RpsManager`, `RpsList`) dan generator ekspor (`RpsPdfController`: PDF, DOCX, Excel Nilai Panjang, Moodle `.mbz`).
- Mesin analisis CPL (`CplAnalysisService`) & komponen evaluasi (`EvaluasiCpmkManager`, `KetercapaianCplManager`, `AnalisisCplManager`).

### B. Yang Dimodifikasi (*Modify*)
| Area | Kondisi di Upstream | Perubahan untuk Mode Personal |
| :--- | :--- | :--- |
| **Autentikasi & Rute** | Registrasi aktif, halaman `/informasi-kurikulum` & `/rps/{id}/pdf` publik | Matikan registrasi di `config/fortify.php`; pindahkan seluruh rute ke dalam `auth:sanctum` |
| **Lingkup Kelas & Semester** | `portofolios` unik di `(kode_mk, angkatan)`, `krs` belum punya kolom `kelas` | Tambah `kelas`, `tahun_akademik`, `semester`; ubah kunci unik portofolio menjadi `(kode_mk, tahun_akademik, semester, kelas)` |
| **Verifikasi RPS & Portofolio** | Butuh akun Kaprodi/Dekan terpisah | Mode `personal_mode`: tombol **Finalisasi / Verifikasi Mandiri** langsung aktif untuk akun Mas Agung |
| **Impor Spreadsheet** | `NilaiImport.php` masih pakai `Maatwebsite\Excel` (paket tidak terpasang) | Ganti penuh ke `App\Services\ExcelNilaiImportService` berbasis `openspout/openspout` + preset header SIAKAD/Edlink |
| **Label Analisis CPL** | Diasumsikan mencakup seluruh MK prodi | Tambah badge & catatan kaki PDF: *"Capaian CPL Parsial — Berbasis MK Ampu Dosen"* |
| **Identitas & Kop Dokumen** | Data contoh S1 Informatika | Seeder khusus Prodi S1 Sistem Informasi FIKOM UNDA + NUPTK `1146760661130213` + Logo UNDA |

### C. Yang Disembunyikan dari Navigasi (*Hide via Config*)
Alih-alih menghapus file controller/model upstream (agar mudah *cherry-pick* perbaikan di masa depan), menu berikut disembunyikan saat `SIMPOBE_PERSONAL_MODE=true`:
- Manajemen Fakultas & Manajemen Prodi (cukup di-seed sekali: FIKOM / S1 Sistem Informasi)
- Manajemen Multi-Dosen & Role Assignment
- Visitor Log (`/lihat/pengunjung`) & Session Manager multi-user

---

## 2. Strategi Integrasi dengan Aset Lokal Mas Agung

### 2.1 Impor Kurikulum SI UNDA (`Kurikulum-OBE-SI-Step1-6_v3.html`)
- Lokasi sumber: `02_Academic_Dosen/Paket_RPS_OBE_Dosen/Kurikulum-OBE-SI-Step1-6_v3.html`
- Command Artisan baru `php artisan obe:import-si-unda`:
  1. Mem-parsing tabel Step 1–6 (PL, CPL verbatim, BK, MK, CPMK, Sub-CPMK).
  2. Mendukung flag `--mk=SIPT2G14,SIPT4G16,SIPT4G17,SIPT1J02,SIPT5J14,SIM36G01,SIM36G02,SIM36G03,SIM36G04` agar hanya MK ampu Mas Agung yang ditandai aktif, sementara fondasi PL & CPL tetap lengkap verbatim.
  3. Idempoten (`updateOrCreate`) sehingga aman dijalankan ulang jika kurikulum prodi diperbarui.

### 2.2 Jembatan Data Mahasiswa & Nilai (SIAKAD + Edlink)
- **Dari SIAKAD** (keluaran `siakad-mahasiswa-exporter`): impor file Excel/CSV berisi `NIM`, `Nama`, `Angkatan`, `Kelas` → otomatis mengisi `mahasiswas` dan mendaftarkan ke `krs` pada `tahun_akademik`, `semester`, `kode_mk`, dan `kelas` terpilih.
- **Dari Edlink** (keluaran `edlink-asesmen-extractor`): impor skor per komponen asesmen (`Tugas`, `Kuis`, `Praktikum`, `UTS`, `UAS`, atau per Sub-CPMK) → langsung memetakan ke `penilaian_komponens` dan menghitung nilai akhir + capaian CPMK.

### 2.3 Integrasi Moodle UNDA (`.mbz`)
- Ambil 1 file backup course kosong/template standar dari Moodle UNDA (`Course_Moodle_UNDA.mbz`) lalu simpan di `storage/app/templates/`.
- Fitur `generateMbz()` di SimpOBE akan membangkitkan paket `.mbz` siap *restore* per MK/semester berisi struktur 16 minggu pertemuan & Sub-CPMK dari RPS.

---

## 3. Rencana Lingkungan Lokal Podman (Hemat Disk)

Karena laptop `ika` sudah memiliki base image `docker.io/library/php:8.2-apache` (509 MB) dan `docker.io/library/mariadb:10.11` (333 MB) dari proyek `skripsi-fikom-hosting`, container SimpOBE Personal **tidak perlu menarik base image besar baru**:
- **Container Web:** `simpobe-personal-web` (PHP 8.2-Apache + ekstensi `pdo_mysql`, `zip`, `gd`, `intl`, `xml` untuk DomPDF/DOCX/OpenSpout/MBZ) → bind `127.0.0.1:8086:80`.
- **Container DB:** `simpobe-personal-db` (`mariadb:10.11`, DB `simpobe_personal`) → bind `127.0.0.1:3309:3306`, volume `simpobe_personal_db_data`.
- **Skrip Backup Otomatis:** `scripts/backup-db.sh` → menyimpan dump `.sql.gz` ke `/run/media/reseprawonenak/Data/Backups/SimpOBE_Personal/`.

---

## 4. Peta Jalan Implementasi Bertahap

| Fase | Fokus Pekerjaan | Deliverable & Verifikasi |
| :---: | :--- | :--- |
| **Fase 0** | Clone `Poekes/simpobe` ke `~/workspace/simpobe-personal`, setup Podman (`8086`/`3309`), perbaiki bug upstream (`routes/web.php`, refactor `NilaiImport` ke OpenSpout) | Aplikasi berjalan di `http://127.0.0.1:8086`, seluruh test dasar lulus |
| **Fase 1** | Aktifkan `SIMPOBE_PERSONAL_MODE=true` (kunci rute publik, matikan registrasi, rapikan sidebar, self-verification), buat `SiUndaPersonalSeeder` & parser `obe:import-si-unda` | Akun tunggal Mas Agung aktif; PL, CPL verbatim SI UNDA, dan daftar MK ampu terisi rapi |
| **Fase 2** | Migrasi dimensi `kelas` + `tahun_akademik`/`semester` pada `krs`, `penilaian_komponens`, `portofolios`; buat fitur duplikasi RPS antar semester & adapter impor Excel SIAKAD/Edlink | PHPUnit `MultiClassKrsAndPortofolioTest` & `OpenSpoutNilaiImportTest` lulus 100% |
| **Fase 3** | Kustomisasi kop/logo UNDA pada PDF/DOCX RPS & Portofolio, tambah label *"CPL Parsial (MK Ampu)"*, uji export `.mbz` dengan template Moodle UNDA | PDF RPS, DOCX RPS, Excel Nilai, Portofolio PDF, dan `.mbz` terverifikasi visual |
| **Fase 4** | UAT end-to-end dengan 1–2 MK nyata Mas Agung (`SIPT2G14` TKTI & `SIPT4G16` Audit SI kelas `5A` + `5C`) + setup skrip backup DB ke partisi `Data` | Siklus lengkap MK → RPS → Nilai → Evaluasi CPMK → Portofolio PDF siap dipakai tiap semester |

---

## 5. Keputusan Final yang Disetujui (2026-12-11)

1. **Lingkup Deployment:** Fokus **lokal di laptop `ika` (`127.0.0.1:8086`)** dengan konfigurasi Laravel standar (`.env`) agar tetap *portable* ke VPS/hosting privat bila dibutuhkan kelak.
2. **Daftar MK Pilot Pertama:** Mulai dengan **`SIPT4G16` (Audit SI — kelas paralel `5A` & `5C`)** dan **`SIPT2G14` (Tata Kelola TI)**, lalu ekspansi ke MK ampu lainnya.
3. **Export Moodle `.mbz`:** Ditunda ke fase opsional setelah inti OBE (Kurikulum → RPS → Impor Nilai → Evaluasi CPMK → Portofolio MK) stabil.
4. **Upgrade Path ke Skala Prodi (Non-Destructive):** Seluruh fitur multi-dosen, verifikasi berjenjang, dan katalog publik tetap dipertahankan di balik flag `SIMPOBE_PERSONAL_MODE=true`. Identitas dosen/NUPTK dibaca dinamis dari `dosen_profils` (tidak di-*hardcode*), sehingga siap naik ke skala Prodi SI UNDA kapan saja dengan mengubah flag + konfirmasi lisensi ke pembuat upstream.

---

## Tautan Terkait
- Hub Proyek: [[README|SimpOBE Personal SI UNDA — Hub Proyek]]
- PRD: [[00a_PRD_SimpOBE_Personal|PRD SimpOBE Personal]]
- SRS: [[00b_SRS_SimpOBE_Personal|SRS SimpOBE Personal]]
