# Panduan Penggunaan SimpOBE Personal
## Manajemen Kurikulum OBE, RPS, Penilaian, Evaluasi CPMK, dan Portofolio Mata Kuliah

**Pemilik & Pengguna:** Agung Purwanto, M.Kom. (NUPTK: `1146760661130213`)  
**Program Studi:** S1 Sistem Informasi, Fakultas Ilmu Komputer, Universitas Darwan Ali (Sampit)  
**Alamat Aplikasi Lokal:** `http://127.0.0.1:8086`  
**Tanggal Pembaruan:** 12 Desember 2026  

---

## 1. Menjalankan dan Mengakses Aplikasi

SimpOBE Personal berjalan secara lokal menggunakan dua container Podman: `simpobe-personal-web` (PHP 8.2-Apache pada port `8086`) dan `simpobe-personal-db` (MariaDB 10.11 pada port `3309`).

### Menyalakan dan Mematikan Server Lokal
Jika laptop baru dinyalakan ulang, jalankan perintah berikut di terminal:

```bash
# Menyalakan container web dan database
/home/reseprawonenak/workspace/simpobe-personal/scripts/podman-up.sh

# Atau langsung menghidupkan container yang sudah ada
podman start simpobe-personal-db simpobe-personal-web

# Mematikan container setelah selesai dipakai
/home/reseprawonenak/workspace/simpobe-personal/scripts/podman-down.sh
```

### Masuk ke Aplikasi (Login)
1. Buka browser dan akses **`http://127.0.0.1:8086`**.
2. Masukkan username **`agoeng`** (atau `agoeng@si-unda.local`) dan kata sandi akun pemilik.
3. Klik tombol **MASUK SEKARANG**.

![Halaman Login SimpOBE Personal](./screenshots/01_login.png)
*Gambar 1. Halaman masuk SimpOBE Personal Universitas Darwan Ali dalam mode akses privat.*

---

## 2. Mengenal Dashboard dan Navigasi Utama

Setelah masuk, halaman **Dashboard** menampilkan ringkasan kurikulum aktif, jumlah mata kuliah yang diampu, Profil Lulusan (PL), Capaian Pembelajaran Lulusan (CPL), serta pintasan cepat menuju **Bahan Kajian**, **Pemetaan CPL-MK**, **Import Nilai**, dan **Cetak Portofolio**.

![Dashboard Utama SimpOBE Personal](./screenshots/02_dashboard.png)
*Gambar 2. Dashboard utama yang menampilkan ringkasan 9 mata kuliah ampu, 3 Profil Lulusan, dan 10 CPL Prodi S1 Sistem Informasi.*

Struktur menu bagian atas:
- **Dashboard:** Ringkasan statistik kurikulum dan pintasan cepat.
- **Manajemen Data:** Identitas institusi, profil dosen, dan pengaturan kurikulum aktif.
- **Kurikulum OBE:** Pengelolaan PL, CPL, Bahan Kajian (BK), Mata Kuliah (MK), CPMK, Sub-CPMK, Relasi Capaian, dan **Metode Penilaian**.
- **RPS:** Daftar RPS, pembuatan/penyuntingan RPS, unggah berkas RPS `.docx`, serta cetak PDF/Excel.
- **Penilaian OBE:** Data Mahasiswa, **Import Nilai Excel**, **Portofolio**, **Ketercapaian CPL Mahasiswa**, dan **Analisis CPL**.

---

## 3. Alur Kerja Standar per Semester

Siklus kerja OBE untuk satu mata kuliah berjalan dalam lima tahap berurutan:

```text
1. Kurikulum & Mata Kuliah  ->  2. Metode Penilaian (Total 100%)
        ->  3. RPS (.docx / Editor)  ->  4. Import Nilai Mahasiswa per Kelas
        ->  5. Evaluasi CPMK, Portofolio PDF & Analisis CPL Parsial
```

---

## 4. Mengelola Mata Kuliah dan Bobot Metode Penilaian

### 4.1 Daftar Mata Kuliah Ampu
Buka **Kurikulum OBE → Mata Kuliah** (`http://127.0.0.1:8086/kurikulum-obe/mata-kuliah`) untuk melihat seluruh mata kuliah yang diampu (baik mata kuliah reguler maupun MBKM Magang) beserta SKS dan semesternya.

![Daftar Mata Kuliah Ampu](./screenshots/03_mata_kuliah.png)
*Gambar 3. Daftar mata kuliah yang dikelompokkan berdasarkan semester pada Kurikulum OBE S1 Sistem Informasi UNDA.*

Untuk menambahkan kurikulum mata kuliah baru dari file `Kurikulum-OBE-SI-Step1-6_v3.html`, jalankan perintah Artisan:

