# SimpOBE Personal — Prodi S1 Sistem Informasi FIKOM UNDA

Ruang kerja pribadi (*single-lecturer workspace*) berbasis web untuk pengelolaan kurikulum **Outcome-Based Education (OBE)**, Rencana Pembelajaran Semester (RPS), impor nilai mahasiswa, evaluasi ketercapaian CPMK/Sub-CPMK, analisis CPL parsial, dan penyusunan Portofolio Mata Kuliah pada **Program Studi S1 Sistem Informasi, Fakultas Ilmu Komputer, Universitas Darwan Ali (UNDA) Sampit**.

Aplikasi ini diadaptasi dari basis kode open-source [`Poekes/simpobe`](https://github.com/Poekes/simpobe) (Laravel 12 + Livewire 3).

## Fitur Utama Adaptasi

- **Mode Privat Pengguna Tunggal (`SIMPOBE_PERSONAL_MODE=true`):** Seluruh rute dikunci di balik autentikasi, registrasi publik dan halaman pengunjung dinonaktifkan, login mendukung username tanpa domain, serta mendukung *self-verification* RPS & Portofolio.
- **Identitas & Kurikulum OBE SI UNDA:** Seeder khusus (`SiUndaPersonalSeeder`) untuk Fakultas Ilmu Komputer, Prodi S1 Sistem Informasi (`57201`), logo UNDA & Prodi SI, kop ekspor PDF/DOCX Universitas Darwan Ali (Sampit), serta impor kurikulum OBE dari berkas HTML (`obe:import-si-unda`) termasuk kategori mata kuliah `reguler` dan `mbkm_magang`.
- **Manajemen & Unggah RPS `.docx`:** Editor RPS Livewire, impor RPS Word `.docx` otomatis (16 pertemuan mingguan + arsip file asli) lewat UI maupun Artisan (`obe:import-rps-docx`), serta ekspor PDF RPS, PDF Kelengkapan, Excel Form Penilaian, dan paket Moodle `.mbz`.
- **Impor Nilai Multi-Format & Kelas Paralel:** Mendukung pemisahan per tahun akademik, semester, dan kelas paralel (`5A`, `5C`, dst.) menggunakan `openspout/openspout` — kompatibel dengan file rekap Excel 3-baris multi-sheet (perhitungan presensi poin `0/1/2` otomatis), CSV/XLSX SIAKAD/Edlink, maupun template bawaan.
- **Evaluasi CPMK, Portofolio MK & Analisis CPL Parsial:** Perhitungan otomatis nilai Sub-CPMK & CPMK berdasarkan bobot `metode_penilaian` (total 100%), tautan dokumen pendukung portofolio opsional, ekspor PDF Portofolio MK lengkap, dan penanda **Capaian CPL Parsial** untuk mata kuliah ampu dosen.

## Prasyarat

- **Podman** (atau Docker dengan penyesuaian skrip container) untuk runtime lokal PHP 8.2-Apache (`127.0.0.1:8086`) dan MariaDB 10.11 (`127.0.0.1:3309`).
- Atau lingkungan lokal **PHP 8.2+**, **Composer**, **Node.js**, dan **MariaDB/MySQL**.

## Instalasi & Menjalankan Lokal (Podman)

1. Salin berkas environment dan sesuaikan kredensial serta identitas pemilik:
   ```bash
   cp .env.example .env
   ```
2. Bangun dan jalankan container database serta web:
   ```bash
   ./scripts/podman-up.sh
   ```
3. Pasang dependensi, generate `APP_KEY`, jalankan migrasi, dan isi data awal SI UNDA:
   ```bash
   podman exec simpobe-personal-web composer install
   podman exec simpobe-personal-web php artisan key:generate
   podman exec simpobe-personal-web php artisan migrate
   podman exec simpobe-personal-web php artisan db:seed --class=SiUndaPersonalSeeder
   ```
4. Akses aplikasi melalui browser di **`http://127.0.0.1:8086`**.

Untuk menghentikan atau menyalakan kembali container harian:

```bash
# Menyalakan container yang sudah ada
podman start simpobe-personal-db simpobe-personal-web

# Menghentikan container
./scripts/podman-down.sh
```

## Perintah Artisan & Pemeliharaan

```bash
# Impor kurikulum OBE dari berkas HTML
podman exec simpobe-personal-web php artisan obe:import-si-unda /tmp/kurikulum.html --mk=KODE_MK

# Impor RPS dari berkas Word (.docx)
podman exec simpobe-personal-web php artisan obe:import-rps-docx /tmp/rps.docx --ta=2026/2027

# Impor nilai mahasiswa dari Excel/CSV (AUTO membaca nama kelas dari nama sheet)
podman exec simpobe-personal-web php artisan obe:import-nilai /tmp/nilai.xlsx --mk=SIPT4G17 --ta=2026/2027 --smt=Ganjil --kelas=AUTO

# Backup database terkompresi (.sql.gz)
./scripts/backup-db.sh
```

## Pengujian

```bash
podman exec simpobe-personal-web php artisan test --compact
```

> Catatan: 1 test bawaan upstream (`RpsPdfTest::test_generate_mbz_supports_17_meetings_and_assessment_labels`) membutuhkan berkas template `Course Moodle.mbz` yang tidak disertakan di repositori (tercantum di `.gitignore`).

## Dokumentasi Proyek

- [Product Requirements Document (PRD)](docs/00a_PRD_SimpOBE_Personal.md)
- [Software Requirements Specification (SRS)](docs/00b_SRS_SimpOBE_Personal.md)
- [Rancangan Adaptasi SimpOBE](docs/01_Rancangan_Adaptasi_SimpOBE.md)
- [Panduan Penggunaan SimpOBE Personal](docs/manual/Panduan_Penggunaan_SimpOBE_Personal.md)

## Atribusi Upstream

Basis aplikasi dikembangkan dari repositori open-source [**Poekes/simpobe**](https://github.com/Poekes/simpobe) oleh Dr. Imam Ahmad Ashari, S.Kom., M.Kom. Seluruh kustomisasi pada repositori ini ditujukan untuk penggunaan ruang kerja pribadi dosen pengampu Program Studi S1 Sistem Informasi FIKOM Universitas Darwan Ali.
