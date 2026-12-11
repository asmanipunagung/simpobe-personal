<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan Tutorial Super Lengkap SIMPOBE OBE - Dr. Imam Ahmad Ashari, S.Kom., M.Kom.</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        @media print {
            .no-print { display: none !important; }
            .shadow-xl, .shadow-2xl, .shadow-md, .shadow-sm { box-shadow: none !important; }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-indigo-500 selection:text-white pb-20">

    <!-- Top Sticky Bar -->
    <header class="sticky top-0 z-50 bg-slate-900/95 backdrop-blur-md border-b border-slate-800 text-white no-print">
        <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-indigo-500 to-rose-500 flex items-center justify-center font-black text-white text-lg shadow-md">
                    S
                </div>
                <div>
                    <h1 class="text-sm font-extrabold tracking-wide text-white">SIMPOBE UHB — Panduan Tutorial</h1>
                    <p class="text-[10px] text-slate-400 font-medium">Modul Penyusunan RPS & Portofolio Assessment Berbasis Kurikulum OBE</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('tutorial.pdf') }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white rounded-xl text-xs font-bold shadow-md shadow-emerald-900/20 transition transform active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    Download PDF Panduan
                </a>
                <button onclick="window.print()" class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-xl text-xs font-semibold border border-slate-700 transition">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    Cetak Halaman
                </button>
            </div>
        </div>
    </header>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 pt-8 space-y-10">

        <!-- Cover Header Section -->
        <div class="bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-8 md:p-12 text-white shadow-2xl relative overflow-hidden border border-indigo-900/50">
            <!-- Ambient Glow -->
            <div class="absolute -right-20 -bottom-20 w-80 h-80 bg-indigo-500/20 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -left-20 -top-20 w-80 h-80 bg-rose-500/20 rounded-full blur-3xl pointer-events-none"></div>

            <!-- Top Header Logos Bar -->
            <div class="flex flex-wrap items-center justify-between gap-6 pb-8 mb-8 border-b border-slate-800/80">
                <div class="flex items-center gap-4 bg-white px-4 py-2 rounded-2xl shadow-md">
                    <img src="https://uhb.ac.id/wp-content/uploads/2024/03/logo_UHB_r-1.png" alt="Logo UHB" class="h-10 w-auto object-contain">
                </div>

                <div class="flex items-center gap-4">
                    <div class="bg-white/10 backdrop-blur-md px-3.5 py-1.5 rounded-2xl border border-white/10">
                        <img src="https://lppm.usm.ac.id/wp-content/uploads/2025/10/Logo-Tersier-Diktisaintek-Berdampak-1-1.png" alt="Logo Kampus Berdampak Diktisaintek" class="h-9 w-auto object-contain">
                    </div>
                    <div class="bg-white/10 backdrop-blur-md px-3.5 py-1.5 rounded-2xl border border-white/10">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/9/9c/Logo_of_Ministry_of_Education_and_Culture_of_Republic_of_Indonesia.svg/500px-Logo_of_Ministry_of_Education_and_Culture_of_Republic_of_Indonesia.svg.png?utm_source=id.wikipedia.org&utm_campaign=index&utm_content=thumbnail" alt="Logo Kemdikbudristek" class="h-9 w-auto object-contain">
                    </div>
                </div>
            </div>

            <!-- Title & Subtitle -->
            <div class="space-y-4 max-w-3xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 rounded-full text-xs font-bold uppercase tracking-wider">
                    Modul Panduan Resmi Dosen UHB
                </div>
                <h1 class="text-2xl md:text-4xl font-extrabold tracking-tight text-white leading-tight">
                    PANDUAN TUTORIAL SIMPOBE
                </h1>
                <p class="text-sm md:text-base text-slate-300 font-medium leading-relaxed">
                    Panduan Penyusunan Rencana Pembelajaran Semester (RPS), Pengelolaan Penilaian OBE, dan Pengunduhan Berkas Portofolio Assessment Berdasarkan Standar Kurikulum OBE Universitas Harapan Bangsa.
                </p>
            </div>

            <!-- Author Info Card -->
            <div class="mt-8 pt-6 border-t border-slate-800/80 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-indigo-600 flex items-center justify-center font-bold text-white text-lg shadow-md border border-indigo-400/40">
                        IA
                    </div>
                    <div>
                        <div class="text-sm font-extrabold text-white">Dr. Imam Ahmad Ashari, S.Kom., M.Kom.</div>
                        <div class="text-xs text-indigo-300 font-medium">Dosen S1 Informatika — Universitas Harapan Bangsa</div>
                    </div>
                </div>
                <div class="no-print">
                    <a href="{{ route('tutorial.pdf') }}" target="_blank" class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl text-xs font-bold transition shadow-lg shadow-emerald-950/50">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        Download PDF Panduan
                    </a>
                </div>
            </div>
        </div>

        <!-- Quick Navigation Bar -->
        <nav class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200 no-print">
            <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Daftar Isi & Navigasi Cepat Bab</div>
            <div class="flex flex-wrap gap-2 text-xs font-bold">
                <a href="#pendahuluan" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 text-slate-700 transition">Pendahuluan SIMPOBE</a>
                <a href="#bab1" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 text-slate-700 transition">1. Registrasi & Login (`puyerobe`)</a>
                <a href="#bab2" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 text-slate-700 transition">2. Modul 1: Portofolio Assessment</a>
                <a href="#bab3" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 text-slate-700 transition">3. Modul 2: Penyusunan RPS</a>
                <a href="#fitur-ekspor" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 text-slate-700 transition">4. Fitur Ekspor PDF/SCALSA/Salin</a>
            </div>
        </nav>

        <!-- PENDAHULUAN -->
        <section id="pendahuluan" class="bg-white rounded-3xl p-6 md:p-8 shadow-sm border border-slate-200 space-y-4">
            <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center font-extrabold text-xs">📌</div>
                <h2 class="text-base font-extrabold text-slate-900">Pendahuluan & Konsep Dasar SIMPOBE UHB</h2>
            </div>
            <p class="text-xs text-slate-600 leading-relaxed">
                <strong>SIMPOBE (Sistem Integrasi Manajemen Penjaminan Outcome-Based Education)</strong> Universitas Harapan Bangsa dirancang khusus untuk mengintegrasikan seluruh tahapan perencanaan pembelajaran hingga asesmen capaian mahasiswa berbasis kurikulum OBE. Melalui SIMPOBE, dosen pengampu dapat menyusun <strong>RPS terstandar</strong>, melakukan pemetaan <strong>CPL, CPMK, dan Sub-CPMK</strong>, mengunggah rekapitulasi penilaian komponen, serta mencetak <strong>Portofolio Assessment Mata Kuliah</strong> secara otomatis untuk kebutuhan audit mutu internal maupun akreditasi nasional.
            </p>
        </section>

        <!-- BAB I: AKSES AWAL & REGISTRASI -->
        <section id="bab1" class="bg-white rounded-3xl p-6 md:p-8 shadow-sm border border-slate-200 space-y-6">
            <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                <div class="w-9 h-9 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center font-extrabold text-sm">1</div>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">BAB I: Akses Awal & Registrasi Akun Dosen</h2>
                    <p class="text-xs text-slate-500">Prosedur pendaftaran akun dosen baru dan otentikasi login ke platform SIMPOBE UHB.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Step 1.1 -->
                <div class="space-y-3">
                    <h3 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-indigo-600"></span> 1.1 Formulir Registrasi Akun Baru
                    </h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Buka peramban (browser) dan akses alamat web pendaftaran SIMPOBE:  
                        <a href="https://simpobe.uhb.ac.id/register" target="_blank" class="text-indigo-600 font-bold hover:underline">https://simpobe.uhb.ac.id/register</a>
                    </p>
                    <div class="p-4 bg-indigo-50/80 border border-indigo-200 rounded-2xl space-y-2 text-xs shadow-2xs">
                        <div class="font-bold text-indigo-900 flex items-center gap-1.5">
                            🔑 Kode Akses Registrasi Wajib:
                        </div>
                        <div class="font-mono text-sm font-black text-indigo-700 bg-white px-3 py-1.5 rounded-lg border border-indigo-200 inline-block shadow-2xs">
                            puyerobe
                        </div>
                        <p class="text-[11px] text-indigo-700 leading-relaxed">
                            Masukkan kode registrasi <code class="font-bold">puyerobe</code> pada formulir pendaftaran. Lengkapi Nama Lengkap beserta Gelar Akademik, NIDN/NIK, Email Institusi, Password, dan pilih Program Studi homebase Anda (contoh: <em>S1 Informatika</em>).
                        </p>
                    </div>
                </div>

                <!-- Visual Screenshot Mockup 1 -->
                <div class="bg-slate-900 rounded-2xl p-4 text-white shadow-md border border-slate-800 space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-800 text-xs">
                        <span class="font-mono text-slate-400 text-[11px]">simpobe.uhb.ac.id/register</span>
                        <span class="px-2 py-0.5 rounded text-[10px] bg-emerald-500/20 text-emerald-300 font-bold">Register Form</span>
                    </div>
                    <div class="space-y-2 text-xs">
                        <div class="p-2 bg-slate-800 rounded-lg text-slate-300">Nama Dosen: <strong class="text-white">Dr. Imam Ahmad Ashari, S.Kom., M.Kom.</strong></div>
                        <div class="p-2 bg-indigo-950 border border-indigo-500/40 rounded-lg text-indigo-200 font-bold">Kode Akses Wajib: puyerobe</div>
                        <div class="p-2 bg-slate-800 rounded-lg text-slate-300">Prodi Homebase: <span class="text-white">S1 Informatika</span></div>
                        <div class="py-2 bg-indigo-600 text-center font-bold rounded-lg text-white">Daftar Akun Dosen Baru</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- BAB II: MODUL 1 - PORTOFOLIO ASSESSMENT -->
        <section id="bab2" class="bg-white rounded-3xl p-6 md:p-8 shadow-sm border border-slate-200 space-y-8">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-extrabold text-sm">2</div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">BAB II: Modul 1 — Pengelolaan Penilaian & Portofolio Assessment</h2>
                        <p class="text-xs text-slate-500">Panduan terperinci input data mahasiswa, import nilai Excel, evaluasi Sub-CPMK, hingga cetak berkas Portofolio Assessment.</p>
                    </div>
                </div>
                <span class="px-3 py-1 bg-emerald-100 text-emerald-800 rounded-full text-xs font-bold">Modul Portofolio</span>
            </div>

            <!-- Step 2.1 & 2.2 -->
            <div class="space-y-4">
                <h3 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-600"></span> 2.1 Management Data Mahasiswa & Import Nilai Excel
                </h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Masuk ke menu <strong class="text-slate-800">Penilaian OBE ➔ Data Mahasiswa</strong> (<a href="https://simpobe.uhb.ac.id/penilaian-obe/mahasiswa" target="_blank" class="text-indigo-600 font-bold hover:underline">https://simpobe.uhb.ac.id/penilaian-obe/mahasiswa</a>).
                </p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-2 text-xs">
                        <div class="font-bold text-slate-800 flex items-center gap-1.5">
                            📊 Import Excel Mahasiswa (Direkomendasikan):
                        </div>
                        <p class="text-slate-600 leading-relaxed">
                            Klik tombol <strong class="text-slate-800">Import Excel (.xlsx)</strong> ➔ Unduh berkas template ➔ Isikan kolom NIM, Nama Mahasiswa, Angkatan, Kelas (khusus Apoteker), dan Prodi ➔ Unggah kembali file Excel.  
                            <span class="text-rose-600 font-bold block mt-1">⚠️ Perhatian: Pastikan seluruh kolom terisi lengkap dan tidak ada NIM yang terlewat atau kosong.</span>
                        </p>
                    </div>
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-2 text-xs">
                        <div class="font-bold text-slate-800 flex items-center gap-1.5">
                            📥 Import Nilai Mahasiswa Excel:
                        </div>
                        <p class="text-slate-600 leading-relaxed">
                            Masuk ke menu <strong class="text-slate-800">Penilaian OBE ➔ Import Nilai Excel</strong> ➔ Pilih Mata Kuliah & Angkatan ➔ Unduh template nilai ➔ Isikan nilai mahasiswa (skala 0–100) per komponen ➔ Unggah berkas nilai ke SIMPOBE.
                        </p>
                    </div>
                </div>

                <!-- Visual Screenshot Mockup 2 -->
                <div class="bg-slate-900 rounded-2xl p-4 text-white shadow-md border border-slate-800 space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-800 text-xs">
                        <span class="font-mono text-slate-400 text-[11px]">simpobe.uhb.ac.id/penilaian-obe/mahasiswa</span>
                        <div class="flex gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] bg-emerald-500 text-slate-950 font-extrabold">📥 Import Excel (.xlsx)</span>
                            <span class="px-2 py-0.5 rounded text-[10px] bg-indigo-500 text-white font-bold">+ Tambah Manual</span>
                        </div>
                    </div>
                    <div class="overflow-x-auto text-xs">
                        <table class="w-full text-left text-slate-300">
                            <thead class="bg-slate-800 text-slate-200 font-bold uppercase text-[10px]">
                                <tr>
                                    <th class="p-2">NIM</th>
                                    <th class="p-2">Nama Mahasiswa</th>
                                    <th class="p-2">Angkatan</th>
                                    <th class="p-2">Status Penilaian OBE</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                <tr>
                                    <td class="p-2 font-mono text-emerald-400">IF2024001</td>
                                    <td class="p-2 font-bold text-white">Ahmad Rizky</td>
                                    <td class="p-2">2024</td>
                                    <td class="p-2"><span class="px-1.5 py-0.5 bg-emerald-500/20 text-emerald-300 text-[10px] font-bold rounded">Nilai Terimpor 100%</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Step 2.3 -->
            <div class="space-y-4">
                <h3 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-600"></span> 2.2 Melengkapi & Mengunduh Portofolio Assessment
                </h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Masuk ke menu <strong class="text-slate-800">Penilaian OBE ➔ Portofolio</strong> (<a href="https://simpobe.uhb.ac.id/penilaian-obe/portofolio" target="_blank" class="text-indigo-600 font-bold hover:underline">https://simpobe.uhb.ac.id/penilaian-obe/portofolio</a>). Cari MK & Angkatan target, lalu klik tombol <strong class="text-indigo-600 font-bold">Edit Portofolio</strong>.
                </p>

                <!-- Detailed Steps Card -->
                <div class="bg-emerald-50/60 border border-emerald-200 rounded-2xl p-5 space-y-4 text-xs">
                    <div class="font-extrabold text-emerald-900 uppercase tracking-wider text-[11px]">Prosedur Lengkap Pengisian Portofolio Assessment:</div>
                    <ol class="list-decimal pl-4 space-y-2.5 text-slate-700 leading-relaxed">
                        <li>
                            <strong>Pemeriksaan Awal Identitas & Evaluasi Sub-CPMK</strong>:  
                            Cek persentase ketercapaian nilai rata-rata tiap Sub-CPMK dan tabel distribusi kelulusan pada bagian atas form.
                        </li>
                        <li>
                            <strong>Pengisian Link Bukti Pembelajaran & Dokumen Audit</strong>:  
                            Klik <strong class="text-indigo-700">Edit Portofolio</strong>, lalu masukkan URL Google Drive / repository publik institusi untuk berkas berikut:
                            <ul class="list-disc pl-4 mt-1 space-y-1 text-slate-600">
                                <li>Link Jurnal Pengajaran Dosen</li>
                                <li>Link Presensi Kehadiran Mahasiswa</li>
                                <li>Link Bahan Ajar / Modul Kuliah</li>
                                <li>Link Analisis Soal Ujian (UTS & UAS)</li>
                                <li>Link Sampel Pekerjaan Mahasiswa (3 Kategori: High / Kinerja Tinggi, Medium / Kinerja Sedang, Low / Kinerja Rendah)</li>
                                <li>Link Daftar Nilai Lengkap</li>
                            </ul>
                        </li>
                        <li>
                            <strong>Evaluasi Pembelajaran & Rencana Tindak Lanjut Perbaikan</strong>:  
                            Tuliskan analisis deskriptif hasil evaluasi ketercapaian CPMK/CPL pada semester berjalan serta rencana perbaikan untuk semester depan.
                        </li>
                        <li>
                            <strong>Simpan & Download PDF</strong>:  
                            Klik <strong class="text-emerald-700 font-bold">Simpan</strong> ➔ Klik <strong class="text-emerald-700 font-bold">Download Portofolio PDF</strong> untuk mencetak berkas portofolio resmi lengkap dengan lembar pengesahan Kaprodi & Dekan.
                        </li>
                    </ol>
                </div>

                <!-- Visual Screenshot Mockup 3 -->
                <div class="bg-slate-900 rounded-2xl p-4 text-white shadow-md border border-slate-800 space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-800 text-xs">
                        <span class="font-mono text-slate-400 text-[11px]">simpobe.uhb.ac.id/penilaian-obe/portofolio</span>
                        <span class="px-2 py-0.5 rounded text-[10px] bg-indigo-600 text-white font-bold">Portofolio Manager</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                        <div class="p-3 bg-slate-800 rounded-xl space-y-1">
                            <div class="text-[10px] font-bold text-slate-400 uppercase">Evaluasi Nilai Sub-CPMK</div>
                            <div class="text-emerald-400 font-bold">Capaian Rata-Rata: 87.5 (Sangat Baik)</div>
                            <div class="text-slate-300 text-[11px]">CPL 1, CPL 3, CPL 5 Terpenuhi 100%</div>
                        </div>
                        <div class="p-3 bg-slate-800 rounded-xl space-y-2">
                            <div class="text-[10px] font-bold text-slate-400 uppercase">Aksi Portofolio</div>
                            <div class="flex gap-2">
                                <span class="px-2.5 py-1 bg-indigo-600 text-white rounded-lg font-bold text-[11px]">✏️ Edit Portofolio</span>
                                <span class="px-2.5 py-1 bg-emerald-600 text-white rounded-lg font-bold text-[11px]">📄 Download Portofolio PDF</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 2.4 -->
            <div class="space-y-3">
                <h3 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-600"></span> 2.3 Monitoring Ketercapaian CPL & Analisis CPL
                </h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Untuk melihat rekapan statistik penilaian secara menyeluruh per mahasiswa maupun per angkatan lulusan, buka menu <strong class="text-slate-800">Ketercapaian CPL Mahasiswa</strong> (`/ketercapaian-cpl`) dan <strong class="text-slate-800">Analisis CPL</strong> (`/analisis-cpl`). Sistem menyajikan grafik radar (spiderweb chart) capaian CPL secara otomatis untuk kebutuhan audit mutu internal maupun laporan akreditasi.
                </p>
            </div>
        </section>

        <!-- BAB III: MODUL 2 - PENYUSUNAN RENCANA PEMBELAJARAN SEMESTER (RPS) -->
        <section id="bab3" class="bg-white rounded-3xl p-6 md:p-8 shadow-sm border border-slate-200 space-y-8">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-extrabold text-sm">3</div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">BAB III: Modul 2 — Penyusunan RPS (Rencana Pembelajaran Semester)</h2>
                        <p class="text-xs text-slate-500">Penyusunan RPS versi cepat: Import Excel ➔ Isi Otomatis ➔ Prompt AI ➔ Soal Manual ➔ Ekspor LMS SCALSA.</p>
                    </div>
                </div>
                <span class="px-3 py-1 bg-rose-100 text-rose-800 rounded-full text-xs font-bold">Modul RPS</span>
            </div>

            <!-- Step 3.1 & 3.2 -->
            <div class="space-y-4">
                <h3 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-rose-600"></span> 3.1 Buat RPS Baru & Pengisian Informasi Dasar
                </h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Akses menu <strong class="text-slate-800">RPS ➔ Buat RPS Baru</strong> (<a href="https://simpobe.uhb.ac.id/rps/create" target="_blank" class="text-indigo-600 font-bold hover:underline">https://simpobe.uhb.ac.id/rps/create</a>). Isi Mata Kuliah, Dosen Koordinator, Tim Pengampu, Deskripsi MK, dan Pustaka (centang penanda `Integrasi Hasil Penelitian` / `Integrasi PkM` pada pustaka utama yang relevan). Klik <strong class="text-rose-600 font-bold">Simpan RPS</strong> lalu klik <strong class="text-indigo-600 font-bold">Edit RPS</strong>.
                </p>

                <!-- Fast Track Banner -->
                <div class="bg-gradient-to-r from-rose-50 via-amber-50 to-indigo-50 border border-rose-200 rounded-2xl p-5 space-y-3 text-xs shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="font-extrabold text-rose-900 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
                            Urutan Cepat Pengisian Section 2 (Rancangan Perkuliahan):
                        </span>
                        <span class="px-2.5 py-1 bg-rose-600 text-white font-extrabold rounded-lg text-[10px]">Paling Cepat & Akurat</span>
                    </div>

                    <!-- Flow Badges -->
                    <div class="flex flex-wrap items-center gap-2 py-2">
                        <div class="px-3.5 py-2 bg-rose-600 text-white font-black rounded-xl shadow-xs">
                            1. Import Excel (.xlsx)
                        </div>
                        <span class="text-rose-400 font-bold">➔</span>
                        <div class="px-3.5 py-2 bg-amber-500 text-white font-black rounded-xl shadow-xs">
                            2. Isi Otomatis
                        </div>
                        <span class="text-rose-400 font-bold">➔</span>
                        <div class="px-3.5 py-2 bg-indigo-600 text-white font-black rounded-xl shadow-xs">
                            3. Penyesuaian Manual
                        </div>
                    </div>

                    <p class="text-rose-800 leading-relaxed">
                        <strong>Saran Pengisian</strong>: Gunakan fitur <strong class="text-rose-900">Import Excel (.xlsx)</strong> agar 16 pertemuan terisi cepat, presisi, dan terbebas dari kesalahan ketik.  
                        <span class="text-rose-900 font-bold block mt-1">⚠️ Aturan Mutlak Bobot: Total bobot gabungan seluruh komponen penilaian (UTS, UAS, Tugas, Quiz, Praktik, Kehadiran) harus bernilai tepat 100%.</span>
                    </p>
                </div>
            </div>

            <!-- Step 3.3 - Salin Prompt AI -->
            <div class="space-y-4">
                <h3 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-rose-600"></span> 3.2 Section 3: Rencana Pembelajaran Mahasiswa & Fitur "Salin Prompt AI"
                </h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Untuk melengkapi Uraian Tugas, Rencana Praktik, Kuis, atau kegiatan MBKM dengan deskripsi dan rubrik yang kaya:
                </p>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-1">
                        <div class="font-bold text-slate-800">1. Klik "Salin Prompt AI"</div>
                        <p class="text-slate-500 text-[11px]">Klik tombol salin prompt pada rekomendasi prompt AI di SIMPOBE.</p>
                    </div>
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-1">
                        <div class="font-bold text-slate-800">2. Tempel ke AI</div>
                        <p class="text-slate-500 text-[11px]">Paste prompt ke ChatGPT / Gemini / NotebookLM untuk memunculkan uraian tugas.</p>
                    </div>
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-1">
                        <div class="font-bold text-slate-800">3. Salin Hasil ke SIMPOBE</div>
                        <p class="text-slate-500 text-[11px]">Salin balikan deskripsi AI dan tempel ke kolom editor (CKEditor) SIMPOBE.</p>
                    </div>
                </div>

                <!-- Visual Screenshot Mockup 4 -->
                <div class="bg-slate-900 rounded-2xl p-4 text-white shadow-md border border-slate-800 space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-800 text-xs">
                        <span class="font-mono text-slate-400 text-[11px]">Section 3: Rencana Pembelajaran Mahasiswa</span>
                        <span class="px-2.5 py-1 rounded bg-indigo-600 text-white font-bold text-[10px]">🤖 AI Prompt Assistant</span>
                    </div>
                    <div class="p-3 bg-slate-800 rounded-xl space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-300">Rekomendasi Prompt AI Tugas Pertemuan 5</span>
                            <span class="px-2 py-0.5 bg-emerald-500/20 text-emerald-300 font-bold rounded text-[10px]">📋 Klik Salin Prompt</span>
                        </div>
                        <div class="p-2.5 bg-slate-950 font-mono text-[11px] text-slate-400 rounded-lg border border-slate-800">
                            "Buatkan uraian tugas mahasiswa & kriteria rubrik penilaian untuk materi Pemrograman Web II..."
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 3.4 - Section 4 Soal Ujian -->
            <div class="space-y-4">
                <h3 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-rose-600"></span> 3.3 Section 4: Rancangan Soal Ujian (Penambahan Soal Manual)
                </h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Isikan Tujuan Penilaian dan Ruang Lingkup Ujian pada blok UTS/Tes Tulis dan UAS. Selain kisi-kisi otomatis per pertemuan, Anda dapat menambah baris kisi-kisi soal tambahan secara fleksibel menggunakan tombol <strong class="text-rose-600">`➕ Tambah Soal Manual`</strong> untuk menentukan Pertemuan Ke-, Jumlah Soal, Level Kognitif (C1–C6), Tipe Soal (PG/Essay/Studi Kasus), dan Bobot Nilai (%).
                </p>
            </div>
        </section>

        <!-- FITUR EKSPOR & DUPLIKASI -->
        <section id="fitur-ekspor" class="bg-gradient-to-br from-indigo-900 to-slate-900 rounded-3xl p-6 md:p-8 text-white shadow-xl space-y-6 border border-indigo-800/50">
            <div class="flex items-center gap-3 pb-4 border-b border-indigo-800/80">
                <div class="w-9 h-9 rounded-xl bg-indigo-500 text-white flex items-center justify-center font-extrabold text-sm">4</div>
                <div>
                    <h2 class="text-lg font-bold text-white">Fitur Penyelesaian, Ekspor Canggih, & Duplikasi RPS</h2>
                    <p class="text-xs text-indigo-200">Manfaatkan 4 fitur utama setelah RPS selesai disimpan.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <!-- PDF -->
                <div class="p-4 bg-white/10 backdrop-blur-md border border-white/10 rounded-2xl space-y-2">
                    <div class="text-2xl">📄</div>
                    <div class="font-extrabold text-white">Download PDF RPS</div>
                    <p class="text-indigo-200 text-[11px] leading-relaxed">Mengunduh dokumen fisik RPS resmi UHB berformat PDF lengkap dengan pengesahan.</p>
                </div>
                <!-- SCALSA -->
                <div class="p-4 bg-white/10 backdrop-blur-md border border-white/10 rounded-2xl space-y-2">
                    <div class="text-2xl">🔄</div>
                    <div class="font-extrabold text-white">Download SCALSA</div>
                    <p class="text-indigo-200 text-[11px] leading-relaxed">Mengunduh berkas format SCALSA UHB yang siap di-restore langsung ke LMS SCALSA.</p>
                </div>
                <!-- Format Nilai -->
                <div class="p-4 bg-white/10 backdrop-blur-md border border-white/10 rounded-2xl space-y-2">
                    <div class="text-2xl">📊</div>
                    <div class="font-extrabold text-white">Download Format Nilai</div>
                    <p class="text-indigo-200 text-[11px] leading-relaxed">Mengunduh template Excel nilai OBE sesuai persentase bobot penilaian RPS.</p>
                </div>
                <!-- Salin RPS -->
                <div class="p-4 bg-white/10 backdrop-blur-md border border-white/10 rounded-2xl space-y-2">
                    <div class="text-2xl">📋</div>
                    <div class="font-extrabold text-white">Fitur Salin RPS</div>
                    <p class="text-indigo-200 text-[11px] leading-relaxed">Menduplikasi seluruh struktur RPS yang pernah dibuat sebelumnya untuk tahun ajaran berikutnya.</p>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="text-center py-6 text-xs text-slate-500 space-y-2 border-t border-slate-200">
            <div><strong>Hak Cipta © 2026 — Dr. Imam Ahmad Ashari, S.Kom., M.Kom.</strong> | Dosen S1 Informatika</div>
            <div>UNIVERSITAS HARAPAN BANGSA — SIMPOBE (Sistem Integrasi Manajemen Penjaminan Outcome-Based Education)</div>
        </footer>

    </div>

    <x-whatsapp-floating />

</body>
</html>