```bash
podman cp "/path/ke/Kurikulum-OBE-SI-Step1-6_v3.html" simpobe-personal-web:/tmp/kurikulum.html
podman exec simpobe-personal-web php artisan obe:import-si-unda /tmp/kurikulum.html --mk=KODE_MK
podman exec simpobe-personal-web rm -f /tmp/kurikulum.html
```

### 4.2 Mengatur Bobot Metode Penilaian *(Wajib Sebelum Evaluasi CPMK)*
Buka **Kurikulum OBE → Metode Penilaian** (`http://127.0.0.1:8086/kurikulum-obe/metodepenilaian`).

![Metode dan Bobot Penilaian SIPT4G17](./screenshots/04_metode_penilaian.png)
*Gambar 4. Distribusi bobot 11 Sub-CPMK pada mata kuliah `SIPT4G17` dengan total bobot 100%.*

Aturan penting pada halaman ini:
- Setiap baris mewakili satu **Sub-CPMK** beserta bobot pada enam komponen penilaian (`Keaktifan/Presensi`, `Tugas`, `Quiz`, `UTS`, `UAS`, `Praktik`).
- Kolom **TOTAL MK** wajib menunjukkan **`100%`** dan selaras dengan bobot pada RPS serta file Excel penilaian (*constructive alignment*).
- **Rumus perhitungan nilai CPMK/Sub-CPMK di SimpOBE:**
  $$\text{Nilai CPMK} = \frac{\sum (\text{Nilai Komponen Mahasiswa} \times \text{Bobot Komponen pada CPMK})}{\sum \text{Bobot Komponen pada CPMK}}$$
- **Standar distribusi bobot yang disarankan (OBE & IKU-7):**
  - *Sinkron Excel saat ini:* Keaktifan/Presensi `15%`, Tugas `10%`, Quiz `10%`, Project/Praktik `35%`, UTS `15%`, UAS `15%` (`100%`).
  - *Target IKU-7 lebih kuat:* Project/Praktik `40%`, Tugas/Studi Kasus `15%`, Quiz `10%`, Partisipasi `5%` (presensi minimal 75% sebagai syarat ujian), UTS `15%`, UAS `15%`.

---

## 5. Mengelola dan Mengunggah RPS (`.docx`)

Buka menu **RPS → Daftar RPS** (`http://127.0.0.1:8086/rps`).

![Daftar RPS dan Tombol Aksi](./screenshots/05_daftar_rps.png)
*Gambar 5. Daftar RPS aktif beserta tombol Upload RPS (.docx), cetak PDF, format nilai Excel, dan unduh DOCX asli.*

Fitur yang tersedia pada halaman Daftar RPS:
- **UPLOAD RPS (.DOCX):** Mengunggah file RPS Word standar SI UNDA (`.docx`). Sistem otomatis membaca Kode MK, deskripsi, bahan kajian, pustaka, seluruh **16 pertemuan mingguan** beserta bobotnya, sekaligus menyimpan file `.docx` asli sebagai lampiran.
- **PDF:** Mencetak RPS versi standar PDF ber-kop Universitas Darwan Ali (Sampit).
- **FORMAT NILAI (.XLSX):** Mengunduh lembar penilaian Excel panjang sesuai struktur RPS.
- **DOCX ASLI:** Mengunduh kembali file Word `.docx` asli yang pernah diunggah.
- **DETAIL / EDIT / SALIN:** Melihat rincian mingguan, mengubah isian langsung di editor web, atau menyalin RPS ke tahun ajaran berikutnya.

Jika ingin mengimpor RPS `.docx` secara massal melalui terminal:

```bash
podman cp "/path/ke/RPS_KODEMK.docx" simpobe-personal-web:/tmp/rps.docx
podman exec simpobe-personal-web php artisan obe:import-rps-docx /tmp/rps.docx --ta=2026/2027
podman exec simpobe-personal-web rm -f /tmp/rps.docx
```

---

## 6. Mengimpor Daftar Mahasiswa dan Nilai

Buka **Penilaian OBE → Import Nilai Excel** (`http://127.0.0.1:8086/penilaian-obe/import-nilai`).

![Halaman Import Nilai Excel dan Rekap Mahasiswa](./screenshots/06_import_nilai.png)
*Gambar 6. Formulir pengaturan impor nilai beserta daftar 23 mahasiswa `SIPT4G17` kelas `5A` yang telah terimpor.*

