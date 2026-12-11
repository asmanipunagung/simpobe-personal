---
title: PRD — SimpOBE Personal (Adaptasi Khusus Dosen Pengampu SI UNDA)
category: active-project
author: Agung Purwanto & K.I.N.A.N.T.I
updated: 2026-12-11
status: Approved
tags: [prd, obe, simpobe, rps, portofolio-mk, si-unda, laravel]
---

# Product Requirements Document (PRD)
## SimpOBE Personal — Manajemen OBE, RPS & Portofolio MK Ampu Dosen (SI UNDA)

> **Kode Dokumen:** PRD-OBE-SIMPOBE-001  
> **Versi:** 1.0  
> **Pemilik & Pengguna Tunggal:** Agung Purwanto, M.Kom. (NUPTK: `1146760661130213`, Prodi Sistem Informasi, FIKOM UNDA)  
> **Basis Upstream:** [`Poekes/simpobe`](https://github.com/Poekes/simpobe) (Laravel 12 + Livewire 3, versi gratis 1 Prodi)  
> **Status:** Approved (2026-12-11) — Siap Implementasi Fase 0

---

## 1. Latar Belakang & Visi Produk

### 1.1 Masalah yang Diselesaikan
Sebagai dosen pengampu beberapa mata kuliah reguler maupun MBKM Magang tiap semester (antara lain `SIPT2G14` Tata Kelola TI, `SIPT4G16` Audit SI, `SIPT4G17` PSRS, `SIPT1J02` Etika Profesi, `SIPT5J14` Pengenalan Dasar IoT, serta 4 MK MBKM Magang `SIM36G01`–`SIM36G04`), pengelolaan administrasi OBE selama ini tersebar di berbagai berkas terpisah:
1. Basis data kurikulum OBE di HTML (`Kurikulum-OBE-SI-Step1-6_v3.html`),
2. Pembuatan RPS di skrip Python/Word (`Paket_RPS_OBE_Dosen/`),
3. Daftar mahasiswa di SIAKAD dan nilai asesmen di Edlink/Moodle,
4. Perhitungan ketercapaian CPMK/CPL dan penyusunan **Portofolio Mata Kuliah** per kelas/semester yang masih manual.

### 1.2 Visi Produk
Mengadaptasi **SimpOBE** (`Poekes/simpobe`) menjadi **ruang kerja OBE pribadi (*personal single-lecturer workspace*)** yang ringan, berjalan lokal (atau privat), fokus mengelola **hanya mata kuliah yang diampu oleh Agung Purwanto, M.Kom. pada tiap semester**, mulai dari pemetaan kurikulum OBE SI UNDA, pengelolaan RPS, impor nilai mahasiswa (SIAKAD/Edlink), evaluasi CPMK/CPL parsial, hingga cetak **Portofolio Mata Kuliah** per kelas (mis. 5A, 5C) dan export **Moodle `.mbz`**.

---

## 2. Lingkup Produk (*Scope & Non-Goals*)

### 2.1 Dalam Lingkup (*In-Scope*)
- **Mode Pengguna Tunggal & Privat:** Hanya 1 akun pemilik (`Agung Purwanto, M.Kom.`, role Admin Level 1 + Dosen/Koordinator/Self-Verifier). Tidak ada pendaftaran akun publik.
- **Fondasi Kurikulum SI UNDA (1 Prodi):** Menyimpan Profil Lulusan (PL), CPL Prodi SI UNDA (verbatim dari kurikulum resmi), Bahan Kajian (BK), serta **hanya MK yang diampu** beserta CPMK, Sub-CPMK ($\ge$ C4), dan Metode Penilaiannya.
- **Siklus Tiap Semester & Kelas Paralel:** Mendukung arsip RPS, KRS/daftar mahasiswa, nilai asesmen, evaluasi CPMK, dan Portofolio MK yang terpisah rapi per **Tahun Akademik/Semester** (mis. `2026/2027 Ganjil`) dan **Kelas Paralel** (mis. `5A`, `5C`, `1C`, `REG`).
- **Dukungan MK Reguler & MBKM Magang:** Menangani baik kelas tatap muka reguler (PB/PT/KM, UTS/UAS) maupun MK MBKM Magang 4 SKS (praktik lapangan/mentoring, evaluasi tengah & akhir magang).
- **Impor Data dari Ekosistem UNDA:** Impor daftar mahasiswa & nilai melalui Excel/CSV yang kompatibel dengan hasil ekstraksi SIAKAD dan Edlink.
- **Multi-Export Siap Pakai:** Cetak/unduh **RPS (PDF & DOCX)**, **Excel Form Penilaian**, **Laporan Evaluasi CPMK & CPL Parsial (PDF)**, **Portofolio MK (PDF)**, dan **Paket Course Moodle (`.mbz`)** beridentitas UNDA.

### 2.2 Di Luar Lingkup (*Non-Goals*)
- **Bukan portal multi-prodi atau SIAKAD institusi:** Tidak mengelola prodi lain, dosen lain, atau seluruh 40+ MK prodi yang tidak diampu.
- **Tidak terbuka untuk publik:** Halaman publik bawaan SimpOBE (`/informasi-kurikulum`, `/rps/{id}/pdf`, `/lihat/pengunjung`) dinonaktifkan atau dikunci di balik login.
- **Tidak terhubung langsung (live write) ke database SIAKAD/Edlink:** Pertukaran data dilakukan secara aman melalui file ekspor/impor Excel/CSV.
- **Bukan pengganti audit rigor Python:** Validasi audit rigor RPS existing (`audit_extract.py`) tetap bisa dipakai berdampingan sebagai gerbang mutu tambahan.

---

## 3. Alur Kerja Pengguna per Semester (*User Journey*)

```
[1. Setup Sekali di Awal]
  Identitas UNDA & Logo (SiteSetting) + Visi Misi + PL & CPL Verbatim SI UNDA
                                  │
                                  ▼
[2. Awal Semester (mis. 2026/2027 Ganjil)]
  Aktifkan / Tambah MK Ampu Semester Ini ──► Susun / Duplikasi RPS dari Semester Lalu
                                                     │
                                                     ├─► Export PDF / DOCX RPS
                                                     └─► Export Moodle .mbz (opsional)
                                  │
                                  ▼
[3. Selama & Akhir Semester]
  Impor Daftar Mahasiswa (SIAKAD) & Nilai Asesmen (Edlink/Excel) per MK + Kelas (5A/5C)
                                  │
                                  ▼
[4. Evaluasi & Pelaporan Akhir Semester]
  Hitung Otomatis Ketercapaian CPMK & CPL Parsial ──► Isi Refleksi Portofolio MK
                                                     │
                                                     ├─► Self-Verify & Cetak Portofolio PDF
                                                     └─► Arsipkan Laporan ke Obsidian Vault
```

---

## 4. Ringkasan Adaptasi Terhadap Upstream (`Poekes/simpobe`)

| Kategori | Fitur / Modul | Keputusan Adaptasi |
| :--- | :--- | :--- |
| **Dipertahankan** | Kurikulum 16 Tabel (PL, CPL, BK, MK, CPMK, Sub-CPMK, Relasi, Metode Penilaian) | Dipakai untuk fondasi Prodi SI UNDA & MK ampu saja |
| **Dipertahankan** | Editor RPS Livewire (`RpsManager`) + Export PDF, DOCX, Excel, Moodle `.mbz` | Dipakai + disesuaikan kop/identitas UNDA & dukung kategori Reguler/MBKM |
| **Dipertahankan** | Evaluasi CPMK, Analisis CPL (`CplAnalysisService`), Portofolio MK | Dipakai; Analisis CPL diberi label jelas **"Capaian CPL Parsial (MK Ampu)"** |
| **Dimodifikasi** | Model `Portofolio` & `Krs` | Tambah dimensi **`kelas`** (mis. `5A`/`5C`) & **`tahun_akademik`** agar kelas paralel tiap semester tidak tercampur |
| **Dimodifikasi** | Alur Verifikasi RPS & Portofolio | Tambah mode **Self-Verification** (1 akun pemilik dapat langsung memfinalisasi tanpa harus login akun terpisah) |
| **Dimodifikasi** | Impor Nilai (`NilaiImport` / `PenilaianManager`) | Pastikan seluruh impor menggunakan `openspout/openspout` + tambah template kompatibel ekspor SIAKAD/Edlink |
| **Disembunyikan / Dikunci** | Registrasi publik, Manajemen multi-dosen, Manajemen Fakultas/Prodi, Visitor Log, Halaman Publik | Disembunyikan dari navigasi & dikunci di balik autentikasi agar antarmuka ringkas dan privat |
| **Diperbaiki** | Bug minor upstream (`routes/web.php`, sisa `Maatwebsite\Excel`) | Diperbaiki pada Fase 0 sebelum kustomisasi |

---

## 5. Indikator Keberhasilan (*Acceptance Criteria & KPI*)

| Metrik | Target | Cara Verifikasi |
| :--- | :--- | :--- |
| **Privasi & Akses Tunggal** | 100% rute aplikasi (termasuk RPS PDF) hanya bisa diakses setelah login; registrasi publik mati | Feature test PHPUnit (redirect 302 ke `/login` untuk guest) |
| **Isolasi Data per Semester & Kelas** | MK yang sama di 2 kelas paralel (`5A`, `5C`) & 2 semester berbeda memiliki KRS, nilai, evaluasi CPMK, dan portofolio terpisah tanpa tabrakan | Feature test + uji nyata pada `SIPT4G16` (5A & 5C) |
| **Integritas CPL Verbatim** | Seluruh CPL SI UNDA terimpor verbatim dari `Kurikulum-OBE-SI-Step1-6_v3.html` tanpa potongan | Komparasi otomatis terhadap sumber HTML |
| **Siklus End-to-End 1 MK** | Dari MK → RPS → Impor Nilai Excel → Evaluasi CPMK → Cetak Portofolio PDF selesai < 15 menit tanpa error | Uji UAT 1 MK nyata (`SIPT2G14` / `SIPT4G16`) |
| **Efisiensi Resource Lokal** | Berjalan di Podman lokal memakai base image `php:8.2-apache` & `mariadb:10.11` yang sudah ada (tambahan disk minimal) | Cek `podman system df` & `df -h /` |

---

## 6. Kebijakan Atribusi & Lisensi
- Aplikasi diadaptasi **khusus untuk penggunaan pribadi/internal dosen** (tidak dikomersialkan atau didistribusikan ulang sebagai produk publik).
- Tetap mencantumkan atribusi ke pembuat basis kode upstream (**Dr. Imam Ahmad Ashari, S.Kom., M.Kom. — `Poekes/simpobe`**) pada footer/halaman tentang aplikasi dan `README.md` repositori lokal.

---

## Tautan Terkait
- Hub Proyek: [[README|SimpOBE Personal SI UNDA — Hub Proyek]]
- Spesifikasi Teknis: [[00b_SRS_SimpOBE_Personal|SRS SimpOBE Personal]]
- Rancangan Adaptasi & Roadmap: [[01_Rancangan_Adaptasi_SimpOBE|Rancangan Adaptasi Teknis]]
- Sumber Kurikulum Resmi: `02_Academic_Dosen/Paket_RPS_OBE_Dosen/Kurikulum-OBE-SI-Step1-6_v3.html`
