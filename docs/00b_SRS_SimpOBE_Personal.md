---
title: SRS — SimpOBE Personal (Adaptasi Khusus Dosen Pengampu SI UNDA)
category: active-project
author: Agung Purwanto & K.I.N.A.N.T.I
updated: 2026-12-11
status: Approved
standard: IEEE 830 / ISO/IEC/IEEE 29148
tags: [srs, obe, simpobe, laravel, livewire, mariadb, podman, si-unda]
---

# Software Requirements Specification (SRS)
## SimpOBE Personal — Manajemen OBE, RPS & Portofolio MK Ampu Dosen (SI UNDA)

> **Kode Dokumen:** SRS-OBE-SIMPOBE-001  
> **Versi:** 1.0  
> **Standar Acuan:** IEEE 830-1998 / ISO/IEC/IEEE 29148:2018  
> **Basis Upstream:** [`Poekes/simpobe`](https://github.com/Poekes/simpobe) (Laravel 12, Livewire 3, PHP 8.2+, MariaDB 10.11)  
> **PRD Terkait:** [[00a_PRD_SimpOBE_Personal|PRD SimpOBE Personal]]

---

## 1. Pendahuluan & Arsitektur Sistem

### 1.1 Lingkup Teknis
Sistem merupakan adaptasi privat *single-tenant / single-lecturer* dari repositori `Poekes/simpobe` yang dijalankan secara lokal melalui **Podman rootless** (atau opsional VPS privat dengan autentikasi penuh) di laptop kerja `ika` (Fedora 44 KDE Plasma).

### 1.2 Arsitektur Sistem Lokal
```
┌──────────────────────────────────────────────────────────────────────┐
│  Browser Lokal (http://127.0.0.1:8086 — Khusus Pemilik, Wajib Login) │
└──────────────────────────────────┬───────────────────────────────────┘
                                   │ HTTP (localhost bind only)
                                   ▼
┌──────────────────────────────────────────────────────────────────────┐
│  Podman Container: simpobe-personal-web (php:8.2-apache, shared)     │
│  ├── Laravel 12 + Jetstream 5 (Registrasi Publik NONAKTIF)           │
│  ├── Livewire 3 Managers (Kurikulum, RPS, Penilaian, Portofolio)     │
│  ├── Deep Modules / Services:                                        │
│  │   ├── CplAnalysisService (Evaluasi CPMK & CPL Parsial)            │
│  │   ├── KurikulumHtmlImporter (Parser Kurikulum-OBE-SI-Step1-6_v3)  │
│  │   ├── EdlinkSiakadImportAdapter (OpenSpout Excel/CSV Bridge)      │
│  │   └── RpsExportService (PDF, DOCX, Excel Nilai, Moodle .mbz)      │
│  └── Assets: Tailwind CSS 3 + Vite 6                                 │
└──────────────────────────────────┬───────────────────────────────────┘
                                   │ PDO MySQL (bridge internal)
                                   ▼
┌──────────────────────────────────────────────────────────────────────┐
│  Podman Container: simpobe-personal-db (mariadb:10.11, shared)       │
│  └── Port host: 127.0.0.1:3309 -> 3306 | Volume: simpobe_db_data     │
└──────────────────────────────────────────────────────────────────────┘
```

### 1.3 Alokasi Port Aman (Bebas Bentrok di Laptop `ika`)
| Layanan | Port Host | Status di Laptop `ika` |
| :--- | :---: | :--- |
| `simpobe-personal-web` (Baru) | `127.0.0.1:8086` | Aman (tidak bentrok `3000`, `3003`, `3005`, `8080`, `8085`, `20128`) |
| `simpobe-personal-db` (Baru) | `127.0.0.1:3309` | Aman (tidak bentrok `3307`, `3308`, `5435`) |

---

## 2. Kebutuhan Fungsional (*Functional Requirements*)

### 2.1 Autentikasi & Mode Privat (`FR-AUTH`)
- **FR-AUTH-01 (Akun Tunggal):** Sistem dijalankan dalam mode pengguna tunggal (`Agung Purwanto, M.Kom.`, `level = 1`, `role = 'kaprodi'`). Fitur pendaftaran mandiri Jetstream (`Features::registration()`) wajib dinonaktifkan di `config/fortify.php`.
- **FR-AUTH-02 (Penguncian Rute Publik):** Seluruh rute publik bawaan SimpOBE (`/informasi-kurikulum`, `/panduan`, `/rps/{id}/pdf`, `/rps/{id}/manual`, `/lihat/pengunjung`) wajib dipindahkan ke dalam middleware `auth:sanctum` atau dinonaktifkan agar tidak ada data mahasiswa/nilai/RPS yang terekspos tanpa login.
- **FR-AUTH-03 (Self-Verification):** Akun pemilik dapat langsung menyetujui (`konfirmasi_kaprodi = true`) RPS dan memverifikasi Portofolio MK (`status_kaprodi = 'Disetujui'`) tanpa memerlukan akun verifikator kedua.

### 2.2 Manajemen Kurikulum & MK Ampu (`FR-KUR`)
- **FR-KUR-01 (Identitas SI UNDA):** `SiteSetting`, `Fakultas` (FIKOM), `Prodi` (S1 Sistem Informasi — Kode Unit `57201`), dan `VisiMisi` diisi identitas resmi Universitas Darwan Ali (UNDA) melalui Seeder khusus (`SiUndaPersonalSeeder`).
- **FR-KUR-02 (Impor Kurikulum SI UNDA Verbatim):** Menyediakan perintah Artisan `php artisan obe:import-si-unda <path-html>` untuk mem-parsing `Kurikulum-OBE-SI-Step1-6_v3.html` sehingga PL, CPL (verbatim 100%), BK, MK ampu terpilih, CPMK, dan Sub-CPMK masuk otomatis ke database tanpa salin-tempel manual.
- **FR-KUR-03 (Filter MK Ampu & Semester Aktif):** Dashboard dan menu utama menampilkan filter global **Tahun Akademik & Semester** (mis. `2026/2027 Ganjil`) serta **Daftar MK Ampu** (dengan penanda kategori `Reguler` vs `MBKM Magang`).

### 2.3 Manajemen RPS & Export (`FR-RPS`)
- **FR-RPS-01 (Duplikasi RPS Antar Semester):** Menyediakan aksi "Salin RPS ke Tahun Ajaran Baru" agar RPS semester sebelumnya dapat diduplikasi beserta `RpsDetail`, `RpsTugas`, dan `RpsUjian` untuk direvisi di semester berjalan.
- **FR-RPS-02 (Validasi Bobot 100%):** Total bobot asesmen pada `RpsDetail` / `MetodePenilaian` divalidasi tepat **100%** sebelum cetak final.
- **FR-RPS-03 (Multi-Format Export):** Mendukung ekspor **PDF RPS**, **PDF Kelengkapan RPS**, **Word (`.docx`)**, **Excel Penilaian Panjang**, dan **Moodle `.mbz`** (menggunakan template `storage/app/templates/Course_Moodle_UNDA.mbz`) dengan kop, logo, NUPTK (`1146760661130213`), dan titimangsa Sampit.

### 2.4 Manajemen Mahasiswa, KRS & Nilai per Kelas (`FR-NILAI`)
- **FR-NILAI-01 (Dimensi Kelas Paralel):** Tabel `krs` dan `penilaian_komponens` mendukung atribut `kelas` (mis. `5A`, `5C`, `1C`, `REG`) serta `tahun_akademik` dan `semester`, sehingga satu MK yang diampu di dua kelas paralel pada semester yang sama tercatat terpisah.
- **FR-NILAI-02 (Impor Excel/CSV OpenSpout):** Seluruh mekanisme impor mahasiswa, KRS, dan nilai menggunakan `openspout/openspout` (menghapus ketergantungan rusak pada `Maatwebsite\Excel` di `app/Imports/NilaiImport.php`).
- **FR-NILAI-03 (Adapter SIAKAD & Edlink):** Menyediakan pemetaan kolom fleksibel saat impor Excel/CSV agar file keluaran `siakad-mahasiswa-exporter` (NIM, Nama, Angkatan) dan `edlink-asesmen-extractor` (NIM, komponen nilai tugas/UTS/UAS) langsung diterima.

### 2.5 Evaluasi CPMK, CPL Parsial & Portofolio MK (`FR-PORTO`)
- **FR-PORTO-01 (Portofolio per MK + Tahun Akademik + Kelas):** Kunci unik `portofolios` diubah dari `(kode_mk, angkatan)` menjadi `(kode_mk, tahun_akademik, semester, kelas)` (dengan kolom `angkatan` tetap opsional sebagai metadata).
- **FR-PORTO-02 (Analisis CPL Parsial Transparan):** Halaman & PDF `Analisis CPL` dan `Ketercapaian CPL` wajib menampilkan banner/keterangan bahwa angka CPL dihitung secara **parsial berdasarkan MK yang diampu dosen** pada periode terpilih (bukan keseluruhan MK prodi).
- **FR-PORTO-03 (Ekspor Arsip Markdown ke Obsidian):** Opsional tombol/command `php artisan obe:export-obsidian-summary` untuk mengekspor ringkasan evaluasi CPMK & portofolio per semester dalam format Markdown siap simpan ke Obsidian Vault.

---

## 3. Spesifikasi Perubahan Skema Database (Delta Migrasi)

Semua perubahan terhadap skema upstream dilakukan melalui **migrasi tambahan baru** (tanpa merusak migrasi historis):

1. **`2026_12_11_000001_add_kelas_and_kategori_to_obe_personal_tables.php`**:
   - Tabel `mata_kuliah`: tambah kolom `kategori_pembelajaran` (`enum/string`: `reguler`, `mbkm_magang`, default `reguler`) dan `is_ampu_personal` (`boolean`, default `true`).
   - Tabel `krs`: tambah kolom `kelas` (`string(20)`, default `'REG'`), tambah composite index `(kode_mk, tahun_akademik, semester, kelas)`.
   - Tabel `penilaian_komponens`: tambah kolom `tahun_akademik` (`string(15)`, nullable), `semester` (`string(20)`, nullable), dan `kelas` (`string(20)`, default `'REG'`).
2. **`2026_12_11_000002_update_portofolios_unique_scope_for_classes.php`**:
   - Tabel `portofolios`: tambah kolom `tahun_akademik` (`string(15)`, default `'2026/2027'`), `semester` (`string(20)`, default `'Ganjil'`), dan `kelas` (`string(20)`, default `'REG'`).
   - Ganti indeks unik `portofolios_kode_mk_angkatan_unique` menjadi `portofolios_scope_unique (kode_mk, tahun_akademik, semester, kelas)`.

---

## 4. Perbaikan Bug Upstream yang Wajib Diselesaikan (Fase 0)

Berdasarkan audit kode `Poekes/simpobe`:
1. **`routes/web.php`:**
   - Tambahkan import `use` atau bersihkan rute yang tidak memiliki controller/import (`CplSndiktiController`, `OrganisasiMkController`) serta hapus duplikasi route `/penilaian-obe/portofolio` dan blok middleware kosong.
2. **`app/Imports/NilaiImport.php`:**
   - Refactor/hapus ketergantungan `Maatwebsite\Excel\Concerns\*` (tidak ada di `composer.json`) dan seragamkan seluruh pembacaan spreadsheet menggunakan `openspout/openspout` dalam service khusus `App\Services\ExcelNilaiImportService`.
3. **Navigasi & UI Pruning:**
   - Sembunyikan menu yang tidak relevan untuk pemakaian pribadi (*Manajemen Fakultas*, *Manajemen Prodi*, *Manajemen Multi-Dosen*, *Visitor Log*, *Session Manager publik*) melalui flag konfigurasi `config('simpobe.personal_mode') = true`.

---

## 5. Kebutuhan Non-Fungsional (*Non-Functional Requirements*)

| Kategori | Kode | Spesifikasi |
| :--- | :--- | :--- |
| **Keamanan & Privasi** | `NFR-SEC-01` | Port Podman wajib di-bind ke `127.0.0.1` (bukan `0.0.0.0`) agar tidak terekspos ke jaringan lokal kampus/publik; CSRF aktif di seluruh mutasi; `.env` tidak pernah di-commit. |
| **Kualitas Kode** | `NFR-MNT-01` | Seluruh fitur adaptasi baru ditulis sebagai *Deep Modules* di `app/Services/` dengan pendekatan **TDD (PHPUnit)** dan diformat via `vendor/bin/pint`. |
| **Efisiensi Storage** | `NFR-RES-01` | Memakai ulang base image Podman yang sudah terpasang (`php:8.2-apache` & `mariadb:10.11`), sehingga overhead disk tambahan minimal (< 150 MB di luar kode/vendor). |
| **Backup & Portabilitas** | `NFR-REL-01` | Menyediakan skrip `scripts/backup-db.sh` untuk dump SQL harian/akhir semester ke partisi `/run/media/reseprawonenak/Data/` agar data nilai aman dari kerusakan OS. |

---

## 6. Rencana Verifikasi & Pengujian (PHPUnit)

Minimal 6 suite Feature/Unit Test baru wajib lulus (`php artisan test --compact`):
1. `PersonalPrivacyAccessTest`: Memastikan guest selalu diredirect ke `/login` pada semua rute (termasuk `/rps/{id}/pdf` dan `/informasi-kurikulum`), serta `/register` mengembalikan `404`.
2. `SiUndaKurikulumImportTest`: Memastikan parser HTML membaca CPL verbatim, MK, CPMK, dan Sub-CPMK dari `Kurikulum-OBE-SI-Step1-6_v3.html` secara idempoten.
3. `MultiClassKrsAndPortofolioTest`: Memastikan MK yang sama (`SIPT4G16`) di kelas `5A` dan `5C` pada `2026/2027 Ganjil` memiliki KRS, nilai, evaluasi CPMK, dan record `portofolios` yang terisolasi penuh.
4. `OpenSpoutNilaiImportTest`: Memastikan impor file Excel/CSV format SIAKAD/Edlink berhasil memetakan NIM (termasuk leading zero) dan skor desimal koma/titik tanpa error `Maatwebsite\Excel`.
5. `RpsCloneAndExportTest`: Memastikan duplikasi RPS antar tahun ajaran dan render PDF/DOCX/Excel berjalan tanpa exception.
6. `PartialCplAnalysisTest`: Memastikan `CplAnalysisService` menghitung rata-rata CPMK/CPL parsial dengan benar tanpa membagi dengan MK yang belum memiliki nilai.

---

## Tautan Terkait
- Hub Proyek: [[README|SimpOBE Personal SI UNDA — Hub Proyek]]
- PRD: [[00a_PRD_SimpOBE_Personal|PRD SimpOBE Personal]]
- Rancangan Adaptasi & Roadmap: [[01_Rancangan_Adaptasi_SimpOBE|Rancangan Adaptasi Teknis]]