### 6.1 Format File yang Didukung
Halaman ini mendukung tiga format sekaligus secara otomatis:
1. **Excel Rekap Penilaian Pribadi Dosen (`Penilaian Mahasiswa(...).xlsx`):**
   - Header bertingkat 3 baris, boleh berisi **banyak sheet per kelas** (misalnya sheet `5A` dan `5C` dalam satu file).
   - **Presensi otomatis dihitung dari kolom pertemuan 1–16** dengan aturan poin `2` = hadir, `1` = izin/sakit, `0` = tidak hadir:
     $$\text{Kehadiran (\%)} = \min\left(100,\; \frac{\text{Total Poin}}{\text{Jumlah Pertemuan Terlaksana} \times 2} \times 100\right)$$
   - **Pemetaan komponen otomatis:** kolom `Project/Psikomotor` masuk ke `Praktik`, `Kuis & Keaktifan` masuk ke `Quiz`, `Tugas` masuk ke `Tugas`, `UTS` mentah masuk ke `UTS`, dan `UAS` mentah masuk ke `UAS`. Nilai akhir angka beserta huruf 10 tingkat UNDA (`A`, `A-`, `B+`, hingga `E`) dibaca langsung dari kolom `Nilai Akhir`.
   - Baris catatan tanggal atau legenda di bagian bawah sheet dilewati secara otomatis.
2. **CSV / XLSX Flat dari SIAKAD atau Edlink:**
   - Baris pertama berisi nama kolom (`NIM`/`NPM`, `Nama`, `Presensi`, `Tugas`, `Kuis`, `Praktik`, `UTS`, `UAS`, `Nilai Akhir`, `Nilai Huruf`).
3. **Template Bawaan SimpOBE:**
   - Dapat diunduh lewat tautan **DOWNLOAD TEMPLATE** di pojok kanan bawah form.

### 6.2 Langkah Unggah di Browser
1. Lengkapi kolom **Semester** (misalnya `Ganjil`), **Mata Kuliah** (misalnya `SIPT4G17`), dan **Tahun Akademik** (misalnya `2026/2027`). Biarkan kolom **Kelas (Opsional)** kosong apabila ingin sistem membaca nama kelas langsung dari nama sheet Excel seperti `5A` atau `5C`.
2. Klik **Choose File**, pilih file `.xlsx` atau `.csv`.
3. Klik **IMPORT SEKARANG**. Sistem otomatis mendaftarkan mahasiswa baru, membuat KRS per kelas paralel, dan menyimpan seluruh komponen nilai tanpa duplikasi jika diunggah ulang.

Alternatif impor lewat terminal (Artisan):

```bash
podman cp "/path/ke/Penilaian Mahasiswa(A).xlsx" simpobe-personal-web:/tmp/nilai.xlsx
podman exec simpobe-personal-web php artisan obe:import-nilai /tmp/nilai.xlsx --mk=SIPT4G17 --ta=2026/2027 --smt=Ganjil --kelas=AUTO
podman exec simpobe-personal-web rm -f /tmp/nilai.xlsx
```

---

## 7. Evaluasi CPMK dan Menyusun Portofolio Mata Kuliah

### 7.1 Melihat Hasil Evaluasi Sub-CPMK & CPMK
1. Buka **Penilaian OBE → Portofolio** (`http://127.0.0.1:8086/penilaian-obe/portofolio`).
2. Pada baris mata kuliah yang nilainya sudah masuk, klik tombol **`+`** (atau ikon pensil jika portofolio sudah pernah dibuat).
3. Sistem membuka halaman **Hasil Evaluasi CPMK** yang menampilkan:
   - Metadata mata kuliah, kelas, semester, tahun ajaran, dan jumlah mahasiswa.
   - Tabel **Evaluasi Nilai Sub-CPMK** per mahasiswa.
   - Tabel **Evaluasi Nilai CPMK** per mahasiswa beserta statistik ketercapaian kategori (`Tinggi`, `Sedang`, `Rendah`, `Tidak Tercapai`).

![Hasil Evaluasi Sub-CPMK dan CPMK](./screenshots/07_evaluasi_cpmk.png)
*Gambar 7. Halaman Hasil Evaluasi CPMK `SIPT4G17` Angkatan 2024 Kelas `5A` untuk 23 mahasiswa.*

### 7.2 Mengisi Formulir Laporan Portofolio
1. Klik tombol **BUAT LAPORAN PORTOFOLIO** di bagian atas halaman Evaluasi CPMK.
2. Pada jendela formulir yang muncul:
   - **Bagian 1 sampai 3 (Tautan Bukti Dokumen, Opsional):** Seluruh tautan (`Link URL RPS`, `Link Jurnal Pengajaran`, `Link Presensi Mahasiswa`, `Link Bahan Ajar`, `Link Analisis Soal`, `Link Sampel Pekerjaan Mahasiswa`, dan `Link Nilai Panjang`) bersifat **opsional**. Kosongkan saja jika berkas belum diunggah ke Google Drive, atau masukkan URL valid (`https://...`) bila sudah tersedia.
   - **Integrasi Penelitian / Pengabmas:** Centang bila materi kuliah mengintegrasikan hasil penelitian atau pengabdian masyarakat, lalu tulis judulnya.
   - **Bagian 4 (Pengendalian dan Peningkatan, Wajib):** Isi **Refleksi & Analisis** serta **Program Perbaikan (RTL)** untuk setiap CPMK (minimal 5 karakter). Anda juga dapat mencentang **ISI DATA OTOMATIS** untuk membuat draf awal refleksi berbasis statistik kelas lalu menyuntingnya sesuai catatan kuliah nyata.
3. Klik **Simpan Portofolio**.

![Formulir Pembuatan Laporan Portofolio Mata Kuliah](./screenshots/08_form_portofolio.png)
*Gambar 8. Formulir Laporan Portofolio Mata Kuliah dengan seluruh kolom tautan bukti pendukung berstatus opsional.*

### 7.3 Verifikasi dan Cetak PDF Portofolio
Kembali ke **Penilaian OBE → Portofolio** (`http://127.0.0.1:8086/penilaian-obe/portofolio`):

![Daftar Portofolio Mata Kuliah](./screenshots/09_daftar_portofolio.png)
*Gambar 9. Halaman Daftar Portofolio OBE untuk memantau status, menyunting, verifikasi mandiri, dan mengunduh PDF.*

- Setelah portofolio tersimpan, di kolom **AKSI** akan muncul tombol hijau **Download PDF** untuk mengunduh laporan **Portofolio Mata Kuliah Lengkap (PDF)** ber-kop Universitas Darwan Ali (Sampit).
- Pada mode personal, tombol verifikasi dapat digunakan langsung untuk memfinalisasi status persetujuan portofolio.

---

## 8. Analisis Ketercapaian CPL Parsial

Buka **Penilaian OBE → Analisis CPL** (`http://127.0.0.1:8086/analisis-cpl`) atau **Ketercapaian CPL Mahasiswa** (`http://127.0.0.1:8086/ketercapaian-cpl`).

![Laporan Analisis Ketercapaian Per CPL](./screenshots/10_analisis_cpl.png)
*Gambar 10. Laporan Analisis CPL (`CPL07`) pada mode personal dengan penanda Capaian CPL Parsial berbasis MK ampu dosen.*

Langkah penggunaan:
1. Pilih **Angkatan** (mis. `2024`), pastikan **Program Studi** (`S1 Sistem Informasi`), pilih **Kelas** bila ingin menyaring kelas tertentu, lalu pilih **CPL** (mis. `CPL07`, `CPL09`, `CPL10`).
2. Sistem otomatis menampilkan struktur bobot integrasi CPL–CPMK, predikat ketercapaian, dan radar kompetensi.
3. Klik **DOWNLOAD PDF** untuk menyimpan laporan analisis dalam format PDF.

> **Catatan Mode Personal:** Nilai CPL pada SimpOBE Personal ditandai sebagai **Capaian CPL Parsial**, karena dihitung hanya dari mata kuliah yang Anda ampu pada periode terpilih, bukan seluruh mata kuliah di tingkat program studi.

---

## 9. Pencadangan Database dan Pemeliharaan

Lakukan pencadangan (*backup*) database secara berkala, terutama setiap selesai mengimpor RPS atau nilai akhir semester:

```bash
# Backup otomatis terkompresi (.sql.gz) ke partisi Data
/home/reseprawonenak/workspace/simpobe-personal/scripts/backup-db.sh
```

Berkas cadangan tersimpan di `/run/media/reseprawonenak/Data/Backups/SimpOBE_Personal/` dengan format nama `simpobe_personal_YYYYMMDD_HHMMSS.sql.gz`.

### Pemecahan Masalah Cepat
| Kendala | Penyebab Umum | Solusi |
| :--- | :--- | :--- |
| `http://127.0.0.1:8086` tidak dapat dibuka | Container Podman belum menyala setelah restart laptop | Jalankan `podman start simpobe-personal-db simpobe-personal-web` |
| Skor Evaluasi CPMK bernilai `0` | Tabel **Metode Penilaian** untuk MK terkait belum diisi | Isi bobot Sub-CPMK (total 100%) di **Kurikulum OBE → Metode Penilaian** |
| Kelas `5A` / `5C` tidak terpisah | Kolom Kelas di form impor diisi manual untuk file multi-sheet | Kosongkan field **Kelas (Opsional)** agar sistem membaca otomatis dari nama sheet Excel |
| Perlu mengganti kata sandi akun | Pengaturan profil akun | Klik nama akun di pojok kanan atas, pilih **Profile**, lalu buka bagian **Update Password** |

---

*Atribusi: Diadaptasi untuk penggunaan personal dosen Prodi S1 Sistem Informasi FIKOM UNDA dari basis kode open-source `Poekes/simpobe` (Dr. Imam Ahmad Ashari, S.Kom., M.Kom.).*
