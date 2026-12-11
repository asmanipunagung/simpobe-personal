<div x-data="{ showCancelModal: false }" x-init="
    window.isSubmittingOrCanceling = false;
    if (!window.rpsBeforeUnloadAttached) {
        window.rpsBeforeUnloadAttached = true;
        window.addEventListener('beforeunload', function (e) {
            if (window.isSubmittingOrCanceling) return;
            e.preventDefault();
            e.returnValue = '';
            return '';
        });
    }
">
    <style>
        /* ============================================================
           BRAND COLOR SYSTEM
           Biru:        #2C395B  — primary / section headers
           Coklat Muda: #BE975C  — secondary accent (amber/coklat)
           Coklat Tua:  #895D36  — tertiary accent (dark brown)
        ============================================================ */

        /* ---- BIRU (#2C395B) — section accordion headers, indigo → biru ---- */
        .bg-indigo-600, .hover\:bg-indigo-700:hover { background-color: #2C395B !important; }
        .bg-indigo-800, .hover\:bg-indigo-800:hover { background-color: #1e2840 !important; }
        .text-indigo-600 { color: #2C395B !important; }
        .text-indigo-700 { color: #1e2840 !important; }
        .text-indigo-200 { color: #b8c4da !important; }
        .bg-indigo-50 { background-color: #eaeef6 !important; }
        .bg-indigo-100 { background-color: #d5dcee !important; }
        .bg-indigo-50\/40 { background-color: rgba(44,57,91,0.06) !important; }
        .bg-indigo-50\/50 { background-color: rgba(44,57,91,0.07) !important; }
        .border-indigo-600, .border-indigo-200, .border-indigo-100 { border-color: rgba(44,57,91,0.35) !important; }
        .focus\:border-indigo-400:focus, .focus\:border-indigo-500:focus { border-color: #2C395B !important; }
        .focus\:ring-indigo-500:focus { --tw-ring-color: rgba(44,57,91,0.35) !important; }
        .shadow-indigo-200 { --tw-shadow-color: rgba(44,57,91,0.18) !important; }
        .from-indigo-600 { --tw-gradient-from: #2C395B !important; }
        .hover\:from-indigo-500:hover { --tw-gradient-from: #3d4f7c !important; }
        .to-violet-600, .hover\:to-violet-500:hover { --tw-gradient-to: #BE975C !important; }
        .shadow-xl.shadow-indigo-200 { box-shadow: 0 4px 24px rgba(44,57,91,0.22) !important; }

        /* ---- BIRU — blue (Praktik section) → biru ---- */
        .bg-blue-600 { background-color: #2C395B !important; }
        .hover\:bg-blue-700:hover { background-color: #1e2840 !important; }
        .text-blue-700 { color: #2C395B !important; }
        .text-blue-600 { color: #2C395B !important; }
        .border-blue-200 { border-color: rgba(44,57,91,0.35) !important; }
        .border-b-2.border-blue-200 { border-color: rgba(44,57,91,0.4) !important; }
        .bg-blue-50\/40 { background-color: rgba(44,57,91,0.04) !important; }
        .focus\:border-blue-400:focus { border-color: #2C395B !important; }

        /* ---- COKLAT MUDA (#BE975C) — amber / coklat ---- */
        .bg-amber-500 { background-color: #BE975C !important; }
        .hover\:bg-amber-600:hover { background-color: #a67c43 !important; }
        .text-amber-500 { color: #BE975C !important; }
        .text-amber-600 { color: #BE975C !important; }
        .text-amber-700 { color: #895D36 !important; }
        .border-amber-200 { border-color: rgba(190,151,92,0.5) !important; }
        .border-b-2.border-amber-200 { border-color: rgba(190,151,92,0.6) !important; }
        .border-amber-100 { border-color: rgba(190,151,92,0.3) !important; }
        .bg-amber-50 { background-color: #faf6ee !important; }
        .bg-amber-50\/40 { background-color: rgba(250,246,238,0.5) !important; }
        .shadow-amber-200 { --tw-shadow-color: rgba(190,151,92,0.25) !important; }

        /* ---- COKLAT MUDA — violet (Quiz) → coklat muda ---- */
        .bg-violet-600 { background-color: #BE975C !important; }
        .hover\:bg-violet-700:hover { background-color: #a67c43 !important; }
        .text-violet-700 { color: #895D36 !important; }
        .text-violet-600 { color: #BE975C !important; }
        .border-violet-200 { border-color: rgba(190,151,92,0.4) !important; }
        .border-b-2.border-violet-200 { border-color: rgba(190,151,92,0.5) !important; }
        .bg-violet-50\/40 { background-color: rgba(190,151,92,0.05) !important; }
        .bg-violet-600 { background-color: #BE975C !important; }

        /* ---- COKLAT TUA (#895D36) — rose/UTS header, Partisipasi, MBKM ---- */
        .bg-rose-600 { background-color: #895D36 !important; }
        .hover\:bg-rose-700:hover { background-color: #6e4827 !important; }
        .text-rose-600 { color: #895D36 !important; }
        .text-rose-700 { color: #895D36 !important; }
        .text-rose-200 { color: #e8ccb0 !important; }
        .text-rose-400 { color: #c98f65 !important; }
        .text-rose-300 { color: #d4a97d !important; }
        .text-rose-500 { color: #895D36 !important; }
        .border-rose-600 { border-color: rgba(137,93,54,0.5) !important; }
        .border-rose-200 { border-color: rgba(137,93,54,0.35) !important; }
        .border-b-2.border-rose-200 { border-color: rgba(137,93,54,0.5) !important; }
        .border-rose-100 { border-color: rgba(137,93,54,0.2) !important; }
        .bg-rose-50\/40, .bg-rose-50\/50 { background-color: rgba(137,93,54,0.05) !important; }
        .bg-rose-50 { background-color: #faf5f0 !important; }
        .bg-rose-100 { background-color: #f2e6d9 !important; }
        .focus\:border-rose-400:focus, .focus\:border-rose-500:focus { border-color: #895D36 !important; }
        .hover\:bg-rose-100:hover { background-color: rgba(137,93,54,0.12) !important; }
        .hover\:bg-rose-600:hover { background-color: #6e4827 !important; }

        /* ---- COKLAT TUA — orange (Partisipasi) → coklat tua ---- */
        .bg-orange-500 { background-color: #895D36 !important; }
        .hover\:bg-orange-600:hover { background-color: #6e4827 !important; }
        .text-orange-700 { color: #895D36 !important; }
        .text-orange-500 { color: #895D36 !important; }
        .border-orange-200 { border-color: rgba(137,93,54,0.35) !important; }
        .border-b-2.border-orange-200 { border-color: rgba(137,93,54,0.5) !important; }
        .bg-orange-50\/40 { background-color: rgba(137,93,54,0.05) !important; }
        .focus\:border-orange-400:focus { border-color: #895D36 !important; }

        /* ---- COKLAT TUA — teal (MBKM) → coklat tua ---- */
        .bg-teal-600 { background-color: #895D36 !important; }
        .hover\:bg-teal-700:hover { background-color: #6e4827 !important; }
        .text-teal-700 { color: #895D36 !important; }
        .text-teal-600 { color: #895D36 !important; }
        .border-teal-200 { border-color: rgba(137,93,54,0.35) !important; }
        .border-b-2.border-teal-200 { border-color: rgba(137,93,54,0.5) !important; }
        .bg-teal-50\/40 { background-color: rgba(137,93,54,0.05) !important; }
        .focus\:border-teal-400:focus { border-color: #895D36 !important; }

        /* ---- GREEN/EMERALD (success states) → biru muted ---- */
        .bg-green-500, .bg-emerald-500 { background-color: #2C395B !important; }
        .text-green-700, .text-emerald-700 { color: #2C395B !important; }
        .bg-green-50, .bg-emerald-50 { background-color: #eaeef6 !important; }
        .border-green-200, .border-emerald-200 { border-color: rgba(44,57,91,0.3) !important; }

        /* ---- Checkbox & Radio brand override ---- */
        input[type="checkbox"]:checked, input[type="radio"]:checked {
            background-color: #2C395B !important;
            border-color: #2C395B !important;
        }

        /* ---- Save button gradient ---- */
        .from-indigo-600.to-violet-600 {
            background: linear-gradient(to right, #2C395B, #BE975C) !important;
        }
        button.from-indigo-600:hover, button.hover\:from-indigo-500:hover {
            background: linear-gradient(to right, #3d4f7c, #d4b07d) !important;
        }

        /* CKEditor list padding & list style type overrides */
        .ck-content ul, .ck-editor__editable ul {
            list-style-type: disc !important;
            padding-left: 2.25rem !important;
            margin-top: 0.5rem !important;
            margin-bottom: 0.5rem !important;
        }
        .ck-content ol, .ck-editor__editable ol {
            list-style-type: decimal !important;
            padding-left: 2.25rem !important;
            margin-top: 0.5rem !important;
            margin-bottom: 0.5rem !important;
        }
    </style>
    <x-slot name="header">
        <div x-data="{ openGuide: false }">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h2 class="font-extrabold text-2xl text-slate-800 leading-tight">
                        {{ $rpsId ? __('Edit RPS') : __('Buat RPS Baru') }}
                    </h2>
                    <p class="text-sm text-slate-500 mt-1">Rencana Program Pembelajaran Semester Berbasis OBE</p>
                </div>
                <div class="flex items-center gap-3">
                    <button type="button" @click="openGuide = true" class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#2C395B] hover:bg-[#3d4f7c] border border-transparent rounded-xl font-bold text-xs text-white uppercase tracking-widest shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        <svg class="w-4 h-4 text-[#BE975C]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                        <span>Panduan</span>
                    </button>
                    <button type="button" onclick="if (confirm('Apakah Anda yakin ingin membatalkan?')) { window.isSubmittingOrCanceling = true; window.location.href = '{{ route('rps.index') }}'; }" class="inline-flex items-center px-4 py-2 bg-white border border-slate-200 rounded-xl font-bold text-xs text-slate-600 uppercase tracking-widest shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150">
                        Batal
                    </button>
                </div>
            </div>

            <!-- Modal Panduan -->
            <div x-show="openGuide" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;" x-transition>
                <!-- Backdrop -->
                <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity" @click="openGuide = false"></div>

                <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                    <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-2xl border border-slate-100">
                        <!-- Modal Header -->
                        <div class="bg-gradient-to-r from-[#2C395B] to-[#3d4f7c] px-6 py-4 text-white flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <svg class="w-5 h-5 text-[#BE975C]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                </svg>
                                <h3 class="font-bold text-sm tracking-wide uppercase">Panduan Pembuatan RPS Berbasis OBE</h3>
                            </div>
                            <button type="button" @click="openGuide = false" class="text-white/80 hover:text-white transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>

                        <!-- Modal Body -->
                        <div class="p-6 space-y-4 text-xs text-slate-600 bg-white max-h-[75vh] overflow-y-auto">
                            <p class="leading-relaxed text-slate-500">
                                Rencana Pembelajaran Semester (RPS) disusun untuk merancang seluruh rangkaian perkuliahan selama satu semester guna mencapai target Outcome-Based Education (OBE). Ikuti panduan pengisian dokumen RPS di bawah ini:
                            </p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <!-- Langkah 1 -->
                                <div class="flex gap-3 p-3.5 bg-slate-50 rounded-xl border border-slate-100">
                                    <div class="flex-shrink-0 w-6 h-6 rounded-full bg-[#BE975C] text-white font-black flex items-center justify-center text-[10px] shadow-sm">1</div>
                                    <div>
                                        <h4 class="font-bold text-slate-800 text-xs mb-1">Informasi Dasar &amp; Pustaka</h4>
                                        <p class="leading-relaxed text-slate-500">Pilih <strong class="text-slate-700">Mata Kuliah</strong>, tentukan <strong class="text-slate-700">Dosen Koordinator</strong> serta tim <strong class="text-slate-700">Dosen Pengampu</strong>. Isi deskripsi singkat perkuliahan dan tambahkan pustaka acuan utama.</p>
                                    </div>
                                </div>
                                <!-- Langkah 2 -->
                                <div class="flex gap-3 p-3.5 bg-slate-50 rounded-xl border border-slate-100">
                                    <div class="flex-shrink-0 w-6 h-6 rounded-full bg-[#BE975C] text-white font-black flex items-center justify-center text-[10px] shadow-sm">2</div>
                                    <div>
                                        <h4 class="font-bold text-slate-800 text-xs mb-1">Rencana Kegiatan Mingguan</h4>
                                        <p class="leading-relaxed text-slate-500">Tentukan materi pokok, metode pengajaran, dan pengalaman mahasiswa untuk <strong class="text-slate-700">Pertemuan 1 s.d. 16</strong>. Hubungkan setiap pertemuan dengan indikator evaluasi <strong class="text-slate-700">Sub-CPMK</strong>.</p>
                                    </div>
                                </div>
                                <!-- Langkah 3 -->
                                <div class="flex gap-3 p-3.5 bg-slate-50 rounded-xl border border-slate-100">
                                    <div class="flex-shrink-0 w-6 h-6 rounded-full bg-[#BE975C] text-white font-black flex items-center justify-center text-[10px] shadow-sm">3</div>
                                    <div>
                                        <h4 class="font-bold text-slate-800 text-xs mb-1">Penyusunan Tugas &amp; Evaluasi</h4>
                                        <p class="leading-relaxed text-slate-500">Apabila mata kuliah mensyaratkan tugas terstruktur (Rencana Tugas), isikan detail instruksi tugas, indikator penilaian, serta tentukan pada pertemuan keberapa tugas dikerjakan.</p>
                                    </div>
                                </div>
                                <!-- Langkah 4 -->
                                <div class="flex gap-3 p-3.5 bg-slate-50 rounded-xl border border-slate-100">
                                    <div class="flex-shrink-0 w-6 h-6 rounded-full bg-[#BE975C] text-white font-black flex items-center justify-center text-[10px] shadow-sm">4</div>
                                    <div>
                                        <h4 class="font-bold text-slate-800 text-xs mb-1">Bobot Metode Penilaian</h4>
                                        <p class="leading-relaxed text-slate-500">Sistem akan memvalidasi apakah akumulasi persentase penilaian mingguan (UTS, UAS, Tugas, Kehadiran, dll) sudah sesuai dengan batas bobot kurikulum mata kuliah (total 100%).</p>
                                    </div>
                                </div>
                            </div>
                            <div class="p-3.5 bg-amber-50 rounded-xl border border-amber-200 text-amber-900 text-[11px] leading-relaxed">
                                <div class="font-bold flex items-center gap-1.5 mb-1 text-amber-800">
                                    <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                    </svg>
                                    <span>Ketentuan Tambahan &amp; Tips:</span>
                                </div>
                                <ul class="list-disc list-inside space-y-0.5 text-amber-800">
                                    <li>Kolom berlabel tanda bintang (<span class="text-rose-500 font-bold">*</span>) wajib diisi lengkap sebelum menyimpan RPS.</li>
                                    <li>Pertemuan ke-8 secara baku dialokasikan untuk UTS, dan Pertemuan ke-16 dialokasikan untuk UAS.</li>
                                    <li>Gunakan tombol <span class="font-bold">Isi Template Dummy</span> untuk mengisi contoh data secara instan demi mempermudah pemahaman format pengisian.</li>
                                </ul>
                            </div>
                        </div>

                        <!-- Modal Footer -->
                        <div class="bg-slate-50 px-6 py-4 flex justify-end border-t border-slate-100 rounded-b-2xl">
                            <button type="button" @click="openGuide = false" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs uppercase tracking-widest rounded-xl transition duration-150">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-2xl border border-slate-100">
                <div class="p-4 sm:p-6 bg-white border-b border-gray-200">

                    <!-- Notification Alerts -->
                    @if (session()->has('message'))
                        <div class="mb-4 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm font-semibold flex items-center justify-between shadow-sm">
                            <div class="flex items-center gap-2">
                                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ session('message') }}</span>
                            </div>
                        </div>
                    @endif

                    @if (session()->has('error'))
                        <div class="mb-4 p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-sm font-semibold flex items-center justify-between shadow-sm">
                            <div class="flex items-center gap-2">
                                <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>{{ session('error') }}</span>
                            </div>
                        </div>
                    @endif

                    @if($rpsId)
                        @php
                            $currentRpsModel = \App\Models\Rps::find($rpsId);
                        @endphp
                        @if($currentRpsModel && ($currentRpsModel->status_konfirmasi === 'Ditolak' || $currentRpsModel->status_konfirmasi === 'Sudah Direvisi'))
                            <div class="mb-5 p-4 rounded-xl border {{ $currentRpsModel->status_konfirmasi === 'Ditolak' ? 'bg-rose-50 border-rose-200 text-rose-900' : 'bg-indigo-50 border-indigo-200 text-indigo-900' }} shadow-xs">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-start gap-3">
                                        <div class="p-2 rounded-lg {{ $currentRpsModel->status_konfirmasi === 'Ditolak' ? 'bg-rose-100 text-rose-700' : 'bg-indigo-100 text-indigo-700' }} mt-0.5">
                                            @if($currentRpsModel->status_konfirmasi === 'Ditolak')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            @else
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            @endif
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <h4 class="font-bold text-sm">
                                                    @if($currentRpsModel->status_konfirmasi === 'Ditolak')
                                                        RPS Ini Perlu Perbaikan (Revisi ke-{{ $currentRpsModel->jumlah_revisi > 0 ? $currentRpsModel->jumlah_revisi : 1 }})
                                                    @else
                                                        RPS Telah Direvisi (Menunggu Peninjauan Kaprodi/Dekan)
                                                    @endif
                                                </h4>
                                                <span class="px-2 py-0.5 text-[10px] font-bold rounded-md uppercase tracking-wider {{ $currentRpsModel->status_konfirmasi === 'Ditolak' ? 'bg-rose-200 text-rose-800' : 'bg-indigo-200 text-indigo-800' }}">
                                                    {{ $currentRpsModel->status_konfirmasi }}
                                                </span>
                                            </div>

                                            @if($currentRpsModel->latest_catatan_revisi)
                                                <div class="mt-1.5 text-xs italic bg-white/80 p-2.5 rounded-lg border border-slate-200/60 text-slate-800">
                                                    <strong>Catatan Revisi dari Kaprodi/Dekan:</strong> "{{ $currentRpsModel->latest_catatan_revisi }}"
                                                </div>
                                            @endif

                                            <p class="text-xs mt-1.5 text-slate-600">
                                                @if($currentRpsModel->status_konfirmasi === 'Ditolak')
                                                    Silakan lakukan perbaikan pada komponen RPS yang diminta, kemudian simpan perubahan atau tekan tombol <strong>Tandai & Ajukan Ulang</strong> di sebelah kanan.
                                                @else
                                                    Perbaikan RPS telah disimpan dan siap ditinjau ulang oleh Kaprodi / Dekan.
                                                @endif
                                            </p>
                                        </div>
                                    </div>

                                    @if($currentRpsModel->status_konfirmasi === 'Ditolak')
                                        <button type="button" wire:click="submitRevision" wire:loading.attr="disabled" class="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-xs transition-all cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                            Tandai & Ajukan Ulang
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endif
                    @endif



                    <!-- Modal Dialog: Panduan Kerja Fitur AI & Excel -->
                    @if($showGuideModal)
                        <div class="fixed inset-0 z-50 overflow-y-auto">
                            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" wire:click="closeGuideModal"></div>
                            <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                                <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-3xl border border-slate-200">
                                    <!-- Modal Header -->
                                    <div class="bg-gradient-to-r from-[#2C395B] to-[#3d4f7c] px-6 py-4 text-white flex items-center justify-between">
                                        <div class="flex items-center gap-2.5">
                                            <span class="p-1.5 bg-[#BE975C]/20 rounded-xl text-[#BE975C] border border-[#BE975C]/30">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                            </span>
                                            <div>
                                                <h3 class="font-extrabold text-sm tracking-wide uppercase">Panduan Kerja: Bantu Isi RPS dengan AI & Excel (.xlsx)</h3>
                                                <p class="text-[11px] text-slate-300 font-normal">Alur langkah mudah mengisi Rencana Pertemuan 1-16 secara otomatis</p>
                                            </div>
                                        </div>
                                        <button type="button" wire:click="closeGuideModal" class="text-white/80 hover:text-white transition">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>

                                    <!-- Modal Body -->
                                    <div class="p-6 space-y-4 bg-slate-50 max-h-[75vh] overflow-y-auto custom-scrollbar">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <!-- Step 1 -->
                                            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex gap-3">
                                                <div class="w-8 h-8 rounded-lg bg-[#2C395B] text-white shrink-0 flex items-center justify-center font-extrabold text-sm shadow">
                                                    1
                                                </div>
                                                <div>
                                                    <h4 class="font-bold text-xs text-slate-800 uppercase tracking-wide">Pilih Informasi Dasar MK</h4>
                                                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                                        Pilih <strong>Mata Kuliah</strong>, Dosen Koordinator, Pengampu, Tanggal Mulai Perkuliahan, serta Bahan Kajian & Sub-CPMK pada form terlebih dahulu.
                                                    </p>
                                                </div>
                                            </div>

                                            <!-- Step 2 -->
                                            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex gap-3">
                                                <div class="w-8 h-8 rounded-lg bg-[#BE975C] text-white shrink-0 flex items-center justify-center font-extrabold text-sm shadow">
                                                    2
                                                </div>
                                                <div>
                                                    <h4 class="font-bold text-xs text-slate-800 uppercase tracking-wide">Salin Prompt AI Gemini</h4>
                                                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                                        Klik tombol <strong class="text-[#BE975C]">Generate Prompt AI</strong>, lalu salin prompt yang dibuat otomatis sesuai target kurikulum OBE.
                                                    </p>
                                                </div>
                                            </div>

                                            <!-- Step 3 -->
                                            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex gap-3">
                                                <div class="w-8 h-8 rounded-lg bg-indigo-600 text-white shrink-0 flex items-center justify-center font-extrabold text-sm shadow">
                                                    3
                                                </div>
                                                <div>
                                                    <h4 class="font-bold text-xs text-slate-800 uppercase tracking-wide">Jalankan di Gemini / AI</h4>
                                                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                                        Buka <a href="https://gemini.google.com" target="_blank" class="text-indigo-600 font-bold underline">Gemini Chat</a>, paste prompt, dan jalankan. AI akan menghasilkan 1 Tabel Rencana Pembelajaran 16 Pertemuan.
                                                    </p>
                                                </div>
                                            </div>

                                            <!-- Step 4 -->
                                            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex gap-3">
                                                <div class="w-8 h-8 rounded-lg bg-emerald-600 text-white shrink-0 flex items-center justify-center font-extrabold text-sm shadow">
                                                    4
                                                </div>
                                                <div>
                                                    <h4 class="font-bold text-xs text-slate-800 uppercase tracking-wide">Unduh Template Excel</h4>
                                                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                                        Klik tombol <strong class="text-emerald-700">Template Excel (.xlsx)</strong>. Salin tabel dari Gemini, lalu paste ke dalam file Excel.
                                                    </p>
                                                </div>
                                            </div>

                                            <!-- Step 5 -->
                                            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex gap-3">
                                                <div class="w-8 h-8 rounded-lg bg-teal-600 text-white shrink-0 flex items-center justify-center font-extrabold text-sm shadow">
                                                    5
                                                </div>
                                                <div>
                                                    <h4 class="font-bold text-xs text-slate-800 uppercase tracking-wide">Unggah File Excel</h4>
                                                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                                        Klik <strong class="text-teal-700">Import Excel (.xlsx)</strong> dan pilih file Excel yang sudah terisi. Sistem akan membaca dan mengisi form secara otomatis.
                                                    </p>
                                                </div>
                                            </div>

                                            <!-- Step 6 -->
                                            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex gap-3">
                                                <div class="w-8 h-8 rounded-lg bg-blue-600 text-white shrink-0 flex items-center justify-center font-extrabold text-sm shadow">
                                                    6
                                                </div>
                                                <div>
                                                    <h4 class="font-bold text-xs text-slate-800 uppercase tracking-wide">Simpan Form RPS</h4>
                                                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                                        Periksa kembali seluruh isian Rencana Pertemuan 1-16 pada form, lalu klik tombol <strong>Simpan RPS</strong> di bagian bawah.
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Modal Footer -->
                                    <div class="bg-white px-6 py-4 flex items-center justify-between border-t border-slate-200 rounded-b-2xl">
                                        <span class="text-xs text-slate-500 flex items-center gap-1">
                                            <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            Fitur cepat untuk pengisian RPS presisi dan efisien
                                        </span>
                                        <button type="button" wire:click="closeGuideModal" class="px-4 py-2 bg-[#2C395B] hover:bg-[#1e273e] text-white font-bold text-xs uppercase tracking-wider rounded-xl transition duration-150 shadow-sm">
                                            Tutup Panduan
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Modal Dialog: Prompt AI Gemini -->
                    @if($showPromptModal)
                        <div class="fixed inset-0 z-50 overflow-y-auto" x-data="{ copied: false }">
                            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" wire:click="closePromptModal"></div>
                            <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                                <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-3xl border border-slate-200">
                                    <!-- Modal Header -->
                                    <div class="bg-gradient-to-r from-[#2C395B] to-[#3d4f7c] px-6 py-4 text-white flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <span class="p-1 bg-[#BE975C]/20 rounded-lg text-[#BE975C]">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                            </span>
                                            <h3 class="font-extrabold text-sm tracking-wide uppercase">Prompt AI Gemini (Siap Disalin)</h3>
                                        </div>
                                        <button type="button" wire:click="closePromptModal" class="text-white/80 hover:text-white transition">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>

                                    <!-- Modal Body -->
                                    <div class="p-6 space-y-4 bg-slate-50">
                                        <p class="text-xs text-slate-600 leading-relaxed">
                                            Petunjuk: Klik tombol <strong class="text-slate-800">Salin Prompt ke Clipboard</strong> di bawah, buka <a href="https://gemini.google.com" target="_blank" class="text-indigo-600 underline font-bold">Gemini Chat (gemini.google.com)</a>, lalu <strong>Paste (Ctrl+V)</strong>. Gemini akan membuatkan tabel Rencana 16 Pertemuan yang sesuai secara presisi.
                                        </p>

                                        <div class="relative">
                                            <textarea readonly rows="12" id="geminiPromptTextarea"
                                                      class="w-full rounded-xl border-slate-300 bg-white font-mono text-xs text-slate-800 shadow-inner p-4 focus:ring-indigo-500 focus:border-indigo-500 custom-scrollbar">{{ $generatedPrompt }}</textarea>
                                        </div>
                                    </div>

                                    <!-- Modal Footer -->
                                    <div class="bg-white px-6 py-4 flex items-center justify-between border-t border-slate-200 rounded-b-2xl">
                                        <span class="text-xs text-slate-500">Hasil tabel dari Gemini &rarr; Copy ke Excel (.xlsx) &rarr; Import ke Sistem</span>
                                        <div class="flex items-center gap-2">
                                            <button type="button" @click="
                                                navigator.clipboard.writeText(document.getElementById('geminiPromptTextarea').value);
                                                copied = true;
                                                setTimeout(() => copied = false, 2500);
                                            " class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#BE975C] hover:bg-[#a67c43] text-white font-bold text-xs uppercase tracking-wider rounded-xl transition duration-150 shadow-sm">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                                <span x-text="copied ? 'Tersalin ke Clipboard!' : 'Salin Prompt ke Clipboard'"></span>
                                            </button>
                                            <button type="button" wire:click="closePromptModal" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold text-xs uppercase tracking-wider rounded-xl transition duration-150">
                                                Tutup
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

    <form wire:submit.prevent="save" class="space-y-3"
          x-data="{
              activeSection: {{ $errors->hasAny(['kode_mk', 'koordinator_id', 'tahun_ajaran']) ? 1 : ($errors->has('total_bobot') ? 2 : 1) }},
              activeModalIndex: null,
              localRefs: [],
              get activeSubCpmk() {
                  if (this.activeModalIndex === null) return null;
                  let plan = $wire.weeklyPlans[this.activeModalIndex];
                  if (!plan || !plan.sub_cpmk) return null;
                  let list = Array.isArray(plan.sub_cpmk) ? plan.sub_cpmk : [plan.sub_cpmk];
                  let found = list.find(s => s && String(s).trim() !== '');
                  return found || null;
              },
              get activeMateriPembelajaran() {
                  if (this.activeModalIndex === null || !this.activeSubCpmk) return '';
                  let plan = $wire.weeklyPlans[this.activeModalIndex];
                  if (!plan || !plan.sub_cpmk) return '';
                  let list = Array.isArray(plan.sub_cpmk) ? plan.sub_cpmk : [plan.sub_cpmk];
                  let validSubs = list.filter(s => s && String(s).trim() !== '');
                  if (validSubs.length === 0) return '';
                  return validSubs.map(sub => {
                      let mat = $wire.subCpmkMaterialsMap[sub];
                      return mat ? `<div class='mb-1'><strong class='font-bold text-amber-900'>${sub}:</strong> ${mat}</div>` : `<div class='mb-1 text-slate-400 italic'>${sub}: Materi pembelajaran belum diatur.</div>`;
                  }).join('');
              }
          }">

        {{-- ============================================================ --}}
        {{-- SECTION 1: Informasi Dasar --}}
        {{-- ============================================================ --}}
        <div class="rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
            <button type="button" @click="activeSection = (activeSection == 1 ? 0 : 1)"
                    class="w-full flex items-center justify-between px-5 py-4 transition-all duration-200"
                    :class="activeSection == 1 ? 'bg-indigo-600 text-white' : 'bg-white text-slate-700 hover:bg-slate-50'">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center font-black text-sm flex-shrink-0"
                         :class="activeSection == 1 ? 'bg-white/20 text-white' : 'bg-indigo-100 text-indigo-600'">1</div>
                    <div class="text-left">
                        <div class="font-black text-sm uppercase tracking-wider">Informasi Dasar</div>
                        <div class="text-[10px] font-medium mt-0.5" :class="activeSection == 1 ? 'text-indigo-200' : 'text-slate-400'">Mata kuliah, dosen, tahun ajaran, deskripsi &amp; pustaka</div>
                    </div>
                </div>
                <svg class="w-5 h-5 transition-transform duration-300 flex-shrink-0" :class="activeSection == 1 ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>

            <div x-show="activeSection == 1"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="border-t border-slate-100 bg-white p-6 space-y-6">

                {{-- Row 1: MK, Koordinator, Tahun --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    {{-- Mata Kuliah --}}
                    <div class="space-y-1.5 relative" x-data="{ open: false }">
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Mata Kuliah <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <input type="text"
                                   wire:model.live.debounce.300ms="searchMk"
                                   @focus="open = true"
                                   @click.away="open = false"
                                   class="w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm pl-10 text-sm"
                                   placeholder="Cari kode atau nama MK...">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253"></path></svg>
                            </div>
                        </div>
                        <div x-show="open && $wire.searchMk.length > 0" class="absolute z-50 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-60 overflow-y-auto custom-scrollbar">
                            @forelse($mataKuliahs as $mk)
                                <button type="button" wire:mousedown="selectMk('{{ $mk->kode_mk }}', '{{ $mk->nama_mk }}')" @click="open = false"
                                        class="w-full text-left px-4 py-2.5 hover:bg-indigo-50 transition-colors border-b border-slate-50 last:border-0">
                                    <div class="font-bold text-slate-800 text-xs">{{ $mk->kode_mk }}</div>
                                    <div class="text-[10px] text-slate-500 mt-0.5">{{ $mk->nama_mk }}</div>
                                </button>
                            @empty
                                <div class="px-4 py-3 text-xs text-slate-400 italic">Mata kuliah tidak ditemukan.</div>
                            @endforelse
                        </div>
                        @error('kode_mk') <span class="text-rose-500 text-xs mt-1 flex items-center gap-1"><svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>{{ $message }}</span> @enderror
                    </div>

                    {{-- Dosen Koordinator --}}
                    <div class="space-y-1.5 relative" x-data="{ open: false }">
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Dosen Koordinator <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <input type="text"
                                   wire:model.live.debounce.300ms="searchKoordinator"
                                   @focus="open = true"
                                   @click.away="open = false"
                                   class="w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm pl-10 text-sm"
                                   placeholder="Ketik nama dosen...">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                            </div>
                        </div>
                        <div x-show="open && $wire.searchKoordinator.length > 0" class="absolute z-50 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-60 overflow-y-auto custom-scrollbar">
                            @forelse($dosens as $dosen)
                                <button type="button" wire:mousedown="selectKoordinator({{ $dosen->id }}, '{{ $dosen->name }}')" @click="open = false"
                                        class="w-full text-left px-4 py-2.5 hover:bg-indigo-50 transition-colors border-b border-slate-50 last:border-0">
                                    <div class="font-bold text-slate-800 text-xs">{{ $dosen->name }}</div>
                                </button>
                            @empty
                                <div class="px-4 py-3 text-xs text-slate-400 italic">Dosen tidak ditemukan.</div>
                            @endforelse
                        </div>
                        @error('koordinator_id') <span class="text-rose-500 text-xs mt-1 flex items-center gap-1"><svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>{{ $message }}</span> @enderror
                    </div>

                    {{-- Tahun Ajaran --}}
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Tahun Ajaran <span class="text-rose-500">*</span></label>
                        <select wire:model="tahun_ajaran" class="w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm">
                            <option value="2024/2025">2024/2025</option>
                            <option value="2025/2026">2025/2026</option>
                            <option value="2026/2027">2026/2027</option>
                            <option value="2027/2028">2027/2028</option>
                        </select>
                        @error('tahun_ajaran') <span class="text-rose-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- Deskripsi --}}
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Deskripsi Mata Kuliah</label>
                    <textarea wire:model="deskripsi" rows="3" class="w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" placeholder="Deskripsikan tujuan, cakupan, dan relevansi mata kuliah ini..."></textarea>
                </div>

                {{-- Row: Bahan Kajian + Pustaka --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2" x-data="{ isManual: @entangle('is_manual_bahan_kajian') }">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Uraian Bahan Kajian</label>
                            <label class="flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer">
                                <input type="checkbox" x-model="isManual" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 size-3.5">
                                <span class="font-bold">Isi Manual</span>
                            </label>
                        </div>
                        
                        <!-- Editor Mode (CKEditor) -->
                        <div x-show="isManual" wire:ignore class="w-full">
                            <div x-data="{ value: @entangle('manual_bahan_kajian') }"
                                 x-init="
                                     ClassicEditor.create($refs.manualBkBEditor, {
                                         toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'insertTable', 'undo', 'redo']
                                     }).then(editor => {
 editor.setData(value || '');
 editor.model.document.on('change:data', () => {
                                             value = editor.getData();
                                         });
                                         $watch('value', val => {
                                             if (editor.getData() !== val) {
                                                 editor.setData(val || '');
                                             }
                                         });
                                     }).catch(error => {
                                         console.error(error);
                                     });
                                 "
                                 class="w-full">
                                <textarea x-ref="manualBkBEditor" id="manual-bahan-kajian-textarea" class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                            </div>
                        </div>

                        <!-- Automatic List Mode -->
                        <div x-show="!isManual">
                            <div class="space-y-2 p-3 bg-slate-50 rounded-xl border border-slate-200 min-h-[80px]">
                                @forelse($bahan_kajian as $index => $bk)
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs text-slate-400 font-bold w-5 flex-shrink-0">{{ $index + 1 }}.</span>
                                        <input type="text" wire:model="bahan_kajian.{{ $index }}" class="flex-1 rounded-lg border-slate-200 bg-slate-100 text-slate-500 cursor-not-allowed shadow-sm text-sm focus:outline-none focus:ring-0" readonly placeholder="Materi pembelajaran belum didefinisikan...">
                                    </div>
                                @empty
                                    <div class="text-xs text-slate-400 italic p-3 text-center">
                                        Bahan kajian terisi otomatis dari materi pembelajaran Sub-CPMK mata kuliah yang dipilih.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Pustaka Utama</label>
                            <button type="button" wire:click="addPustaka" class="flex items-center gap-1 text-[10px] bg-indigo-50 border border-indigo-200 text-indigo-700 px-2.5 py-1 rounded-full font-black hover:bg-indigo-100 transition-all">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg> Tambah Pustaka
                            </button>
                        </div>
                        <div class="space-y-2.5 p-3 bg-slate-50 rounded-xl border border-slate-200 min-h-[80px]">
                            @foreach($pustaka as $index => $p)
                                <div class="p-3 bg-white rounded-xl border border-slate-200 shadow-sm space-y-2">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs text-slate-400 font-bold w-5 flex-shrink-0">{{ $index + 1 }}.</span>
                                        <input type="text" wire:model.live.debounce.300ms="pustaka.{{ $index }}.text" class="flex-1 rounded-lg border-slate-200 shadow-sm text-sm focus:border-indigo-400" placeholder="Penulis, Judul Buku/Jurnal, Tahun...">
                                        <button type="button" wire:click="removePustaka({{ $index }})" class="text-rose-400 hover:text-rose-600 flex-shrink-0 p-1" title="Hapus Pustaka">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        </button>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-4 pl-7">
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                            <input type="checkbox" wire:model="pustaka.{{ $index }}.is_penelitian" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 size-3.5">
                                            <span class="font-bold text-[10px] text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200">Hasil Penelitian</span>
                                        </label>
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                            <input type="checkbox" wire:model="pustaka.{{ $index }}.is_pkm" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 size-3.5">
                                            <span class="font-bold text-[10px] text-blue-800 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-200">Hasil PkM</span>
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Row: Dosen Pengampu + Prasyarat --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Dosen Pengampu Tim</label>
                        <div class="relative" x-data="{ open: false }">
                            <div class="flex gap-2">
                                <div class="relative flex-1">
                                    <input type="text" wire:model.live.debounce.300ms="searchDosenPengampu"
                                           @focus="open = true" @click.away="open = false"
                                           @keydown.enter.prevent="$wire.addManualPengampu(); open = false;"
                                           class="w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm pl-10 text-sm"
                                           placeholder="Cari dosen terdaftar atau ketik nama manual...">
                                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                        <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197"></path></svg>
                                    </div>
                                    <div x-show="open && $wire.searchDosenPengampu.length > 0" class="absolute z-50 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-56 overflow-y-auto custom-scrollbar">
                                        @forelse($dosensPengampu as $d)
                                            <button type="button" wire:mousedown="addPengampu({{ $d->id }}, '{{ $d->name }}')" @click="open = false"
                                                    class="w-full text-left px-4 py-2.5 hover:bg-indigo-50 transition-colors border-b border-slate-50 last:border-0 text-sm font-semibold flex items-center justify-between">
                                                <span>{{ $d->name }}</span>
                                                <span class="text-[10px] text-slate-400 font-normal">Dosen Terdaftar</span>
                                            </button>
                                        @empty
                                            <div class="px-4 py-2 text-xs text-slate-400 italic border-b border-slate-50">Dosen terdaftar tidak ditemukan.</div>
                                        @endforelse

                                        <button type="button" wire:mousedown="addManualPengampu()" @click="open = false"
                                                class="w-full text-left px-4 py-2.5 bg-indigo-50/70 hover:bg-indigo-100 text-indigo-700 transition-colors text-sm font-bold flex items-center gap-2 border-t border-slate-100">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                            <span>Tambah "{{ $searchDosenPengampu }}" secara manual</span>
                                        </button>
                                    </div>
                                </div>
                                @if(trim($searchDosenPengampu) !== '')
                                    <button type="button" wire:click="addManualPengampu"
                                            class="bg-indigo-600 hover:bg-indigo-700 text-white px-3.5 py-2 rounded-xl text-xs font-bold transition-colors shrink-0 flex items-center gap-1 shadow-sm">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                        Tambah Manual
                                    </button>
                                @endif
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-1.5 min-h-[28px]">
                            @foreach($this->selectedPengampuItems as $sp)
                                <div class="flex items-center gap-1.5 bg-indigo-50 px-3 py-1 rounded-full border border-indigo-200 text-xs font-bold text-indigo-700">
                                    <span>{{ $sp['name'] }}</span>
                                    @if($sp['is_manual'])
                                        <span class="text-[9px] bg-indigo-200 text-indigo-800 px-1.5 py-0.2 rounded-full font-medium">Manual</span>
                                    @endif
                                    <button type="button" wire:click="removePengampu('{{ $sp['id'] }}')" class="text-indigo-400 hover:text-rose-500 transition-colors">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-2 relative" x-data="{ open: false }">
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Mata Kuliah Prasyarat <span class="text-slate-400 font-normal normal-case">(opsional)</span></label>
                        <div class="relative">
                            <input type="text" wire:model.live.debounce.300ms="searchPrasyarat"
                                   @focus="open = true" @click.away="open = false"
                                   class="w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm pl-10 text-sm"
                                   placeholder="Cari mata kuliah prasyarat...">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 9l3 3m0 0l-3 3m3-3H8m13 0a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </div>
                        </div>
                        <div x-show="open && $wire.searchPrasyarat.length > 0" class="absolute z-50 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-60 overflow-y-auto custom-scrollbar">
                            <button type="button" wire:mousedown="selectPrasyarat(null, '')" @click="open = false"
                                    class="w-full text-left px-4 py-2 hover:bg-rose-50 text-rose-600 transition-colors border-b border-slate-50 font-bold text-[10px] uppercase">
                                ✕ Hapus Prasyarat
                            </button>
                            @forelse($prasyaratMks as $mk)
                                <button type="button" wire:mousedown="selectPrasyarat('{{ $mk->kode_mk }}', '{{ $mk->nama_mk }}')" @click="open = false"
                                        class="w-full text-left px-4 py-2.5 hover:bg-indigo-50 transition-colors border-b border-slate-50 last:border-0">
                                    <div class="font-bold text-slate-800 text-xs">{{ $mk->kode_mk }}</div>
                                    <div class="text-[10px] text-slate-500 mt-0.5">{{ $mk->nama_mk }}</div>
                                </button>
                            @empty
                                <div class="px-4 py-3 text-xs text-slate-400 italic">Mata kuliah tidak ditemukan.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Subsection: Pengaturan Jadwal & Waktu Perkuliahan --}}
                <div class="p-4 bg-slate-50/70 rounded-2xl border border-slate-200/80 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-200/80 pb-3">
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center flex-shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Pengaturan Jadwal &amp; Waktu Perkuliahan</h4>
                                <p class="text-[10px] text-slate-500">Tentukan tanggal mulai, jumlah kelas, serta jam &amp; ruangan masing-masing kelas</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                        {{-- Tanggal Mulai --}}
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Tanggal Mulai Perkuliahan <span class="text-rose-500">*</span></label>
                            <input type="date" wire:model.live="startDate" class="w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm py-2 px-3">
                        </div>

                        {{-- Jumlah Kelas --}}
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Jumlah Kelas <span class="text-rose-500">*</span></label>
                            <select wire:model.live="classCount" class="w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm py-2 px-3">
                                @for($c = 1; $c <= 20; $c++)
                                    <option value="{{ $c }}">{{ $c }} Kelas</option>
                                @endfor
                            </select>
                        </div>
                    </div>

                    {{-- Class Schedule Inputs --}}
                    <div class="space-y-2 pt-1">
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Rincian Waktu &amp; Ruangan per Kelas</label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            @for($j = 0; $j < $classCount; $j++)
                                <div class="p-3 bg-white rounded-xl border border-slate-200 shadow-sm flex flex-col gap-2">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-xs font-black text-indigo-700 bg-indigo-50 border border-indigo-200 px-2 py-0.5 rounded-md">Kelas</span>
                                            <input type="text" wire:model.live.debounce.300ms="classSchedules.{{ $j }}.name"
                                                   class="w-12 text-center text-xs font-black bg-slate-50 border border-slate-300 rounded-lg p-1 text-indigo-700 focus:ring-indigo-500"
                                                   placeholder="A">
                                        </div>
                                        <div class="flex items-center gap-1">
                                            <label class="text-[10px] font-bold text-slate-500 uppercase">Offset</label>
                                            <select wire:model.live="classSchedules.{{ $j }}.day_offset"
                                                    class="text-xs bg-slate-50 text-slate-700 border border-slate-300 rounded-lg py-1 px-2 focus:ring-indigo-500">
                                                <option value="0">+0 hari</option>
                                                <option value="1">+1 hari</option>
                                                <option value="2">+2 hari</option>
                                                <option value="3">+3 hari</option>
                                                <option value="4">+4 hari</option>
                                                <option value="5">+5 hari</option>
                                                <option value="6">+6 hari</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                                        <div class="flex items-center gap-1.5">
                                            <input type="time" wire:model.live.debounce.300ms="classSchedules.{{ $j }}.start_time"
                                                   class="w-full text-xs bg-slate-50 text-slate-700 border border-slate-300 rounded-lg py-1 px-2 focus:ring-indigo-500">
                                            <span class="text-slate-400 text-xs font-bold">&ndash;</span>
                                            <input type="time" wire:model.live.debounce.300ms="classSchedules.{{ $j }}.end_time"
                                                   class="w-full text-xs bg-slate-50 text-slate-700 border border-slate-300 rounded-lg py-1 px-2 focus:ring-indigo-500">
                                        </div>
                                        <div>
                                            <input type="text" wire:model.live.debounce.300ms="classSchedules.{{ $j }}.ruang"
                                                   class="w-full text-xs bg-slate-50 text-slate-700 border border-slate-300 rounded-lg py-1 px-2 focus:ring-indigo-500"
                                                   placeholder="Ruang (misal: R.101)">
                                        </div>
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>
                </div>

                {{-- Go Next --}}
                <div class="flex justify-end pt-2">
                    <button type="button" @click="activeSection = 2" class="flex items-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 text-white font-bold text-xs uppercase tracking-widest hover:bg-indigo-700 transition-all shadow-lg shadow-indigo-200">
                        Lanjut ke Rancangan Perkuliahan
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- SECTION 2: Rancangan Perkuliahan --}}
        {{-- ============================================================ --}}
        <div class="rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
            <button type="button" @click="activeSection = (activeSection == 2 ? 0 : 2)"
                    class="w-full flex items-center justify-between px-5 py-4 transition-all duration-200"
                    :class="activeSection == 2 ? 'bg-indigo-600 text-white' : 'bg-white text-slate-700 hover:bg-slate-50'">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center font-black text-sm flex-shrink-0"
                         :class="activeSection == 2 ? 'bg-white/20 text-white' : 'bg-indigo-100 text-indigo-600'">2</div>
                    <div class="text-left">
                        <div class="font-black text-sm uppercase tracking-wider">Rancangan Perkuliahan</div>
                        <div class="text-[10px] font-medium mt-0.5" :class="activeSection == 2 ? 'text-indigo-200' : 'text-slate-400'">Jadwal mingguan, sub-CPMK, metode &amp; bobot penilaian</div>
                    </div>
                </div>
                <svg class="w-5 h-5 transition-transform duration-300 flex-shrink-0" :class="activeSection == 2 ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>

            <div x-show="activeSection == 2"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="border-t border-slate-100 bg-white p-6 space-y-4">

                {{-- Generator Controls --}}
                <div class="bg-slate-900 rounded-2xl text-white shadow-xl border border-slate-800 p-4 sm:p-5 space-y-4">
                    {{-- Header Row --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-800 pb-3.5">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-indigo-600/30 border border-indigo-500/40 flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </div>
                            <div>
                                <h4 class="text-xs font-extrabold uppercase tracking-widest text-indigo-400">Generator Jadwal Mingguan</h4>
                                <p class="text-xs text-slate-400 mt-0.5">Pilih metode pengisian 16 minggu perkuliahan (Sistem Internal atau via AI &amp; Excel)</p>
                            </div>
                        </div>
                        <!-- Button 0: Panduan Kerja (Modal Popup) -->
                        <button type="button" wire:click="openGuideModal"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-500/20 hover:bg-indigo-500/30 text-indigo-200 border border-indigo-400/30 font-bold text-xs rounded-xl transition-all active:scale-95 shrink-0 self-start sm:self-auto">
                            <svg class="w-4 h-4 text-indigo-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Panduan AI &amp; Excel</span>
                        </button>
                    </div>

                    {{-- 2 Sub-panels Grid --}}
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3.5">
                        {{-- Sub-panel 1: Generator Sistem --}}
                        <div class="lg:col-span-5 bg-slate-800/50 border border-slate-700/60 rounded-xl p-3.5 flex flex-col justify-between gap-3">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-300 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    Generator Sistem
                                </span>
                                <span class="text-[10px] text-slate-400 font-medium">Bawaan SIMPOBE</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                {{-- Generator Manual Button --}}
                                <button type="button" wire:click="generateManual"
                                        class="inline-flex items-center justify-center gap-1.5 bg-slate-900 hover:bg-slate-700/80 border border-slate-700 text-white px-3 py-2 rounded-xl font-bold text-xs uppercase tracking-wider transition-all shadow-sm active:scale-95">
                                    <svg class="w-3.5 h-3.5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    <span>Manual</span>
                                </button>

                                {{-- Generator Otomatis Button --}}
                                <button type="button" wire:click="generateOtomatis"
                                        class="inline-flex items-center justify-center gap-1.5 bg-indigo-600 hover:bg-indigo-500 text-white px-3 py-2 rounded-xl font-extrabold text-xs uppercase tracking-wider transition-all shadow-md shadow-indigo-900/50 active:scale-95">
                                    <svg class="w-3.5 h-3.5 text-indigo-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                    <span>Otomatis</span>
                                </button>
                            </div>
                        </div>

                        {{-- Sub-panel 2: Asisten AI & Excel --}}
                        <div class="lg:col-span-7 bg-slate-800/50 border border-slate-700/60 rounded-xl p-3.5 flex flex-col justify-between gap-3">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-400 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                    Asisten AI &amp; Excel (.xlsx)
                                </span>
                                <span class="text-[10px] text-slate-400 font-medium">Auto-Fill via AI Gemini</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                {{-- Button 1: Salin Prompt AI Gemini --}}
                                <button type="button" wire:click="generateGeminiPrompt"
                                        class="inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-[#BE975C] hover:bg-[#a67c43] text-white font-bold text-xs rounded-xl shadow-md transition-all active:scale-95">
                                    <svg class="w-3.5 h-3.5 text-amber-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                    <span>Generate Prompt AI</span>
                                </button>

                                {{-- Button 2: Download Template Excel (.xlsx) --}}
                                <button type="button" wire:click="exportTemplateXlsx"
                                        class="inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-slate-900 hover:bg-slate-700/80 text-white border border-slate-700 font-bold text-xs rounded-xl transition-all active:scale-95">
                                    <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <span>Template Excel</span>
                                </button>

                                {{-- Button 3: Import Excel (.xlsx) --}}
                                <label class="inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-md cursor-pointer transition-all active:scale-95 relative overflow-hidden">
                                    <input type="file" wire:model.live="file_import_rps" accept=".xlsx,.xls" class="hidden">
                                    <svg class="w-3.5 h-3.5 text-emerald-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                    <span wire:loading.remove wire:target="file_import_rps, importRpsXlsx">Import Excel</span>
                                    <span wire:loading wire:target="file_import_rps, importRpsXlsx" class="flex items-center gap-1">
                                        <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                        Membaca...
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    @error('file_import_rps')
                        <div class="p-3 bg-rose-500/20 border border-rose-500/40 text-rose-100 rounded-xl text-xs flex items-center gap-2">
                            <svg class="w-4 h-4 text-rose-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>{{ $message }}</span>
                        </div>
                    @enderror
                </div>

                {{-- Weekly Plan Table --}}
                <div class="mb-2 flex items-center justify-between px-1">
                    <span class="text-[11px] text-slate-500 font-medium">
                        <span class="font-bold text-indigo-700">Tips Geser Isian:</span> Tahan & geser ikon kursor drag <span class="inline-flex items-center px-1.5 py-0.5 bg-slate-200 text-slate-700 font-black rounded border border-slate-300"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 9l-3 3 3 3M9 5l3-3 3 3M15 19l-3 3-3-3M19 9l3 3-3 3M2 12h20M12 2v20"/></svg></span> pada Kolom Aksi untuk memindahkan isian 3 kolom (Sub-CPMK, Pengampu, & Lengkapi) ke minggu lain tanpa mengubah urutan tanggal & minggu.
                    </span>
                </div>
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full border-collapse bg-white text-sm">
                        <thead class="bg-slate-100 text-slate-700 text-xs font-bold uppercase tracking-wider text-center border-b border-slate-200">
                            <tr>
                                <th class="p-3 border-r border-slate-200 w-24">Minggu &amp; Pertemuan Ke</th>
                                <th class="p-3 border-r border-slate-200 w-72">Waktu (Tgl &amp; Jam)</th>
                                <th class="p-3 border-r border-slate-200 bg-indigo-50/70 text-indigo-950">Kemampuan Akhir Tiap Tahapan Belajar (Sub-CPMK)</th>
                                <th class="p-3 border-r border-slate-200 w-52 bg-indigo-50/70 text-indigo-950">Pengampu</th>
                                <th class="p-3 w-36 bg-indigo-50/70 text-indigo-950">Kolom Aksi (Lengkapi)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($weeklyPlans as $index => $plan)
                                <tr wire:key="weekly-plan-row-{{ $index }}"
                                    x-data="{
                                        isDragging: false,
                                        isOver: false,
                                        handleDragStart(e, idx) {
                                            e.dataTransfer.setData('text/plain', String(idx));
                                            e.dataTransfer.effectAllowed = 'move';
                                            this.isDragging = true;
                                        },
                                        handleDragOver(e) {
                                            e.preventDefault();
                                            if (e.dataTransfer) {
                                                e.dataTransfer.dropEffect = 'move';
                                            }
                                            this.isOver = true;
                                        },
                                        handleDragLeave(e) {
                                            this.isOver = false;
                                        },
                                        handleDrop(e, targetIdx) {
                                            e.preventDefault();
                                            this.isOver = false;
                                            let rawFrom = e.dataTransfer.getData('text/plain');
                                            let fromIdx = parseInt(rawFrom);
                                            if (!isNaN(fromIdx) && fromIdx !== targetIdx) {
                                                $wire.reorderWeeklyPlans(fromIdx, targetIdx);
                                            }
                                        }
                                    }"
                                    @dragover="handleDragOver($event)"
                                    @dragleave="handleDragLeave($event)"
                                    @drop="handleDrop($event, {{ $index }})"
                                    :class="{
                                        'opacity-40 bg-indigo-100/70 border-2 border-dashed border-indigo-400': isDragging,
                                        'bg-indigo-100/90 ring-2 ring-indigo-500 z-20': isOver,
                                        'bg-rose-50/30': {{ (($plan['minggu'] ?? 0) == 8 || ($plan['minggu'] ?? 0) == 16) ? 'true' : 'false' }} && !isOver && !isDragging
                                    }"
                                    class="hover:bg-indigo-50/30 transition-all border-b border-slate-100 group">
                                    <td class="p-2.5 border-r border-slate-100">
                                        <div class="flex flex-col gap-1.5 text-center">
                                            <input type="number" wire:model="weeklyPlans.{{ $index }}.minggu" class="w-full p-1.5 border-slate-200 rounded-lg text-xs text-center font-bold bg-white" title="Minggu ke-">
                                            <input type="number" wire:model="weeklyPlans.{{ $index }}.pertemuan" class="w-full p-1.5 border-slate-200 rounded-lg text-xs text-center font-black text-indigo-600 bg-white" title="Pertemuan ke-">
                                        </div>
                                    </td>
                                    <td class="p-2.5 border-r border-slate-100">
                                        <textarea wire:model="weeklyPlans.{{ $index }}.waktu" class="w-full p-2 border-slate-200 rounded-lg text-xs font-mono bg-white" rows="2"></textarea>
                                    </td>

                                    {{-- ── Kolom Sub-CPMK (multi) ── --}}
                                    <td class="p-2.5 border-r border-slate-100">
                                        @php
                                            $subCpmkList  = (array) ($plan['sub_cpmk'] ?? ['']);
                                            $subCpmkMap   = $listSubCpmk->pluck('uraian_sub_cpmk', 'kode_sub_cpmk')->toArray();
                                            $subMateriMap = $listSubCpmk->pluck('materi_pembelajaran', 'kode_sub_cpmk')->toArray();
                                        @endphp
                                        <div class="space-y-1.5">
                                            @foreach($subCpmkList as $subIdx => $subVal)
                                                <div class="flex items-center gap-1">
                                                    <select wire:model="weeklyPlans.{{ $index }}.sub_cpmk.{{ $subIdx }}"
                                                            class="flex-1 p-1.5 border-slate-200 rounded-lg text-xs bg-white min-w-0">
                                                        <option value="">— Pilih Sub-CPMK —</option>
                                                        @foreach($listSubCpmk as $sub)
                                                            <option value="{{ $sub->kode_sub_cpmk }}">{{ $sub->kode_sub_cpmk }}</option>
                                                        @endforeach
                                                    </select>
                                                    @if(count($subCpmkList) > 1)
                                                        <button type="button"
                                                                wire:click="removeSubCpmkFromRow({{ $index }}, {{ $subIdx }})"
                                                                class="flex-shrink-0 p-1 text-rose-400 hover:bg-rose-50 rounded-lg transition-colors"
                                                                title="Hapus Sub-CPMK ini">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                        </button>
                                                    @endif
                                                </div>
                                                @if(!empty($subVal) && isset($subCpmkMap[$subVal]))
                                                    <div class="text-[9px] text-indigo-700 bg-indigo-50/60 px-2 py-1 rounded-lg border border-indigo-100 leading-snug break-words">{{ $subCpmkMap[$subVal] }}</div>
                                                @endif
                                                @php
                                                    $materiVal = $plan['pustaka']['materi'] ?? null;
                                                    if (empty(trim(strip_tags($materiVal ?? ''))) && !empty($subVal)) {
                                                        $materiVal = $subMateriMap[$subVal] ?? null;
                                                    }
                                                    $cleanMateri = $materiVal ? trim(html_entity_decode(strip_tags($materiVal), ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
                                                    $isHtml = $materiVal && ($materiVal !== strip_tags($materiVal));
                                                @endphp
                                                @if(!empty($cleanMateri))
                                                    <div class="text-[9px] text-amber-900 bg-amber-50/80 px-2 py-1 rounded-lg border border-amber-200/80 leading-snug break-words mt-1">
                                                        <span class="font-bold text-amber-950 block mb-0.5">Materi Pembelajaran:</span>
                                                        <div class="text-[9px] text-amber-900 leading-snug whitespace-pre-line">
                                                            @if($isHtml)
                                                                {!! $materiVal !!}
                                                            @else
                                                                {!! nl2br(e($materiVal)) !!}
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endif
                                                @php
                                                    $checkedMps = [];
                                                    if (is_array($plan['metode_penilaian'] ?? null)) {
                                                        foreach ($plan['metode_penilaian'] as $mpLabel => $mpItem) {
                                                            if (!empty($mpItem['checked'])) {
                                                                $checkedMps[$mpLabel] = $mpItem;
                                                            }
                                                        }
                                                    }
                                                @endphp
                                                @if(count($checkedMps) > 0 && $subIdx === 0)
                                                    <div class="flex flex-wrap gap-1 mt-1">
                                                        @foreach($checkedMps as $mpLabel => $mpItem)
                                                            @php
                                                                $bobotVal = (float)($mpItem['bobot'] ?? 0);
                                                                $displayName = !empty($mpItem['custom']) ? $mpItem['custom'] : $mpLabel;
                                                                if ($displayName === 'Kehadiran') {
                                                                    $displayName = 'Keaktifan';
                                                                }
                                                            @endphp
                                                            @if($bobotVal > 0)
                                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-200 shadow-xs">{{ $displayName }} {{ $bobotVal }}%</span>
                                                            @else
                                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold bg-slate-100 text-slate-500 border border-slate-200">{{ $displayName }}</span>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                @endif
                                            @endforeach
                                            <button type="button"
                                                    wire:click="addSubCpmkToRow({{ $index }})"
                                                    class="flex items-center gap-1 text-[10px] font-bold text-indigo-600 hover:text-indigo-800 hover:bg-indigo-50 px-2 py-1 rounded-lg transition-colors border border-dashed border-indigo-300 w-full justify-center mt-0.5">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                                Sub-CPMK
                                            </button>
                                        </div>
                                    </td>

                                    {{-- ── Kolom Pengampu (Select Option Dosen Pengampu Tim) ── --}}
                                    <td class="p-2.5 border-r border-slate-100">
                                        @php
                                            $rowPengampuIds = (array) ($plan['pengampu_ids'] ?? []);
                                            $teamItems = $this->selectedPengampuItems;
                                            if ($this->koordinator_id) {
                                                $koordUser = $allDosens->firstWhere('id', (int)$this->koordinator_id) ?? \App\Models\User::find((int)$this->koordinator_id);
                                                if ($koordUser && !collect($teamItems)->contains('id', $koordUser->id)) {
                                                    array_unshift($teamItems, [
                                                        'id' => $koordUser->id,
                                                        'name' => $koordUser->name,
                                                        'is_manual' => false,
                                                    ]);
                                                }
                                            }
                                            $availableTeam = collect($teamItems)->filter(function($item) use ($rowPengampuIds) {
                                                return !in_array($item['id'], $rowPengampuIds) && !in_array((string)$item['id'], array_map('strval', $rowPengampuIds));
                                            });
                                        @endphp
                                        <div class="space-y-1.5">
                                            {{-- List of already-added dosen --}}
                                            @foreach($rowPengampuIds as $pVal)
                                                @php
                                                    if (is_numeric($pVal) && (int)$pVal > 0) {
                                                        $foundD = $allDosens->firstWhere('id', (int)$pVal) ?? \App\Models\User::find((int)$pVal);
                                                        $pName = $foundD ? $foundD->name : $pVal;
                                                    } else {
                                                        $pName = $pVal;
                                                    }
                                                @endphp
                                                @if($pName)
                                                    <div class="flex items-center gap-1 bg-indigo-50 border border-indigo-100 rounded-lg px-2 py-1 shadow-2xs">
                                                        <span class="flex-1 text-[10px] font-semibold text-indigo-800 leading-snug min-w-0 truncate" title="{{ $pName }}">{{ $pName }}</span>
                                                        <button type="button"
                                                                wire:click="removePengampuFromRow({{ $index }}, '{{ addslashes($pVal) }}')"
                                                                class="flex-shrink-0 text-rose-400 hover:text-rose-600 transition-colors"
                                                                title="Hapus pengampu">
                                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                                        </button>
                                                    </div>
                                                @endif
                                            @endforeach

                                            {{-- Select option to add Pengampu from Tim Pengampu --}}
                                            @if($availableTeam->count() > 0)
                                                <div class="mt-1">
                                                    <select wire:change="addPengampuToRow({{ $index }}, $event.target.value); $event.target.value=''"
                                                            class="w-full p-1.5 border border-indigo-200 rounded-lg text-[10px] font-semibold focus:ring-1 focus:ring-indigo-500 bg-white text-indigo-700 cursor-pointer shadow-2xs">
                                                        <option value="" selected disabled>＋ Pilih Pengampu Tim</option>
                                                        @foreach($availableTeam as $item)
                                                            <option value="{{ $item['id'] }}">{{ $item['name'] }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            @elseif(empty($rowPengampuIds))
                                                <div class="text-[9px] text-amber-600 font-medium italic p-1 bg-amber-50 rounded border border-amber-200 text-center leading-tight">
                                                    Isi Dosen Pengampu Tim di Informasi Dasar terlebih dahulu
                                                </div>
                                            @endif
                                        </div>
                                    </td>

                                    {{-- ── Kolom Aksi ── --}}
                                    <td class="p-2.5 text-center">
                                        <div class="flex flex-col items-center gap-1.5">
                                            <button type="button" @click="
                                                let idx = {{ $index }};
                                                let plan = ($wire.weeklyPlans && $wire.weeklyPlans[idx]) ? $wire.weeklyPlans[idx] : null;
                                                if (plan) {
                                                    if (!plan.metode_pembelajaran) plan.metode_pembelajaran = { daring: false, luring: true, teknik: '', metode: '' };
                                                    if (!plan.pustaka) plan.pustaka = { materi: '', referensi_indices: [] };
                                                    if (!plan.metode_penilaian) plan.metode_penilaian = {};
                                                    let refs = plan.pustaka && plan.pustaka.referensi_indices ? plan.pustaka.referensi_indices : [];
                                                    localRefs = Array.isArray(refs) ? refs.map(String) : [];
                                                } else {
                                                    localRefs = [];
                                                }
                                                activeModalIndex = idx;
                                            " class="bg-indigo-50 border border-indigo-200 text-indigo-700 hover:bg-indigo-100 transition-colors px-3 py-2 rounded-xl text-xs font-black flex items-center gap-1 uppercase tracking-wider shadow-sm w-full justify-center">
                                                Lengkapi
                                            </button>
                                            <div class="flex items-center gap-1">
                                                 <div draggable="true"
                                                      @dragstart="handleDragStart($event, {{ $index }})"
                                                      @dragend="isDragging = false"
                                                      class="p-1.5 text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 border border-slate-300 rounded-xl transition-colors cursor-grab active:cursor-grabbing flex items-center justify-center select-none shadow-2xs hover:shadow-xs"
                                                      title="Tahan & Geser (Drag & Drop) untuk memindahkan isian 3 kolom (Sub-CPMK, Pengampu & Lengkapi) ke minggu lain">
                                                     <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                         <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 9l-3 3 3 3M9 5l3-3 3 3M15 19l-3 3-3-3M19 9l3 3-3 3M2 12h20M12 2v20"></path>
                                                     </svg>
                                                 </div>
                                                <button type="button"
                                                        wire:click="insertPlanRowAfter({{ $index }})"
                                                        class="p-1.5 text-emerald-600 hover:bg-emerald-50 border border-emerald-200 rounded-xl transition-colors"
                                                        title="Tambah Baris">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 3V9a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2z"/></svg>
                                                </button>
                                                <button type="button" wire:click="removePlanRow({{ $index }})" class="p-1.5 text-rose-400 hover:bg-rose-50 hover:text-rose-600 rounded-xl transition-colors" title="Hapus Baris">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                </button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center">
                                        <div class="text-slate-400 italic text-sm">Belum ada jadwal perkuliahan.</div>
                                        <div class="text-slate-300 text-xs mt-1">Klik Generate di atas untuk membuat 16 minggu otomatis.</div>
                                    </td>
                                </tr>
                            @endforelse

                        </tbody>
                        @if(count($weeklyPlans) > 0)
                            <tfoot class="bg-slate-50 border-t-2 border-slate-300">
                                <tr>
                                    <td colspan="3" class="p-3 text-right font-black text-slate-700 uppercase text-xs tracking-widest">Total Bobot Penilaian</td>
                                    <td class="p-3 text-center">
                                        @php
                                            $grandTotalBobot = 0;
                                            foreach ($weeklyPlans as $wpItem) {
                                                $rowTotal = 0;
                                                if (is_array($wpItem['metode_penilaian'] ?? null)) {
                                                    foreach ($wpItem['metode_penilaian'] as $mpItem) {
                                                        if (!empty($mpItem['checked'])) {
                                                            $rowTotal += (float)($mpItem['bobot'] ?? 0);
                                                        }
                                                    }
                                                } else {
                                                    $rowTotal = (float)($wpItem['bobot'] ?? 0);
                                                }
                                                $grandTotalBobot += $rowTotal;
                                            }
                                            $grandTotalBobot = round($grandTotalBobot, 2);
                                        @endphp
                                        <span class="text-sm font-black {{ $grandTotalBobot > 100 ? 'text-rose-600' : ($grandTotalBobot == 100 ? 'text-emerald-600' : 'text-amber-500') }}">{{ $grandTotalBobot }}%</span>
                                        @if($grandTotalBobot > 100) <div class="text-xs font-bold text-rose-500 uppercase mt-0.5">Melebihi 100%!</div> @endif
                                        @error('total_bobot') <div class="text-xs font-bold text-rose-600 mt-0.5">{{ $message }}</div> @enderror
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>

                {{-- Floating Total & Distribusi Bobot Card --}}
                @if(count($weeklyPlans) > 0)
                    @php
                        $grandTotalBobot = 0;
                        foreach ($weeklyPlans as $wpItem) {
                            $rowTotal = 0;
                            if (is_array($wpItem['metode_penilaian'] ?? null)) {
                                foreach ($wpItem['metode_penilaian'] as $mpItem) {
                                    if (!empty($mpItem['checked'])) {
                                        $rowTotal += (float)($mpItem['bobot'] ?? 0);
                                    }
                                }
                            } else {
                                $rowTotal = (float)($wpItem['bobot'] ?? 0);
                            }
                            $grandTotalBobot += $rowTotal;
                        }
                        $grandTotalBobot = round($grandTotalBobot, 2);

                        $sumsAndLimits = $this->getMetodePenilaianSumsAndLimits();
                        $hasAnyLimit = false;
                        foreach ($sumsAndLimits as $data) {
                            if ($data['limit'] > 0) {
                                $hasAnyLimit = true;
                                break;
                            }
                        }
                    @endphp

                    <div x-show="activeSection == 2"
                         x-data="{ collapsed: false }"
                         x-transition:enter="transition ease-out duration-300 transform"
                         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-200 transform"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
                         class="fixed bottom-6 left-6 z-50 w-80 bg-white/95 backdrop-blur-md rounded-2xl border border-slate-200/90 shadow-2xl shadow-slate-900/20 overflow-hidden transition-all duration-300 hover:border-indigo-300">

                        <!-- Card Header -->
                        <div class="p-3.5 bg-gradient-to-r from-slate-900 to-indigo-950 text-white flex items-center justify-between cursor-pointer select-none" @click="collapsed = !collapsed">
                            <div class="flex items-center gap-2.5">
                                <div class="relative flex h-3 w-3">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full opacity-75 {{ $grandTotalBobot > 100 ? 'bg-rose-400' : ($grandTotalBobot == 100 ? 'bg-emerald-400' : 'bg-amber-400') }}"></span>
                                    <span class="relative inline-flex rounded-full h-3 w-3 {{ $grandTotalBobot > 100 ? 'bg-rose-500' : ($grandTotalBobot == 100 ? 'bg-emerald-500' : 'bg-amber-500') }}"></span>
                                </div>
                                <div>
                                    <div class="text-[10px] font-black uppercase tracking-widest text-slate-300">Total Bobot Penilaian</div>
                                    <div class="text-xs font-bold text-slate-100">
                                        @if($grandTotalBobot == 100)
                                            <span class="text-emerald-400">Pas 100% (Lengkap)</span>
                                        @elseif($grandTotalBobot > 100)
                                            <span class="text-rose-400">Melebihi 100%!</span>
                                        @else
                                            <span class="text-amber-300">Belum 100%</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-1 rounded-full text-xs font-black tracking-tight {{ $grandTotalBobot > 100 ? 'bg-rose-500/20 text-rose-300 border border-rose-500/40' : ($grandTotalBobot == 100 ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' : 'bg-amber-500/20 text-amber-300 border border-amber-500/40') }}">
                                    {{ $grandTotalBobot }}%
                                </span>
                                <button type="button" class="text-slate-400 hover:text-white transition-colors">
                                    <svg class="w-4 h-4 transition-transform duration-200" :class="collapsed ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Card Body (Expandable) -->
                        <div x-show="!collapsed" x-collapse class="p-4 space-y-3 bg-white/80">
                            <!-- Progress Bar -->
                            <div class="space-y-1">
                                <div class="flex justify-between text-[10px] font-bold text-slate-500">
                                    <span>Progress Target</span>
                                    <span>{{ $grandTotalBobot }} / 100%</span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden border border-slate-200/60">
                                    <div class="h-full transition-all duration-500 rounded-full {{ $grandTotalBobot > 100 ? 'bg-gradient-to-r from-rose-500 to-rose-600' : ($grandTotalBobot == 100 ? 'bg-gradient-to-r from-emerald-400 to-emerald-600' : 'bg-gradient-to-r from-amber-400 to-amber-500') }}"
                                         style="width: {{ min(100, $grandTotalBobot) }}%"></div>
                                </div>
                            </div>

                            @if($hasAnyLimit)
                                <div class="space-y-1.5 pt-1 border-t border-slate-100">
                                    <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Distribusi Bobot Komponen</div>
                                    @foreach($sumsAndLimits as $lbl => $data)
                                        @if($data['limit'] > 0)
                                            <div class="flex items-center justify-between text-xs font-semibold text-slate-700 bg-slate-50/80 px-2.5 py-1.5 rounded-lg border border-slate-100">
                                                <span>{{ $lbl }}</span>
                                                <span class="{{ $data['sum'] > $data['limit'] ? 'text-rose-600 font-extrabold' : ($data['sum'] == $data['limit'] ? 'text-emerald-600 font-bold' : 'text-slate-500') }}">
                                                    {{ $data['sum'] }}% / {{ $data['limit'] }}%
                                                </span>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            @endif

                            @if($grandTotalBobot > 100)
                                <div class="text-[11px] font-bold text-rose-600 bg-rose-50 border border-rose-200 p-2 rounded-xl text-center">
                                    ⚠️ Total bobot melebihi 100%! Harap sesuaikan kembali bobot mingguannya.
                                </div>
                            @elseif($grandTotalBobot < 100)
                                <div class="text-[11px] font-medium text-amber-700 bg-amber-50 border border-amber-200 p-2 rounded-xl text-center">
                                    Total bobot saat ini {{ $grandTotalBobot }}%. Masih kurang {{ 100 - $grandTotalBobot }}% untuk mencapai 100%.
                                </div>
                            @else
                                <div class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 p-2 rounded-xl text-center">
                                    ✓ Total bobot sudah pas 100%.
                                </div>
                            @endif

                            @error('total_bobot')
                                <div class="text-xs font-bold text-rose-600 mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                @endif

                <div class="flex items-center justify-end pt-1">
                    <button type="button" @click="activeSection = 3" class="flex items-center gap-2 px-6 py-2.5 rounded-xl bg-indigo-600 text-white font-bold text-xs uppercase tracking-widest hover:bg-indigo-700 transition-all shadow-lg shadow-indigo-200">
                        Lanjut ke Rencana Tugas <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                </div>

                <!-- Modal Lengkapi Detail Rencana Perkuliahan -->
                <div x-show="activeModalIndex !== null"
                     style="display: none;"
                     class="fixed inset-0 z-[9999]"
                     role="dialog"
                     aria-modal="true"
                     aria-labelledby="modal-title">

                    <!-- Backdrop -->
                    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-[2px]"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100"
                                           @click="activeModalIndex = null; await $wire.commit()">
                    </div>

                    <!-- Modal Panel -->
                    <div class="fixed inset-0 overflow-y-auto flex items-center justify-center p-4 sm:p-6">
                        <div class="relative bg-white rounded-3xl w-full max-w-4xl shadow-[0_32px_64px_-16px_rgba(0,0,0,0.35)] border border-slate-100/80 my-auto"
                             x-transition:enter="transition ease-out duration-250"
                             x-transition:enter-start="opacity-0 translate-y-4 scale-[0.97]"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition ease-in duration-200"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 translate-y-4 scale-[0.97]">

                            <!-- Modal Header -->
                            <div class="bg-indigo-600 rounded-t-3xl px-5 py-3.5 flex items-center justify-between">
                                <h3 class="text-sm font-bold text-white" id="modal-title">
                                    Pertemuan ke-<span x-text="activeModalIndex !== null ? ($wire.weeklyPlans[activeModalIndex]?.pertemuan || '') : ''"></span>
                                    <span class="text-indigo-300 font-normal text-xs ml-1">
                                        (Minggu ke-<span x-text="activeModalIndex !== null ? ($wire.weeklyPlans[activeModalIndex]?.minggu || '') : ''"></span>)
                                    </span>
                                </h3>
                                <button type="button" @click="activeModalIndex = null; $wire.$refresh()"
                                        class="w-7 h-7 flex items-center justify-center rounded-lg bg-white/10 hover:bg-white/20 text-white transition-all">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </button>
                            </div>

                            <!-- Modal Body -->
                            <div class="p-5 space-y-4 max-h-[72vh] overflow-y-auto custom-scrollbar">

                                <!-- Materi Pembelajaran Sub-CPMK -->
                                <div class="space-y-1.5 text-left" x-show="activeMateriPembelajaran">
                                    <label class="flex items-center gap-2 text-[10px] font-black text-slate-500 uppercase tracking-widest">
                                        <span class="w-1 h-3.5 rounded-full bg-amber-500 inline-block"></span>
                                        Materi Pembelajaran Sub-CPMK
                                    </label>
                                    <div class="p-3.5 bg-amber-50/60 border border-amber-100 rounded-2xl text-xs text-slate-700 leading-relaxed font-medium ck-content"
                                         x-html="activeMateriPembelajaran"></div>
                                </div>

                                <!-- Teknik & Kriteria Penilaian -->
                                <div class="space-y-2">
                                    <label class="flex items-center gap-2 text-[10px] font-black text-slate-500 uppercase tracking-widest">
                                        <span class="w-1 h-3.5 rounded-full bg-emerald-500 inline-block"></span>
                                        Teknik &amp; Kriteria Penilaian
                                    </label>

                                    <!-- Warning 1: No Sub-CPMK chosen -->
                                    <div x-show="activeModalIndex !== null && !activeSubCpmk"
                                         class="flex items-start gap-2.5 p-3.5 bg-amber-50/60 border border-amber-200 rounded-2xl">
                                        <span class="text-amber-500 text-sm leading-none mt-0.5">⚠️</span>
                                        <p class="text-xs text-amber-700 font-semibold leading-snug">Pilih Sub-CPMK pada pertemuan ini terlebih dahulu di tabel utama.</p>
                                    </div>

                                    <!-- Warning 2: No mapping found -->
                                    <div x-show="activeModalIndex !== null && activeSubCpmk && (!($wire.metodePenilaianMappings || {})[activeSubCpmk] || ($wire.metodePenilaianMappings || {})[activeSubCpmk].length === 0)"
                                         class="flex items-start gap-2.5 p-3.5 bg-amber-50/60 border border-amber-200 rounded-2xl">
                                        <span class="text-amber-500 text-sm leading-none mt-0.5">⚠️</span>
                                        <p class="text-xs text-amber-700 font-semibold leading-snug">
                                            Metode penilaian Sub-CPMK <span class="font-mono font-black text-indigo-600" x-text="activeSubCpmk"></span> belum diatur.
                                            <a href="/kurikulum-obe/metodepenilaian" target="_blank" class="underline hover:text-indigo-700 ml-1">Atur sekarang →</a>
                                        </p>
                                    </div>

                                    <!-- Assessment Component Cards (2-col grid) — static non-Lainnya keys -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        @foreach($this->getMetodePenilaianLabels() as $key => $label)
                                            @if($label === 'Lainnya') @continue @endif
                                            @php
                                                $info   = $this->getMetodePenilaianSumsAndLimits()[$label] ?? null;
                                                $limit  = (float) ($info['limit'] ?? 0);
                                                $isOver = $info && $info['limit'] > 0 && $info['sum'] > $info['limit'];
                                            @endphp
                                            <div class="rounded-2xl border transition-all duration-150"
                                                 x-show="
                                                       activeModalIndex !== null && 
                                                       (
                                                           $wire.weeklyPlans[activeModalIndex]?.metode_penilaian?.[@js($label)]?.checked ||
                                                           ($wire.weeklyPlans[activeModalIndex]?.sub_cpmk || []).some(sub => ($wire.metodePenilaianMappings || {})[sub]?.includes(@js($label)))
                                                       )
                                                   "
                                                 :class="activeModalIndex !== null && $wire.weeklyPlans[activeModalIndex]?.metode_penilaian?.[@js($label)]?.checked
                                                     ? 'border-indigo-300 bg-indigo-50 shadow-sm shadow-indigo-100'
                                                     : 'border-slate-200 bg-white hover:border-slate-300'">
                                                <label class="flex items-start gap-3 p-3 cursor-pointer select-none">
                                                    <template x-if="activeModalIndex !== null && $wire.weeklyPlans[activeModalIndex]?.metode_penilaian?.[@js($label)]">
                                                        <input type="checkbox"
                                                               :id="'modal-mp-' + activeModalIndex + '-{{ $key }}'"
                                                               x-model="$wire.weeklyPlans[activeModalIndex].metode_penilaian[@js($label)].checked"
                                                               class="rounded mt-0.5 size-4 text-indigo-600 border-slate-300 focus:ring-indigo-400">
                                                    </template>
                                                    <div class="flex-1 min-w-0">
                                                         <p class="text-xs font-bold text-slate-700 leading-snug">
                                                             <span x-text="$wire.weeklyPlans[activeModalIndex]?.metode_penilaian?.[@js($label)]?.custom || @js($label)"></span>
                                                             <template x-if="$wire.weeklyPlans[activeModalIndex]?.metode_penilaian?.[@js($label)]?.custom">
                                                                 <span class="text-[9px] text-slate-400 font-normal italic ml-1">({{ $label }})</span>
                                                             </template>
                                                         </p>
                                                         @if($info && $info['limit'] > 0)
                                                             <p class="text-[9px] mt-0.5 leading-none {{ $isOver ? 'text-rose-500 font-bold' : 'text-slate-400 font-medium' }}">
                                                                 Terpakai {{ $info['sum'] }}% · Maks {{ $info['limit'] }}%
                                                                 @if($isOver) <span class="text-rose-500">⚠ Melebihi!</span> @endif
                                                             </p>
                                                         @endif
                                                     </div>
                                                </label>
                                                <template x-if="activeModalIndex !== null && $wire.weeklyPlans[activeModalIndex]?.metode_penilaian?.[@js($label)]?.checked">
                                                    <div class="px-3 pb-3 pt-2 border-t border-slate-100/80 flex flex-col gap-2">
                                                         <div class="flex items-center gap-2">
                                                             <div class="flex-1 min-w-0">
                                                                 <label class="text-[9px] font-extrabold text-slate-400 uppercase tracking-wider block mb-1">Alias / Label Kustom</label>
                                                                 <input type="text"
                                                                        x-model="$wire.weeklyPlans[activeModalIndex].metode_penilaian[@js($label)].custom"
                                                                        placeholder="Kosongkan jika pakai nama default ({{ $label }})"
                                                                        class="w-full rounded-xl border-slate-200 text-xs py-1.5 px-2.5 text-slate-700 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-indigo-400/30 bg-white shadow-sm">
                                                             </div>
                                                             <div class="flex flex-col items-end flex-shrink-0">
                                                                 <label class="text-[9px] font-extrabold text-slate-400 uppercase tracking-wider block mb-1">Bobot</label>
                                                                 <div class="flex items-center gap-1">
                                                                     <input type="number"
                                                                            :id="'modal-mp-bobot-' + activeModalIndex + '-{{ $key }}'"
                                                                            x-model.number="$wire.weeklyPlans[activeModalIndex].metode_penilaian[@js($label)].bobot"
                                                                            placeholder="0"
                                                                            class="rounded-xl border-slate-200 text-xs text-center font-black text-indigo-600 py-1.5 px-1 focus:border-indigo-400 focus:ring-indigo-400/30 w-14 bg-white shadow-sm"
                                                                            min="0" max="100">
                                                                     <span class="text-xs text-slate-400 font-bold">%</span>
                                                                 </div>
                                                             </div>
                                                         </div>
                                                     </div>
                                                </template>
                                            </div>
                                        @endforeach
                                    </div>

                                    {{-- ── Dynamic Lainnya entries ── --}}
                                    <div class="space-y-2 mt-1">
                                        <div class="flex items-center justify-between">
                                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Lainnya (Teknik/Kriteria Tambahan)</span>
                                        </div>
                                        {{-- Iterate dynamic Lainnya_N entries from the active row --}}
                                        <template x-if="activeModalIndex !== null && $wire.weeklyPlans[activeModalIndex]?.metode_penilaian">
                                            <div>
                                                <template x-for="[mpKey, mpVal] in Object.entries(Object.assign({}, $wire.weeklyPlans[activeModalIndex]?.metode_penilaian || {})).filter(([k]) => k.startsWith('Lainnya_'))" :key="mpKey">
                                                    <div class="rounded-2xl border border-slate-200 bg-white p-3 flex items-center gap-3 flex-wrap mb-2"
                                                         :class="mpVal && mpVal.checked ? 'border-indigo-300 bg-indigo-50 shadow-sm shadow-indigo-100' : 'border-slate-200'">
                                                        <template x-if="activeModalIndex !== null && $wire.weeklyPlans[activeModalIndex]?.metode_penilaian?.[mpKey]">
                                                            <input type="checkbox"
                                                                   x-model="$wire.weeklyPlans[activeModalIndex].metode_penilaian[mpKey].checked"
                                                                   class="rounded size-4 text-indigo-600 border-slate-300 focus:ring-indigo-400">
                                                        </template>
                                                        <template x-if="activeModalIndex !== null && $wire.weeklyPlans[activeModalIndex]?.metode_penilaian?.[mpKey]">
                                                            <input type="text"
                                                                   x-model="$wire.weeklyPlans[activeModalIndex].metode_penilaian[mpKey].custom"
                                                                   placeholder="Nama teknik/kriteria..."
                                                                   class="flex-1 rounded-xl border-slate-200 text-xs py-1.5 px-2.5 focus:border-indigo-400 focus:ring-indigo-400/30 bg-white font-semibold min-w-0">
                                                        </template>
                                                        <template x-if="activeModalIndex !== null && $wire.weeklyPlans[activeModalIndex]?.metode_penilaian?.[mpKey]">
                                                            <div class="flex items-center gap-1">
                                                                <input type="number"
                                                                       x-model.number="$wire.weeklyPlans[activeModalIndex].metode_penilaian[mpKey].bobot"
                                                                       placeholder="0"
                                                                       class="rounded-xl border-slate-200 text-xs text-center font-black text-indigo-600 py-1.5 px-1 focus:border-indigo-400 focus:ring-indigo-400/30 w-14 bg-white"
                                                                       min="0" max="100">
                                                                <span class="text-xs text-slate-400 font-bold">%</span>
                                                            </div>
                                                        </template>
                                                        <button type="button"
                                                                x-on:click="$wire.removeLainnya(activeModalIndex, mpKey)"
                                                                class="p-1.5 text-rose-400 hover:bg-rose-50 hover:text-rose-600 rounded-xl transition-colors"
                                                                title="Hapus entry ini">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                        </button>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                        <template x-if="activeModalIndex !== null">
                                            <button type="button"
                                                    x-on:click="$wire.addLainnyas(activeModalIndex)"
                                                    class="flex items-center gap-1 text-[10px] font-bold text-emerald-600 hover:text-emerald-800 hover:bg-emerald-50 px-2.5 py-1.5 rounded-lg border border-dashed border-emerald-300 transition-colors w-full justify-center">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                                ＋ Tambah Lainnya
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                <!-- Teknik dan Metode Pembelajaran -->
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between">
                                        <label class="flex items-center gap-2 text-[10px] font-black text-slate-500 uppercase tracking-widest">
                                            <span class="w-1 h-3.5 rounded-full bg-violet-500 inline-block"></span>
                                            Teknik &amp; Metode Pembelajaran
                                        </label>
                                        <div class="flex items-center gap-3">
                                            <template x-if="activeModalIndex !== null">
                                                <label class="flex items-center gap-1.5 cursor-pointer text-slate-500 font-semibold select-none text-xs">
                                                    <input type="checkbox" x-model="$wire.weeklyPlans[activeModalIndex].metode_pembelajaran.daring" class="rounded size-3.5 text-indigo-600 border-slate-300 focus:ring-indigo-400">
                                                    <span>Daring</span>
                                                </label>
                                            </template>
                                            <template x-if="activeModalIndex !== null">
                                                <label class="flex items-center gap-1.5 cursor-pointer text-slate-500 font-semibold select-none text-xs">
                                                    <input type="checkbox" x-model="$wire.weeklyPlans[activeModalIndex].metode_pembelajaran.luring" class="rounded size-3.5 text-indigo-600 border-slate-300 focus:ring-indigo-400">
                                                    <span>Luring</span>
                                                </label>
                                            </template>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                        <div class="space-y-1.5">
                                            <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Teknik Pembelajaran</span>
                                            <template x-if="activeModalIndex !== null">
                                                <textarea :id="'modal-teknik-pembelajaran-' + activeModalIndex"
                                                          x-model="$wire.weeklyPlans[activeModalIndex].metode_pembelajaran.teknik"
                                                          class="w-full rounded-xl border-slate-200 text-xs focus:border-indigo-400 focus:ring-indigo-400/30 bg-slate-50 placeholder-slate-400"
                                                          rows="2"
                                                          placeholder="Teknik analisis kasus, teknik pengerjaan proyek, teknik presentasi mandiri, teknik diskusi kelompok (Focus Group Discussion), teknik simulasi peran (role playing), teknik refleksi diri, teknik penilaian sejawat (peer assessment)."></textarea>
                                            </template>
                                        </div>
                                        <div class="space-y-1.5">
                                            <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Metode Pembelajaran</span>
                                            <template x-if="activeModalIndex !== null">
                                                <textarea :id="'modal-metode-pembelajaran-' + activeModalIndex"
                                                          x-model="$wire.weeklyPlans[activeModalIndex].metode_pembelajaran.metode"
                                                          class="w-full rounded-xl border-slate-200 text-xs focus:border-indigo-400 focus:ring-indigo-400/30 bg-slate-50 placeholder-slate-400"
                                                          rows="2"
                                                          placeholder="Metode Pembelajaran Berbasis Masalah (Problem-Based Learning), Metode Pembelajaran Berbasis Proyek (Project-Based Learning), Metode Studi Kasus (Case Method), Metode Pembelajaran Berbasis Tim (Team-Based Project), Metode Flipped Classroom, Metode Pembelajaran Kooperatif (Cooperative Learning), Metode Pembelajaran Berbasis Pengalaman (Experiential Learning)."></textarea>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                <!-- Materi Pembelajaran dan Pustaka -->
                                <div class="space-y-2">
                                    <label class="flex items-center gap-2 text-[10px] font-black text-slate-500 uppercase tracking-widest">
                                        <span class="w-1 h-3.5 rounded-full bg-rose-500 inline-block"></span>
                                        Materi Pembelajaran &amp; Pustaka
                                    </label>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                        <div class="space-y-1.5">
                                            <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Materi Pembelajaran</span>
                                            <template x-if="activeModalIndex !== null">
                                                <textarea :id="'modal-materi-pustaka-' + activeModalIndex"
                                                          x-model="$wire.weeklyPlans[activeModalIndex].pustaka.materi"
                                                          class="w-full rounded-xl border-slate-200 text-xs focus:border-indigo-400 focus:ring-indigo-400/30 bg-slate-50 placeholder-slate-300"
                                                          rows="4"
                                                          placeholder="Pengantar basis data, konsep ERD..."></textarea>
                                            </template>
                                        </div>
                                        <div class="space-y-1.5">
                                            <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Pustaka / Referensi</span>
                                            <div class="space-y-1 p-3 bg-slate-50 border border-slate-200 rounded-xl max-h-32 overflow-y-auto custom-scrollbar">
                                                <template x-for="(pItem, pIdx) in $wire.pustaka" :key="pIdx">
                                                    <template x-if="pItem && (typeof pItem === 'object' ? (pItem.text && pItem.text.trim() !== '') : (String(pItem).trim() !== ''))">
                                                        <label class="flex items-start gap-2 cursor-pointer hover:bg-white p-1.5 rounded-lg text-slate-600 font-medium transition-colors text-xs leading-snug">
                                                            <input type="checkbox"
                                                                   :id="'modal-pustaka-ref-' + activeModalIndex + '-' + pIdx"
                                                                   x-model="localRefs"
                                                                   :value="String(pIdx)"
                                                                   @change="$wire.set('weeklyPlans.' + activeModalIndex + '.pustaka.referensi_indices', localRefs.map(Number))"
                                                                   class="rounded size-3.5 text-indigo-600 border-slate-300 focus:ring-indigo-400 mt-0.5 flex-shrink-0">
                                                            <span x-text="(pIdx + 1) + '. ' + (typeof pItem === 'object' ? pItem.text : pItem)"></span>
                                                        </label>
                                                    </template>
                                                </template>
                                                <div x-show="!$wire.pustaka.some(item => item && (typeof item === 'object' ? (item.text && item.text.trim() !== '') : (String(item).trim() !== '')))" class="text-xs text-slate-400 italic p-1">
                                                    Belum ada referensi di Section 1.
                                                </div>
                                            </div>
                                            <p class="text-[9px] text-slate-400 leading-tight">Referensi dari Pustaka Utama di Section 1.</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Indikator Penilaian -->
                                <div class="space-y-1.5">
                                    <label class="flex items-center gap-2 text-[10px] font-black text-slate-500 uppercase tracking-widest">
                                        <span class="w-1 h-3.5 rounded-full bg-indigo-500 inline-block"></span>
                                        Indikator Penilaian
                                    </label>
                                    <template x-if="activeModalIndex !== null">
                                        <textarea :id="'modal-indikator-' + activeModalIndex"
                                                  x-model="$wire.weeklyPlans[activeModalIndex].indikator"
                                                  class="w-full rounded-xl border-slate-200 text-sm focus:border-indigo-400 focus:ring-indigo-400/30 bg-slate-50 placeholder-slate-300 transition-colors"
                                                  rows="3"
                                                  placeholder="Ex: Ketepatan menjelaskan"></textarea>
                                    </template>
                                </div>

                                <!-- Pengalaman Belajar -->
                                <div class="space-y-1.5">
                                    <label class="flex items-center gap-2 text-[10px] font-black text-slate-500 uppercase tracking-widest">
                                        <span class="w-1 h-3.5 rounded-full bg-amber-500 inline-block"></span>
                                        Pengalaman Belajar
                                    </label>
                                    <template x-if="activeModalIndex !== null">
                                        <textarea :id="'modal-pengalaman-' + activeModalIndex"
                                                  x-model="$wire.weeklyPlans[activeModalIndex].pengalaman_belajar"
                                                  class="w-full rounded-xl border-slate-200 text-xs focus:border-indigo-400 focus:ring-indigo-400/30 bg-slate-50 placeholder-slate-300"
                                                  rows="2"
                                                  placeholder="Ex: Mahasiswa melakukan presentasi"></textarea>
                                    </template>
                                </div>
                            </div>

                            <!-- Modal Footer -->
                            <div class="px-5 py-4 flex items-center justify-between rounded-b-3xl border-t border-slate-100 bg-slate-50/70">
                                <p class="text-[10px] text-slate-400 font-medium">Data tersimpan otomatis saat menutup</p>
                                <button type="button" @click="
                                        const idx = activeModalIndex;
                                        activeModalIndex = null;
                                        await $wire.commit();
                                    "
                                        class="flex items-center gap-2 px-5 py-2.5 rounded-xl font-black text-xs uppercase tracking-widest transition-all shadow-md"
                                        style="background: linear-gradient(135deg, #4f46e5, #6366f1); color: white;">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    Selesai
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- SECTION 3: Rencana Tugas --}}
        {{-- ============================================================ --}}
        <div class="rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
            <button type="button" @click="activeSection = (activeSection == 3 ? 0 : 3)"
                    class="w-full flex items-center justify-between px-5 py-4 transition-all duration-200"
                    :class="activeSection == 3 ? 'bg-amber-500 text-white' : 'bg-white text-slate-700 hover:bg-slate-50'">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center font-black text-sm flex-shrink-0"
                         :class="activeSection == 3 ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-600'">3</div>
                    <div class="text-left">
                        <div class="font-black text-sm uppercase tracking-wider">Rencana Pembelajaran Mahasiswa</div>
                        <div class="text-[10px] font-medium mt-0.5" :class="activeSection == 3 ? 'text-amber-100' : 'text-slate-400'">Tugas, Praktik, Quiz, MBKM, dan Partisipasi</div>
                    </div>
                </div>
                <svg class="w-5 h-5 transition-transform duration-300 flex-shrink-0" :class="activeSection == 3 ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>

            <div x-show="activeSection == 3"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="border-t border-slate-100 bg-white p-6 space-y-8">

                @php
                    $tugasPlans = [];
                    $praktikPlansList = [];
                    $quizPlansList = [];
                    $mbkmPlansList = [];
                    $partisipasiPlansList = [];

                    foreach ($weeklyPlans as $plan) {
                        $tugasData = $plan['metode_penilaian']['Tugas'] ?? null;
                        if (!empty($tugasData['checked']) && (float)($tugasData['bobot'] ?? 0) > 0) {
                            $tugasPlans[] = $plan;
                        }

                        $pData1 = $plan['metode_penilaian']['Praktik'] ?? null;
                        $pData2 = $plan['metode_penilaian']['Praktik/ Unjuk Kerja'] ?? null;
                        $pHas1 = !empty($pData1['checked']) && (float)($pData1['bobot'] ?? 0) > 0;
                        $pHas2 = !empty($pData2['checked']) && (float)($pData2['bobot'] ?? 0) > 0;
                        if ($pHas1 || $pHas2) {
                            $praktikPlansList[] = $plan;
                        }

                        $quizData = $plan['metode_penilaian']['Quiz'] ?? null;
                        if (!empty($quizData['checked']) && (float)($quizData['bobot'] ?? 0) > 0) {
                            $quizPlansList[] = $plan;
                        }

                        $mbkmData1 = $plan['metode_penilaian']['MBKM'] ?? null;
                        $mbkmData2 = $plan['metode_penilaian']['Kampus Berdampak'] ?? null;
                        $mHas1 = !empty($mbkmData1['checked']) && (float)($mbkmData1['bobot'] ?? 0) > 0;
                        $mHas2 = !empty($mbkmData2['checked']) && (float)($mbkmData2['bobot'] ?? 0) > 0;
                        if ($mHas1 || $mHas2) {
                            $mbkmPlansList[] = $plan;
                        }

                        $foundPartKey = null;
                        if (is_array($plan['metode_penilaian'] ?? null)) {
                            foreach ($plan['metode_penilaian'] as $lbl => $data) {
                                if (!empty($data['checked']) && (float)($data['bobot'] ?? 0) > 0) {
                                    $col = $this->getDisplayLabelToColumnMap()[$lbl] ?? null;
                                    if ($col === 'kehadiran' || in_array($lbl, ['Keaktifan', 'Kehadiran', 'Partisipasi', 'Partisipasi - Analisis']) || str_contains(strtolower($lbl), 'keaktifan') || str_contains(strtolower($lbl), 'partisipasi') || str_contains(strtolower($lbl), 'kehadiran')) {
                                        $foundPartKey = !empty($data['custom']) ? $data['custom'] : $lbl;
                                        break;
                                    }
                                }
                            }
                        }
                        if ($foundPartKey) {
                            $partisipasiPlansList[] = [
                                'plan' => $plan,
                                'partisipasi_key' => $foundPartKey,
                            ];
                        }
                    }
                @endphp

                @if(count($tugasPlans) == 0 && count($praktikPlansList) == 0 && count($quizPlansList) == 0 && count($mbkmPlansList) == 0 && count($partisipasiPlansList) == 0)
                    <div class="p-6 text-center bg-amber-50/60 border border-amber-200 rounded-2xl space-y-2">
                        <div class="text-amber-700 font-bold text-sm">Belum ada Rencana Pembelajaran Mahasiswa yang aktif</div>
                        <div class="text-xs text-amber-600">Centang teknik penilaian (Tugas, Praktik, Quiz, MBKM, atau Keaktifan) pada Generator Jadwal Mingguan (Section 2) untuk menampilkan form rancangan di sini.</div>
                    </div>
                @endif

                {{-- ---- TUGAS ---- --}}
                @if(count($tugasPlans) > 0)
                    <div>
                        <h3 class="text-sm font-black text-amber-700 uppercase tracking-wider border-b-2 border-amber-200 pb-2 mb-4">📋 Rencana Tugas ({{ count($tugasPlans) }} Pertemuan)</h3>
                        @foreach($tugasPlans as $tpIndex => $plan)
                            @php
                                $pertemuan = (int)$plan['pertemuan'];
                                $minggu = (int)$plan['minggu'];
                            @endphp
                            @php
                                $subCpmkList = (array) ($plan['sub_cpmk'] ?? []);
                                $subCpmkList = array_filter($subCpmkList);
                                $subCpmkKode = implode(', ', $subCpmkList);
                                $subCpmkUraian = '';
                                foreach($subCpmkList as $code) {
                                    $subObj = $listSubCpmk->firstWhere('kode_sub_cpmk', $code);
                                    $ur = $subObj ? $subObj->uraian_sub_cpmk : \App\Models\SubCpmk::where('kode_sub_cpmk', $code)->first()?->uraian_sub_cpmk;
                                    if ($ur) {
                                        $subCpmkUraian .= ($subCpmkUraian ? '; ' : '') . $ur;
                                    }
                                }
                                $materiPembelajaran = $plan['pustaka']['materi'] ?? '';
                                $namaMk = \App\Models\MataKuliah::where('kode_mk', $this->kode_mk)->first()?->nama_mk ?? ($this->searchMk ?: 'Mata Kuliah');
                                $cleanMateri = trim(strip_tags($materiPembelajaran)) ?: '(Belum diisi)';
                                $cleanSubCpmk = $subCpmkKode ? ($subCpmkKode . ' (' . trim(strip_tags($subCpmkUraian)) . ')') : '(Belum dipilih)';
                            @endphp
                            <div class="p-5 bg-amber-50/40 border border-amber-200 rounded-2xl space-y-5 relative mb-4">
                                <div class="flex items-center justify-between">
                                    <span class="bg-amber-500 text-white px-4 py-1.5 rounded-full text-xs font-black uppercase tracking-wider">Tugas Pertemuan Ke-{{ $pertemuan }} (Minggu Ke-{{ $minggu }})</span>
                                </div>

                                {{-- Info: SubCPMK & AI Prompt --}}
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div class="p-3 bg-indigo-50 border border-indigo-200 rounded-xl space-y-1">
                                        <div class="text-[9px] font-black text-indigo-500 uppercase tracking-widest flex items-center gap-1">
                                            <span class="w-1 h-3 rounded-full bg-indigo-400 inline-block"></span>
                                            Kemampuan Akhir Tiap Tahapan Belajar (SubCPMK)
                                        </div>
                                        @if($subCpmkKode)
                                            <div class="font-mono text-xs font-black text-indigo-700">{{ $subCpmkKode }}</div>
                                            @if($subCpmkUraian)
                                                <div class="text-[11px] text-indigo-600 leading-snug">{{ $subCpmkUraian }}</div>
                                            @endif
                                        @else
                                            <div class="text-xs text-slate-400 italic">Belum dipilih (atur di Section 2)</div>
                                        @endif
                                    </div>
                                    <div x-data="{ copied: false, promptText: '' }"
                                         x-init="promptText = $refs.promptSource.textContent.trim()"
                                         class="p-3 bg-violet-50 border border-violet-200 rounded-xl space-y-2 flex flex-col justify-between">
                                        <div class="space-y-1">
                                            <div class="text-[9px] font-black text-violet-600 uppercase tracking-widest flex items-center gap-1">
                                                <span class="w-1 h-3 rounded-full bg-violet-400 inline-block"></span>
                                                Rekomendasi Prompt AI
                                            </div>
                                            <span x-ref="promptSource" class="hidden">Buatkan rencana tugas singkat mata kuliah {{ $namaMk }} untuk pertemuan ke-{{ $pertemuan }} dengan materi pembelajaran: {{ $cleanMateri }}, dan sub-cpmk: {{ $cleanSubCpmk }} dengan isian Tujuan Tugas, uraian tugas dan tabel kriteria penilaian. Uraian tugas meliputi 1.) objek garapan, 2.) batasan pengerjaan, Metode/cara pengerjaan, 3.) luaran yang dihasilkan, 4.) waktu dan mekanisme pengumpulan. Tabel Kriteria Penilaian (Rubrik) memuat kolom No, Aspek Penilaian, dan Bobot dengan total 100%.</span>
                                            <div class="text-[11px] text-violet-800 leading-relaxed font-medium bg-white/70 p-2.5 rounded-lg border border-violet-100/50 select-all" x-text="promptText"></div>
                                        </div>
                                        <button type="button" 
                                                @click="navigator.clipboard.writeText(promptText); copied = true; setTimeout(() => copied = false, 2000)"
                                                class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-violet-600 hover:bg-violet-700 text-white rounded-lg text-[10px] font-bold transition shadow-sm w-full">
                                            <svg x-show="!copied" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m-5 4h5m-5 4h5m-2 5h2"/>
                                            </svg>
                                            <svg x-show="copied" class="w-3.5 h-3.5 text-emerald-300 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span x-text="copied ? 'Tersalin!' : 'Salin Prompt'"></span>
                                        </button>
                                    </div>
                                </div>

                                <div class="space-y-3">
                                    <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Tujuan Tugas</label>
                                    <input type="text" wire:model="tasks.{{ $pertemuan }}.tujuan" class="w-full rounded-xl border-slate-300 shadow-sm text-sm focus:border-amber-400 focus:ring-0" placeholder="Contoh: Mahasiswa mampu merancang skema database ERD dengan benar...">
                                </div>

                                <!-- Uraian Tugas with CKEditor -->
                                <div class="space-y-3">
                                    <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Uraian Tugas</label>
                                    <div wire:ignore
                                         x-data="{ value: @entangle('tasks.' . $pertemuan . '.uraian') }"
                                         x-init="
                                             ClassicEditor.create($refs.editorTextarea, {
                                                 toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'insertTable', 'undo', 'redo']
                                             }).then(editor => {
    editor.setData(value || '');
    editor.model.document.on('change:data', () => {
                                                     value = editor.getData();
                                                 });
                                                 $watch('value', val => {
                                                     if (editor.getData() !== val) {
                                                         editor.setData(val || '');
                                                     }
                                                 });
                                             }).catch(error => {
                                                 console.error(error);
                                             });
                                         ">
                                        <textarea x-ref="editorTextarea" id="task-uraian-{{ $pertemuan }}" class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                                    </div>
                                </div>

                                <!-- Kriteria Penilaian (Rubrik) with CKEditor -->
                                <div class="space-y-3">
                                    <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Kriteria Penilaian (Rubrik)</label>
                                    <div wire:ignore
                                         x-data="{ value: @entangle('tasks.' . $pertemuan . '.kriteria') }"
                                         x-init="
                                             ClassicEditor.create($refs.editorRubrikTextarea, {
                                                 toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'insertTable', 'undo', 'redo']
                                             }).then(editor => {
    editor.setData(value || '');
    editor.model.document.on('change:data', () => {
                                                     value = editor.getData();
                                                 });
                                                 $watch('value', val => {
                                                     if (editor.getData() !== val) {
                                                         editor.setData(val || '');
                                                     }
                                                 });
                                             }).catch(error => {
                                                 console.error(error);
                                             });
                                         ">
                                        <textarea x-ref="editorRubrikTextarea" id="task-rubrik-{{ $pertemuan }}" class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- ---- PRAKTIK ---- --}}
                @if(count($praktikPlansList) > 0)
                    <div>
                        <h3 class="text-sm font-black text-blue-700 uppercase tracking-wider border-b-2 border-blue-200 pb-2 mb-4">🔬 Rencana Praktik ({{ count($praktikPlansList) }} Pertemuan)</h3>
                        @foreach($praktikPlansList as $ppIndex => $plan)
                            @php
                                $pertemuan = (int)$plan['pertemuan'];
                                $minggu = (int)$plan['minggu'];
                            @endphp
                            @php
                                $subCpmkList = (array) ($plan['sub_cpmk'] ?? []);
                                $subCpmkList = array_filter($subCpmkList);
                                $subCpmkKode = implode(', ', $subCpmkList);
                                $subCpmkUraian = '';
                                foreach($subCpmkList as $code) {
                                    $subObj = $listSubCpmk->firstWhere('kode_sub_cpmk', $code);
                                    $ur = $subObj ? $subObj->uraian_sub_cpmk : \App\Models\SubCpmk::where('kode_sub_cpmk', $code)->first()?->uraian_sub_cpmk;
                                    if ($ur) {
                                        $subCpmkUraian .= ($subCpmkUraian ? '; ' : '') . $ur;
                                    }
                                }
                                $materiPembelajaran = $plan['pustaka']['materi'] ?? '';
                                $namaMk = \App\Models\MataKuliah::where('kode_mk', $this->kode_mk)->first()?->nama_mk ?? ($this->searchMk ?: 'Mata Kuliah');
                                $cleanMateri = trim(strip_tags($materiPembelajaran)) ?: '(Belum diisi)';
                                $cleanSubCpmk = $subCpmkKode ? ($subCpmkKode . ' (' . trim(strip_tags($subCpmkUraian)) . ')') : '(Belum dipilih)';
                            @endphp
                            <div class="p-5 bg-blue-50/40 border border-blue-200 rounded-2xl space-y-5 relative mb-4">
                                <div class="flex items-center justify-between">
                                    <span class="bg-blue-600 text-white px-4 py-1.5 rounded-full text-xs font-black uppercase tracking-wider">Praktik Pertemuan Ke-{{ $pertemuan }} (Minggu Ke-{{ $minggu }})</span>
                                </div>

                                {{-- Info: SubCPMK & AI Prompt --}}
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div class="p-3 bg-indigo-50 border border-indigo-200 rounded-xl space-y-1">
                                        <div class="text-[9px] font-black text-indigo-500 uppercase tracking-widest flex items-center gap-1">
                                            <span class="w-1 h-3 rounded-full bg-indigo-400 inline-block"></span>
                                            Kemampuan Akhir Tiap Tahapan Belajar (SubCPMK)
                                        </div>
                                        @if($subCpmkKode)
                                            <div class="font-mono text-xs font-black text-indigo-700">{{ $subCpmkKode }}</div>
                                            @if($subCpmkUraian)
                                                <div class="text-[11px] text-indigo-600 leading-snug">{{ $subCpmkUraian }}</div>
                                            @endif
                                        @else
                                            <div class="text-xs text-slate-400 italic">Belum dipilih (atur di Section 2)</div>
                                        @endif
                                    </div>
                                    <div x-data="{ copied: false, promptText: '' }"
                                         x-init="promptText = $refs.promptSourcePraktik.textContent.trim()"
                                         class="p-3 bg-violet-50 border border-violet-200 rounded-xl space-y-2 flex flex-col justify-between">
                                        <div class="space-y-1">
                                            <div class="text-[9px] font-black text-violet-600 uppercase tracking-widest flex items-center gap-1">
                                                <span class="w-1 h-3 rounded-full bg-violet-400 inline-block"></span>
                                                Rekomendasi Prompt AI
                                            </div>
                                            <span x-ref="promptSourcePraktik" class="hidden">Buatkan rencana praktik singkat mata kuliah {{ $namaMk }} untuk pertemuan ke-{{ $pertemuan }} dengan materi pembelajaran: {{ $cleanMateri }}, dan sub-cpmk: {{ $cleanSubCpmk }} dengan isian Tujuan Praktik, uraian praktik (perangkat/laboratorium dan prosedur pengerjaan) dan Tabel Rubrik Kriteria Penilaian dengan kolom No, Aspek Penilaian, dan Bobot.</span>
                                            <div class="text-[11px] text-violet-800 leading-relaxed font-medium bg-white/70 p-2.5 rounded-lg border border-violet-100/50 select-all" x-text="promptText"></div>
                                        </div>
                                        <button type="button" 
                                                @click="navigator.clipboard.writeText(promptText); copied = true; setTimeout(() => copied = false, 2000)"
                                                class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-violet-600 hover:bg-violet-700 text-white rounded-lg text-[10px] font-bold transition shadow-sm w-full">
                                            <svg x-show="!copied" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m-5 4h5m-5 4h5m-2 5h2"/>
                                            </svg>
                                            <svg x-show="copied" class="w-3.5 h-3.5 text-emerald-300 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span x-text="copied ? 'Tersalin!' : 'Salin Prompt'"></span>
                                        </button>
                                    </div>
                                </div>

                                <div class="space-y-3">
                                    <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Tujuan Praktik</label>
                                    <input type="text" wire:model="praktikPlans.{{ $pertemuan }}.tujuan" class="w-full rounded-xl border-slate-300 shadow-sm text-sm focus:border-blue-400 focus:ring-0" placeholder="Contoh: Mahasiswa mampu melaksanakan prosedur praktikum dengan benar...">
                                </div>

                                <!-- Uraian Praktik with CKEditor -->
                                <div class="space-y-3">
                                    <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Uraian Praktik</label>
                                    <div wire:ignore
                                         x-data="{ value: @entangle('praktikPlans.' . $pertemuan . '.uraian') }"
                                         x-init="
                                             ClassicEditor.create($refs.editorPraktikUraian, {
                                                 toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'insertTable', 'undo', 'redo']
                                             }).then(editor => {
    editor.setData(value || '');
    editor.model.document.on('change:data', () => {
                                                     value = editor.getData();
                                                 });
                                                 $watch('value', val => {
                                                     if (editor.getData() !== val) {
                                                         editor.setData(val || '');
                                                     }
                                                 });
                                             }).catch(error => { console.error(error); });
                                         ">
                                        <textarea x-ref="editorPraktikUraian" id="praktik-uraian-{{ $pertemuan }}" class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                                    </div>
                                </div>

                                <!-- Kriteria Penilaian Praktik with CKEditor -->
                                <div class="space-y-3">
                                    <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Kriteria Penilaian (Rubrik)</label>
                                    <div wire:ignore
                                         x-data="{ value: @entangle('praktikPlans.' . $pertemuan . '.kriteria') }"
                                         x-init="
                                             ClassicEditor.create($refs.editorPraktikRubrik, {
                                                 toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'insertTable', 'undo', 'redo']
                                             }).then(editor => {
    editor.setData(value || '');
    editor.model.document.on('change:data', () => {
                                                     value = editor.getData();
                                                 });
                                                 $watch('value', val => {
                                                     if (editor.getData() !== val) {
                                                         editor.setData(val || '');
                                                     }
                                                 });
                                             }).catch(error => { console.error(error); });
                                         ">
                                        <textarea x-ref="editorPraktikRubrik" id="praktik-rubrik-{{ $pertemuan }}" class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- ---- QUIZ ---- --}}
                @if(count($quizPlansList) > 0)
                    <div>
                        <h3 class="text-sm font-black text-violet-700 uppercase tracking-wider border-b-2 border-violet-200 pb-2 mb-4">📝 Rencana Quiz ({{ count($quizPlansList) }} Pertemuan)</h3>
                        @foreach($quizPlansList as $qpIndex => $plan)
                            @php
                                $pertemuan = (int)$plan['pertemuan'];
                                $minggu = (int)$plan['minggu'];
                            @endphp
                            @php
                                $subCpmkList = (array) ($plan['sub_cpmk'] ?? []);
                                $subCpmkList = array_filter($subCpmkList);
                                $subCpmkKode = implode(', ', $subCpmkList);
                                $subCpmkUraian = '';
                                foreach($subCpmkList as $code) {
                                    $subObj = $listSubCpmk->firstWhere('kode_sub_cpmk', $code);
                                    $ur = $subObj ? $subObj->uraian_sub_cpmk : \App\Models\SubCpmk::where('kode_sub_cpmk', $code)->first()?->uraian_sub_cpmk;
                                    if ($ur) {
                                        $subCpmkUraian .= ($subCpmkUraian ? '; ' : '') . $ur;
                                    }
                                }
                                $materiPembelajaran = $plan['pustaka']['materi'] ?? '';
                                $namaMk = \App\Models\MataKuliah::where('kode_mk', $this->kode_mk)->first()?->nama_mk ?? ($this->searchMk ?: 'Mata Kuliah');
                                $cleanMateri = trim(strip_tags($materiPembelajaran)) ?: '(Belum diisi)';
                                $cleanSubCpmk = $subCpmkKode ? ($subCpmkKode . ' (' . trim(strip_tags($subCpmkUraian)) . ')') : '(Belum dipilih)';
                            @endphp
                            <div class="p-5 bg-violet-50/40 border border-violet-200 rounded-2xl space-y-3 relative mb-4">
                                <div class="flex items-center justify-between">
                                    <span class="bg-violet-600 text-white px-4 py-1.5 rounded-full text-xs font-black uppercase tracking-wider">Quiz Pertemuan Ke-{{ $pertemuan }} (Minggu Ke-{{ $minggu }})</span>
                                </div>

                                {{-- Info: SubCPMK & AI Prompt --}}
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div class="p-3 bg-indigo-50 border border-indigo-200 rounded-xl space-y-1">
                                        <div class="text-[9px] font-black text-indigo-500 uppercase tracking-widest flex items-center gap-1">
                                            <span class="w-1 h-3 rounded-full bg-indigo-400 inline-block"></span>
                                            Kemampuan Akhir Tiap Tahapan Belajar (SubCPMK)
                                        </div>
                                        @if($subCpmkKode)
                                            <div class="font-mono text-xs font-black text-indigo-700">{{ $subCpmkKode }}</div>
                                            @if($subCpmkUraian)
                                                <div class="text-[11px] text-indigo-600 leading-snug">{{ $subCpmkUraian }}</div>
                                            @endif
                                        @else
                                            <div class="text-xs text-slate-400 italic">Belum dipilih (atur di Section 2)</div>
                                        @endif
                                    </div>
                                    <div x-data="{ copied: false, promptText: '' }"
                                         x-init="promptText = $refs.promptSourceQuiz.textContent.trim()"
                                         class="p-3 bg-violet-50 border border-violet-200 rounded-xl space-y-2 flex flex-col justify-between">
                                        <div class="space-y-1">
                                            <div class="text-[9px] font-black text-violet-600 uppercase tracking-widest flex items-center gap-1">
                                                <span class="w-1 h-3 rounded-full bg-violet-400 inline-block"></span>
                                                Rekomendasi Prompt AI
                                            </div>
                                            <span x-ref="promptSourceQuiz" class="hidden">Buatkan rancangan soal quiz singkat mata kuliah {{ $namaMk }} untuk pertemuan ke-{{ $pertemuan }} dengan materi pembelajaran: {{ $cleanMateri }}, dan sub-cpmk: {{ $cleanSubCpmk }}. Sajikan dalam bentuk Tabel Deskripsi Quiz (kolom Indikator & Keterangan yang memuat Jumlah Kuis 5 soal, Jenis Kuis, Tingkat Kesulitan Bloom C2-C3, Alokasi Waktu 10 menit, Bobot Penilaian 100 poin, dan Cakupan Materi) serta draf soal pilihan ganda atau essay singkat beserta kunci jawaban.</span>
                                            <div class="text-[11px] text-violet-800 leading-relaxed font-medium bg-white/70 p-2.5 rounded-lg border border-violet-100/50 select-all" x-text="promptText"></div>
                                        </div>
                                        <button type="button" 
                                                @click="navigator.clipboard.writeText(promptText); copied = true; setTimeout(() => copied = false, 2000)"
                                                class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-violet-600 hover:bg-violet-700 text-white rounded-lg text-[10px] font-bold transition shadow-sm w-full">
                                            <svg x-show="!copied" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m-5 4h5m-5 4h5m-2 5h2"/>
                                            </svg>
                                            <svg x-show="copied" class="w-3.5 h-3.5 text-emerald-300 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span x-text="copied ? 'Tersalin!' : 'Salin Prompt'"></span>
                                        </button>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Deskripsi Quiz</label>
                                    <div wire:ignore
                                         x-data="{ value: @entangle('quizPlans.' . $pertemuan) }"
                                         x-init="
                                             ClassicEditor.create($refs.editorQuiz, {
                                                 toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'insertTable', 'undo', 'redo']
                                             }).then(editor => {
    editor.setData(value || '');
    editor.model.document.on('change:data', () => {
                                                     value = editor.getData();
                                                 });
                                                 $watch('value', val => {
                                                     if (editor.getData() !== val) {
                                                         editor.setData(val || '');
                                                     }
                                                 });
                                             }).catch(error => { console.error(error); });
                                         ">
                                        <textarea x-ref="editorQuiz" id="quiz-desc-{{ $pertemuan }}" class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- ---- MBKM ---- --}}
                @if(count($mbkmPlansList) > 0)
                    <div>
                        <h3 class="text-sm font-black text-teal-700 uppercase tracking-wider border-b-2 border-teal-200 pb-2 mb-4">🌐 Rencana MBKM ({{ count($mbkmPlansList) }} Pertemuan)</h3>
                        @foreach($mbkmPlansList as $mpIndex => $plan)
                            @php
                                $pertemuan = (int)$plan['pertemuan'];
                                $minggu = (int)$plan['minggu'];
                            @endphp
                            @php
                                $subCpmkList = (array) ($plan['sub_cpmk'] ?? []);
                                $subCpmkList = array_filter($subCpmkList);
                                $subCpmkKode = implode(', ', $subCpmkList);
                                $subCpmkUraian = '';
                                foreach($subCpmkList as $code) {
                                    $subObj = $listSubCpmk->firstWhere('kode_sub_cpmk', $code);
                                    $ur = $subObj ? $subObj->uraian_sub_cpmk : \App\Models\SubCpmk::where('kode_sub_cpmk', $code)->first()?->uraian_sub_cpmk;
                                    if ($ur) {
                                        $subCpmkUraian .= ($subCpmkUraian ? '; ' : '') . $ur;
                                    }
                                }
                                $materiPembelajaran = $plan['pustaka']['materi'] ?? '';
                            @endphp
                            <div class="p-5 bg-teal-50/40 border border-teal-200 rounded-2xl space-y-3 relative mb-4">
                                <div class="flex items-center justify-between">
                                    <span class="bg-teal-600 text-white px-4 py-1.5 rounded-full text-xs font-black uppercase tracking-wider">MBKM Pertemuan Ke-{{ $pertemuan }} (Minggu Ke-{{ $minggu }})</span>
                                </div>

                                {{-- Info: SubCPMK & Materi --}}
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div class="p-3 bg-indigo-50 border border-indigo-200 rounded-xl space-y-1">
                                        <div class="text-[9px] font-black text-indigo-500 uppercase tracking-widest flex items-center gap-1">
                                            <span class="w-1 h-3 rounded-full bg-indigo-400 inline-block"></span>
                                            Kemampuan Akhir Tiap Tahapan Belajar (SubCPMK)
                                        </div>
                                        @if($subCpmkKode)
                                            <div class="font-mono text-xs font-black text-indigo-700">{{ $subCpmkKode }}</div>
                                            @if($subCpmkUraian)
                                                <div class="text-[11px] text-indigo-600 leading-snug">{{ $subCpmkUraian }}</div>
                                            @endif
                                        @else
                                            <div class="text-xs text-slate-400 italic">Belum dipilih (atur di Section 2)</div>
                                        @endif
                                    </div>
                                    <div class="p-3 bg-rose-50 border border-rose-200 rounded-xl space-y-1">
                                        <div class="text-[9px] font-black text-rose-500 uppercase tracking-widest flex items-center gap-1">
                                            <span class="w-1 h-3 rounded-full bg-rose-400 inline-block"></span>
                                            Materi Pembelajaran dan Pustaka
                                        </div>
                                        @if($materiPembelajaran)
                                            <div class="text-[11px] text-rose-700 leading-snug">{{ $materiPembelajaran }}</div>
                                        @else
                                            <div class="text-xs text-slate-400 italic">Belum diisi (atur di Section 2)</div>
                                        @endif
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Deskripsi Kegiatan MBKM</label>
                                    <textarea wire:model="mbkmPlans.{{ $pertemuan }}" rows="4"
                                        class="w-full rounded-xl border-slate-300 shadow-sm text-sm focus:border-teal-400 focus:ring-0"
                                        placeholder="Tuliskan deskripsi kegiatan MBKM, program, dan aktivitas yang akan dilaksanakan..."></textarea>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- ---- PARTISIPASI / KEAKTIFAN ---- --}}
                @if(count($partisipasiPlansList) > 0)
                    <div>
                        <h3 class="text-sm font-black text-orange-700 uppercase tracking-wider border-b-2 border-orange-200 pb-2 mb-4">🙋 Rencana Partisipasi / Keaktifan ({{ count($partisipasiPlansList) }} Pertemuan)</h3>
                        @foreach($partisipasiPlansList as $ppIdx => $ppItem)
                            @php
                                $plan = $ppItem['plan'];
                                $pertemuan = (int)$plan['pertemuan'];
                                $minggu = (int)$plan['minggu'];
                                $partLabel = $ppItem['partisipasi_key'] ?? 'Partisipasi';
                                if ($partLabel === 'Kehadiran') {
                                    $partLabel = 'Keaktifan';
                                }
                            @endphp
                            @php
                                $subCpmkList = (array) ($plan['sub_cpmk'] ?? []);
                                $subCpmkList = array_filter($subCpmkList);
                                $subCpmkKode = implode(', ', $subCpmkList);
                                $subCpmkUraian = '';
                                foreach($subCpmkList as $code) {
                                    $subObj = $listSubCpmk->firstWhere('kode_sub_cpmk', $code);
                                    $ur = $subObj ? $subObj->uraian_sub_cpmk : \App\Models\SubCpmk::where('kode_sub_cpmk', $code)->first()?->uraian_sub_cpmk;
                                    if ($ur) {
                                        $subCpmkUraian .= ($subCpmkUraian ? '; ' : '') . $ur;
                                    }
                                }
                                $materiPembelajaran = $plan['pustaka']['materi'] ?? '';
                                $namaMk = \App\Models\MataKuliah::where('kode_mk', $this->kode_mk)->first()?->nama_mk ?? ($this->searchMk ?: 'Mata Kuliah');
                                $cleanMateri = trim(strip_tags($materiPembelajaran)) ?: '(Belum diisi)';
                                $cleanSubCpmk = $subCpmkKode ? ($subCpmkKode . ' (' . trim(strip_tags($subCpmkUraian)) . ')') : '(Belum dipilih)';
                            @endphp
                            <div class="p-5 bg-orange-50/40 border border-orange-200 rounded-2xl space-y-3 relative mb-4">
                                <div class="flex items-center justify-between">
                                    <span class="bg-orange-500 text-white px-4 py-1.5 rounded-full text-xs font-black uppercase tracking-wider">{{ $partLabel }} Pertemuan Ke-{{ $pertemuan }} (Minggu Ke-{{ $minggu }})</span>
                                </div>

                                {{-- Info: SubCPMK & AI Prompt --}}
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div class="p-3 bg-indigo-50 border border-indigo-200 rounded-xl space-y-1">
                                        <div class="text-[9px] font-black text-indigo-500 uppercase tracking-widest flex items-center gap-1">
                                            <span class="w-1 h-3 rounded-full bg-indigo-400 inline-block"></span>
                                            Kemampuan Akhir Tiap Tahapan Belajar (SubCPMK)
                                        </div>
                                        @if($subCpmkKode)
                                            <div class="font-mono text-xs font-black text-indigo-700">{{ $subCpmkKode }}</div>
                                            @if($subCpmkUraian)
                                                <div class="text-[11px] text-indigo-600 leading-snug">{{ $subCpmkUraian }}</div>
                                            @endif
                                        @else
                                            <div class="text-xs text-slate-400 italic">Belum dipilih (atur di Section 2)</div>
                                        @endif
                                    </div>
                                    <div x-data="{ copied: false, promptText: '' }"
                                         x-init="promptText = $refs.promptSourcePartisipasi.textContent.trim()"
                                         class="p-3 bg-violet-50 border border-violet-200 rounded-xl space-y-2 flex flex-col justify-between">
                                        <div class="space-y-1">
                                            <div class="text-[9px] font-black text-violet-600 uppercase tracking-widest flex items-center gap-1">
                                                <span class="w-1 h-3 rounded-full bg-violet-400 inline-block"></span>
                                                Rekomendasi Prompt AI
                                            </div>
                                            <span x-ref="promptSourcePartisipasi" class="hidden">Buatkan rencana kegiatan partisipasi/keaktifan kelas mata kuliah {{ $namaMk }} untuk pertemuan ke-{{ $pertemuan }} dengan materi pembelajaran: {{ $cleanMateri }}, dan sub-cpmk: {{ $cleanSubCpmk }}. Sajikan dalam bentuk Tabel Deskripsi Keaktifan dengan kolom Aspek yang Dinilai dan Kriteria (memuat Partisipasi diskusi, Analisis permasalahan, Kemampuan menghubungkan teori dan kasus, Solusi dan rekomendasi, serta Penyampaian hasil diskusi).</span>
                                            <div class="text-[11px] text-violet-800 leading-relaxed font-medium bg-white/70 p-2.5 rounded-lg border border-violet-100/50 select-all" x-text="promptText"></div>
                                        </div>
                                        <button type="button" 
                                                @click="navigator.clipboard.writeText(promptText); copied = true; setTimeout(() => copied = false, 2000)"
                                                class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-violet-600 hover:bg-violet-700 text-white rounded-lg text-[10px] font-bold transition shadow-sm w-full">
                                            <svg x-show="!copied" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m-5 4h5m-5 4h5m-2 5h2"/>
                                            </svg>
                                            <svg x-show="copied" class="w-3.5 h-3.5 text-emerald-300 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span x-text="copied ? 'Tersalin!' : 'Salin Prompt'"></span>
                                        </button>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Deskripsi {{ $partLabel }}</label>
                                    <div wire:ignore
                                         x-data="{ value: @entangle('partisipasiPlans.' . $pertemuan) }"
                                         x-init="
                                             ClassicEditor.create($refs.editorPartisipasi, {
                                                 toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'insertTable', 'undo', 'redo']
                                             }).then(editor => {
    editor.setData(value || '');
    editor.model.document.on('change:data', () => {
                                                     value = editor.getData();
                                                 });
                                                 $watch('value', val => {
                                                     if (editor.getData() !== val) {
                                                         editor.setData(val || '');
                                                     }
                                                 });
                                             }).catch(error => { console.error(error); });
                                         ">
                                        <textarea x-ref="editorPartisipasi" id="partisipasi-desc-{{ $pertemuan }}" class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="flex items-center justify-end pt-1">
                    <button type="button" @click="activeSection = 4" class="flex items-center gap-2 px-5 py-2 rounded-xl bg-amber-500 text-white font-bold text-xs uppercase tracking-widest hover:bg-amber-600 transition-all shadow-lg shadow-amber-200">
                        Lanjut ke Rancangan Ujian <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                </div>
            </div>
        </div>


        {{-- ============================================================ --}}
        {{-- SECTION 4: Rancangan Soal Ujian --}}
        {{-- ============================================================ --}}
        <div class="rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
            <button type="button" @click="activeSection = (activeSection == 4 ? 0 : 4)"
                    class="w-full flex items-center justify-between px-5 py-4 transition-all duration-200"
                    :class="activeSection == 4 ? 'bg-rose-600 text-white' : 'bg-white text-slate-700 hover:bg-slate-50'">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center font-black text-sm flex-shrink-0"
                         :class="activeSection == 4 ? 'bg-white/20 text-white' : 'bg-rose-100 text-rose-600'">4</div>
                    <div class="text-left">
                        <div class="font-black text-sm uppercase tracking-wider">Rancangan Soal Ujian</div>
                        <div class="text-[10px] font-medium mt-0.5" :class="activeSection == 4 ? 'text-rose-200' : 'text-slate-400'">Rencana UTS dan UAS berdasarkan pertemuan atau ditambahkan secara manual</div>
                    </div>
                </div>
                <svg class="w-5 h-5 transition-transform duration-300 flex-shrink-0" :class="activeSection == 4 ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>

            <div x-show="activeSection == 4"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="border-t border-slate-100 bg-white p-6 space-y-8">

                {{-- UTS Block --}}
                @php
                    $utsPlans = [];
                    foreach ($weeklyPlans as $plan) {
                        if (!empty($plan['metode_penilaian']['UTS']['checked']) || !empty($plan['metode_penilaian']['Tes Tulis']['checked'])) {
                            $utsPlans[] = $plan;
                        }
                    }
                    $isNers = (($this->prodi ?? '') === 'Profesi Ners' || ($prodiName ?? '') === 'Profesi Ners');
                    $utsSoalList = is_array($utsData['soal'] ?? null) ? $utsData['soal'] : [];
                @endphp

                <div class="bg-rose-50/50 border border-rose-200 rounded-2xl overflow-hidden shadow-xs">
                    <div class="bg-rose-600 text-white px-5 py-3 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-black uppercase tracking-wider">📝 Rancangan Soal {{ $isNers ? 'Tes Tulis' : 'UTS' }}</span>
                            <span class="text-xs text-rose-200">({{ $isNers ? 'Tes Tulis' : 'Ujian Tengah Semester' }})</span>
                        </div>
                        <button type="button" wire:click="addManualUtsSoal" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white/20 hover:bg-white/30 text-white rounded-lg text-xs font-bold transition shadow-xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            Tambah Soal Manual
                        </button>
                    </div>

                    <div class="p-5 space-y-5">
                        {{-- Tujuan Penilaian UTS --}}
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Tujuan Penilaian {{ $isNers ? 'Tes Tulis' : 'UTS' }}</label>
                            <input type="text" wire:model="utsData.tujuan"
                                class="w-full rounded-xl border-slate-300 shadow-sm text-sm focus:border-rose-400 focus:ring-0"
                                placeholder="Contoh: Mengevaluasi pemahaman mahasiswa terhadap materi paruh pertama semester...">
                        </div>

                        {{-- Ruang Lingkup UTS (CKEditor) --}}
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Ruang Lingkup Ujian</label>
                            <div wire:ignore
                                 x-data="{ value: @entangle('utsData.ruang_lingkup') }"
                                 x-init="
                                     ClassicEditor.create($refs.editorUtsRuangLingkup, {
                                         toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'insertTable', 'undo', 'redo']
                                     }).then(editor => {
                                         editor.setData(value || '');
                                         editor.model.document.on('change:data', () => {
                                             value = editor.getData();
                                         });
                                         $watch('value', val => {
                                             if (editor.getData() !== val) {
                                                 editor.setData(val || '');
                                             }
                                         });
                                     }).catch(error => { console.error(error); });
                                 ">
                                <textarea x-ref="editorUtsRuangLingkup" id="uts-ruang-lingkup" class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                            </div>
                        </div>

                        {{-- Per-pertemuan & Manual soal rows --}}
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Rencana Soal (Per Pertemuan & Manual)</label>
                                <span class="text-xs text-rose-600 font-bold">Total: {{ count($utsSoalList) }} Soal</span>
                            </div>

                            @if(count($utsSoalList) === 0 && count($utsPlans) === 0)
                                <div class="p-4 text-center bg-white border border-rose-100 rounded-xl space-y-2">
                                    <div class="text-slate-400 italic text-xs">Belum ada rincian soal UTS / Tes Tulis.</div>
                                    <button type="button" wire:click="addManualUtsSoal" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-bold transition shadow-xs">
                                        ➕ Tambah Soal UTS Manual Pertama
                                    </button>
                                </div>
                            @endif

                            @foreach($utsSoalList as $sKey => $sVal)
                                @php
                                    $isAutoPlan = is_numeric($sKey);
                                    $upPlan = $isAutoPlan ? collect($weeklyPlans)->firstWhere('pertemuan', (int)$sKey) : null;
                                    $pNum = $sVal['pertemuan'] ?? $sKey;

                                    $upSubCpmkKode = '';
                                    $upSubCpmkUraian = '';
                                    $upMateri = '';
                                    if ($upPlan) {
                                        $upSubCpmkList = (array) ($upPlan['sub_cpmk'] ?? []);
                                        $upSubCpmkList = array_filter($upSubCpmkList);
                                        $upSubCpmkKode = implode(', ', $upSubCpmkList);
                                        foreach($upSubCpmkList as $code) {
                                            $ur = $listSubCpmk->firstWhere('kode_sub_cpmk', $code)?->uraian_sub_cpmk;
                                            if ($ur) {
                                                $upSubCpmkUraian .= ($upSubCpmkUraian ? '; ' : '') . $ur;
                                            }
                                        }
                                        $upMateri = $upPlan['pustaka']['materi'] ?? '';
                                    }
                                @endphp

                                <div class="bg-white border border-rose-100 rounded-xl p-4 space-y-3 shadow-2xs relative">
                                    <div class="flex items-center justify-between pb-2 border-b border-rose-100">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-black text-rose-600 uppercase tracking-wider">
                                                {{ $isAutoPlan ? 'Pertemuan ' . $pNum : 'Pertemuan / Soal Manual' }}
                                            </span>
                                            @if(!$isAutoPlan)
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                                    Manual
                                                </span>
                                            @endif
                                        </div>
                                        <button type="button" wire:click="removeUtsSoal('{{ $sKey }}')" class="text-xs font-bold text-rose-500 hover:text-rose-700 flex items-center gap-1 transition" title="Hapus soal ini">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            Hapus
                                        </button>
                                    </div>

                                    @if($upPlan)
                                        {{-- Info: SubCPMK & Materi --}}
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                            <div class="p-2.5 bg-indigo-50 border border-indigo-200 rounded-lg space-y-1">
                                                <div class="text-[9px] font-black text-indigo-500 uppercase tracking-widest flex items-center gap-1">
                                                    <span class="w-1 h-3 rounded-full bg-indigo-400 inline-block"></span>
                                                    Kemampuan Akhir Tiap Tahapan Belajar (SubCPMK)
                                                </div>
                                                @if($upSubCpmkKode)
                                                    <div class="font-mono text-xs font-black text-indigo-700">{{ $upSubCpmkKode }}</div>
                                                    @if($upSubCpmkUraian)
                                                        <div class="text-[11px] text-indigo-600 leading-snug">{{ $upSubCpmkUraian }}</div>
                                                    @endif
                                                @else
                                                    <div class="text-xs text-slate-400 italic">Belum dipilih (atur di Section 2)</div>
                                                @endif
                                            </div>
                                            <div class="p-2.5 bg-rose-50 border border-rose-200 rounded-lg space-y-1">
                                                <div class="text-[9px] font-black text-rose-500 uppercase tracking-widest flex items-center gap-1">
                                                    <span class="w-1 h-3 rounded-full bg-rose-400 inline-block"></span>
                                                    Materi Pembelajaran dan Pustaka
                                                </div>
                                                @if($upMateri)
                                                    <div class="text-[11px] text-rose-700 leading-snug">{{ $upMateri }}</div>
                                                @else
                                                    <div class="text-xs text-slate-400 italic">Belum diisi (atur di Section 2)</div>
                                                @endif
                                            </div>
                                        </div>
                                    @endif

                                    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                                        @if(!$isAutoPlan)
                                            <div class="space-y-1">
                                                <label class="text-[10px] font-bold text-slate-500 uppercase">Pertemuan Ke-</label>
                                                <input type="text" wire:model="utsData.soal.{{ $sKey }}.pertemuan"
                                                    class="w-full text-sm rounded-lg border-slate-200 focus:border-rose-400" placeholder="1-16...">
                                            </div>
                                        @endif
                                        <div class="space-y-1">
                                            <label class="text-[10px] font-bold text-slate-500 uppercase">Jumlah Soal</label>
                                            <input type="number" wire:model="utsData.soal.{{ $sKey }}.jumlah_soal"
                                                class="w-full text-sm rounded-lg border-slate-200 focus:border-rose-400" min="0" placeholder="0">
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[10px] font-bold text-slate-500 uppercase">Level Kognitif</label>
                                            <select wire:model="utsData.soal.{{ $sKey }}.level_kognitif"
                                                class="w-full text-sm rounded-lg border-slate-200 focus:border-rose-400">
                                                <option value="">-- Pilih --</option>
                                                <option>C1 - Mengingat</option>
                                                <option>C2 - Memahami</option>
                                                <option>C3 - Aplikasi</option>
                                                <option>C4 - Analisis</option>
                                                <option>C5 - Evaluasi</option>
                                                <option>C6 - Mencipta</option>
                                            </select>
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[10px] font-bold text-slate-500 uppercase">Tipe Soal</label>
                                            <input type="text" wire:model="utsData.soal.{{ $sKey }}.tipe_soal"
                                                class="w-full text-sm rounded-lg border-slate-200 focus:border-rose-400" placeholder="PG, Essay...">
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[10px] font-bold text-slate-500 uppercase">Bobot (%)</label>
                                            <input type="number" step="any" wire:model="utsData.soal.{{ $sKey }}.bobot"
                                                class="w-full text-sm rounded-lg border-slate-200 focus:border-rose-400" min="0" max="100" placeholder="0">
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                            <button type="button" wire:click="addManualUtsSoal" class="w-full py-2.5 bg-rose-50 hover:bg-rose-100 border border-dashed border-rose-300 text-rose-700 rounded-xl text-xs font-extrabold flex items-center justify-center gap-2 transition">
                                ➕ Tambah Soal {{ $isNers ? 'Tes Tulis' : 'UTS' }} Manual
                            </button>
                        </div>
                    </div>
                </div>

                {{-- UAS Block --}}
                @php
                    $uasPlans = [];
                    foreach ($weeklyPlans as $plan) {
                        if (!empty($plan['metode_penilaian']['UAS']['checked'])) {
                            $uasPlans[] = $plan;
                        }
                    }
                    $uasSoalList = is_array($uasData['soal'] ?? null) ? $uasData['soal'] : [];
                @endphp

                <div class="bg-indigo-50/50 border border-indigo-200 rounded-2xl overflow-hidden shadow-xs">
                    <div class="bg-indigo-600 text-white px-5 py-3 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-black uppercase tracking-wider">📋 Rancangan Soal UAS</span>
                            <span class="text-xs text-indigo-200">(Ujian Akhir Semester)</span>
                        </div>
                        <button type="button" wire:click="addManualUasSoal" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white/20 hover:bg-white/30 text-white rounded-lg text-xs font-bold transition shadow-xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            Tambah Soal Manual
                        </button>
                    </div>

                    <div class="p-5 space-y-5">
                        {{-- Tujuan Penilaian UAS --}}
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Tujuan Penilaian UAS</label>
                            <input type="text" wire:model="uasData.tujuan"
                                class="w-full rounded-xl border-slate-300 shadow-sm text-sm focus:border-indigo-400 focus:ring-0"
                                placeholder="Contoh: Mengevaluasi capaian pembelajaran mahasiswa secara komprehensif...">
                        </div>

                        {{-- Ruang Lingkup UAS (CKEditor) --}}
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Ruang Lingkup Ujian</label>
                            <div wire:ignore
                                 x-data="{ value: @entangle('uasData.ruang_lingkup') }"
                                 x-init="
                                     ClassicEditor.create($refs.editorUasRuangLingkup, {
                                         toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'insertTable', 'undo', 'redo']
                                     }).then(editor => {
                                         editor.setData(value || '');
                                         editor.model.document.on('change:data', () => {
                                             value = editor.getData();
                                         });
                                         $watch('value', val => {
                                             if (editor.getData() !== val) {
                                                 editor.setData(val || '');
                                             }
                                         });
                                     }).catch(error => { console.error(error); });
                                 ">
                                <textarea x-ref="editorUasRuangLingkup" id="uas-ruang-lingkup" class="w-full rounded-xl border-slate-300 text-sm"></textarea>
                            </div>
                        </div>

                        {{-- Per-pertemuan & Manual soal rows --}}
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Rencana Soal (Per Pertemuan & Manual)</label>
                                <span class="text-xs text-indigo-600 font-bold">Total: {{ count($uasSoalList) }} Soal</span>
                            </div>

                            @if(count($uasSoalList) === 0 && count($uasPlans) === 0)
                                <div class="p-4 text-center bg-white border border-indigo-100 rounded-xl space-y-2">
                                    <div class="text-slate-400 italic text-xs">Belum ada rincian soal UAS.</div>
                                    <button type="button" wire:click="addManualUasSoal" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition shadow-xs">
                                        ➕ Tambah Soal UAS Manual Pertama
                                    </button>
                                </div>
                            @endif

                            @foreach($uasSoalList as $sKey => $sVal)
                                @php
                                    $isAutoPlan = is_numeric($sKey);
                                    $uaPlan = $isAutoPlan ? collect($weeklyPlans)->firstWhere('pertemuan', (int)$sKey) : null;
                                    $pNum = $sVal['pertemuan'] ?? $sKey;

                                    $uaSubCpmkKode = '';
                                    $uaSubCpmkUraian = '';
                                    $uaMateri = '';
                                    if ($uaPlan) {
                                        $uaSubCpmkList = (array) ($uaPlan['sub_cpmk'] ?? []);
                                        $uaSubCpmkList = array_filter($uaSubCpmkList);
                                        $uaSubCpmkKode = implode(', ', $uaSubCpmkList);
                                        foreach($uaSubCpmkList as $code) {
                                            $ur = $listSubCpmk->firstWhere('kode_sub_cpmk', $code)?->uraian_sub_cpmk;
                                            if ($ur) {
                                                $uaSubCpmkUraian .= ($uaSubCpmkUraian ? '; ' : '') . $ur;
                                            }
                                        }
                                        $uaMateri = $uaPlan['pustaka']['materi'] ?? '';
                                    }
                                @endphp

                                <div class="bg-white border border-indigo-100 rounded-xl p-4 space-y-3 shadow-2xs relative">
                                    <div class="flex items-center justify-between pb-2 border-b border-indigo-100">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-black text-indigo-600 uppercase tracking-wider">
                                                {{ $isAutoPlan ? 'Pertemuan ' . $pNum : 'Pertemuan / Soal Manual' }}
                                            </span>
                                            @if(!$isAutoPlan)
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                                    Manual
                                                </span>
                                            @endif
                                        </div>
                                        <button type="button" wire:click="removeUasSoal('{{ $sKey }}')" class="text-xs font-bold text-rose-500 hover:text-rose-700 flex items-center gap-1 transition" title="Hapus soal ini">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            Hapus
                                        </button>
                                    </div>

                                    @if($uaPlan)
                                        {{-- Info: SubCPMK & Materi --}}
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                            <div class="p-2.5 bg-indigo-50 border border-indigo-200 rounded-lg space-y-1">
                                                <div class="text-[9px] font-black text-indigo-500 uppercase tracking-widest flex items-center gap-1">
                                                    <span class="w-1 h-3 rounded-full bg-indigo-400 inline-block"></span>
                                                    Kemampuan Akhir Tiap Tahapan Belajar (SubCPMK)
                                                </div>
                                                @if($uaSubCpmkKode)
                                                    <div class="font-mono text-xs font-black text-indigo-700">{{ $uaSubCpmkKode }}</div>
                                                    @if($uaSubCpmkUraian)
                                                        <div class="text-[11px] text-indigo-600 leading-snug">{{ $uaSubCpmkUraian }}</div>
                                                    @endif
                                                @else
                                                    <div class="text-xs text-slate-400 italic">Belum dipilih (atur di Section 2)</div>
                                                @endif
                                            </div>
                                            <div class="p-2.5 bg-indigo-50/60 border border-indigo-200 rounded-lg space-y-1">
                                                <div class="text-[9px] font-black text-indigo-500 uppercase tracking-widest flex items-center gap-1">
                                                    <span class="w-1 h-3 rounded-full bg-rose-400 inline-block"></span>
                                                    Materi Pembelajaran dan Pustaka
                                                </div>
                                                @if($uaMateri)
                                                    <div class="text-[11px] text-indigo-700 leading-snug">{{ $uaMateri }}</div>
                                                @else
                                                    <div class="text-xs text-slate-400 italic">Belum diisi (atur di Section 2)</div>
                                                @endif
                                            </div>
                                        </div>
                                    @endif

                                    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                                        @if(!$isAutoPlan)
                                            <div class="space-y-1">
                                                <label class="text-[10px] font-bold text-slate-500 uppercase">Pertemuan Ke-</label>
                                                <input type="text" wire:model="uasData.soal.{{ $sKey }}.pertemuan"
                                                    class="w-full text-sm rounded-lg border-slate-200 focus:border-indigo-400" placeholder="1-16...">
                                            </div>
                                        @endif
                                        <div class="space-y-1">
                                            <label class="text-[10px] font-bold text-slate-500 uppercase">Jumlah Soal</label>
                                            <input type="number" wire:model="uasData.soal.{{ $sKey }}.jumlah_soal"
                                                class="w-full text-sm rounded-lg border-slate-200 focus:border-indigo-400" min="0" placeholder="0">
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[10px] font-bold text-slate-500 uppercase">Level Kognitif</label>
                                            <select wire:model="uasData.soal.{{ $sKey }}.level_kognitif"
                                                class="w-full text-sm rounded-lg border-slate-200 focus:border-indigo-400">
                                                <option value="">-- Pilih --</option>
                                                <option>C1 - Mengingat</option>
                                                <option>C2 - Memahami</option>
                                                <option>C3 - Aplikasi</option>
                                                <option>C4 - Analisis</option>
                                                <option>C5 - Evaluasi</option>
                                                <option>C6 - Mencipta</option>
                                            </select>
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[10px] font-bold text-slate-500 uppercase">Tipe Soal</label>
                                            <input type="text" wire:model="uasData.soal.{{ $sKey }}.tipe_soal"
                                                class="w-full text-sm rounded-lg border-slate-200 focus:border-indigo-400" placeholder="PG, Essay...">
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[10px] font-bold text-slate-500 uppercase">Bobot (%)</label>
                                            <input type="number" step="any" wire:model="uasData.soal.{{ $sKey }}.bobot"
                                                class="w-full text-sm rounded-lg border-slate-200 focus:border-indigo-400" min="0" max="100" placeholder="0">
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                            <button type="button" wire:click="addManualUasSoal" class="w-full py-2.5 bg-indigo-50 hover:bg-indigo-100 border border-dashed border-indigo-300 text-indigo-700 rounded-xl text-xs font-extrabold flex items-center justify-center gap-2 transition">
                                ➕ Tambah Soal UAS Manual
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- FOOTER: Save Actions --}}
        {{-- ============================================================ --}}
        @if($errors->any())
            <div id="save-error-banner" x-data x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'center' })" class="bg-rose-50 border border-rose-200 text-rose-700 p-4 rounded-2xl mb-3 text-xs space-y-1 w-full shadow-sm">
                <div class="font-extrabold flex items-center gap-1.5 text-rose-800">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    Gagal menyimpan RPS. Harap periksa kembali inputan berikut:
                </div>
                <ul class="list-disc pl-5 space-y-0.5 font-medium">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col sm:flex-row justify-between items-center gap-3 shadow-sm">
            <div class="flex items-center gap-2 text-xs text-slate-400">
                <svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                Klik header bagian untuk membuka atau menutup tiap bagian. Semua data tersimpan saat klik Simpan RPS.
            </div>
            <div class="flex items-center gap-3">
                <button type="button" onclick="if (confirm('Apakah Anda yakin ingin membatalkan?')) { window.isSubmittingOrCanceling = true; window.location.href = '{{ route('rps.index') }}'; }" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-500 font-bold text-xs uppercase tracking-widest hover:bg-slate-50 transition-all">Batal</button>
                <button type="button" @click="window.isSubmittingOrCanceling = true" wire:click.prevent="save" wire:loading.attr="disabled" wire:target="save" class="px-8 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 text-white font-black text-xs uppercase tracking-widest hover:from-indigo-500 hover:to-violet-500 transition-all shadow-xl shadow-indigo-200 flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                    <svg wire:loading.remove wire:target="save" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <svg wire:loading wire:target="save" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="save">Simpan RPS</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </button>
            </div>
        </div>
    </form>

    <!-- Glassmorphism Full-Screen Loading Overlay -->
    <div wire:loading wire:target="save" class="fixed inset-0 z-[9999] flex flex-col items-center justify-center bg-slate-900/60 backdrop-blur-md">
        <div class="bg-white p-8 rounded-3xl shadow-2xl flex flex-col items-center max-w-sm w-full mx-4 border border-slate-100 text-center space-y-4">
            <div class="relative w-16 h-16">
                <div class="absolute inset-0 rounded-full border-4 border-slate-100"></div>
                <div class="absolute inset-0 rounded-full border-4 border-t-brand-biru border-r-brand-biru animate-spin"></div>
            </div>
            <div>
                <h3 class="font-extrabold text-slate-800 text-base">Menyimpan Data RPS...</h3>
                <p class="text-xs text-slate-400 mt-1">Mohon tunggu sebentar, sedang memproses dokumen pembelajaran</p>
            </div>
        </div>
    </div>

                </div>
            </div>
        </div>
    @if ($rpsId)
        <!-- Floating Preview RPS PDF Button -->
        <div class="fixed bottom-6 right-6 z-50" x-data>
            <button type="button"
                    data-pdf-url="{{ route('rps.pdf', $rpsId) }}"
                    @click="
                        window._pendingPdfWin = window.open('about:blank', '_blank');
                        $wire.saveAndPreview().then(() => {
                            setTimeout(() => {
                                if (window._pendingPdfWin && window._pendingPdfWin.location.href === 'about:blank') {
                                    window._pendingPdfWin.close();
                                    window._pendingPdfWin = null;
                                }
                            }, 1000);
                        }).catch(() => {
                            if (window._pendingPdfWin) {
                                window._pendingPdfWin.close();
                                window._pendingPdfWin = null;
                            }
                        });
                    "
                    wire:loading.attr="disabled"
                    wire:target="saveAndPreview"
                    title="Preview RPS PDF (Simpan & Preview)"
                    style="background: linear-gradient(135deg, #e11d48 0%, #be123c 100%);"
                    class="flex items-center gap-2.5 px-4 py-3 text-white rounded-full shadow-2xl shadow-rose-900/40 hover:shadow-rose-600/50 transition-all duration-300 transform hover:-translate-y-1 hover:scale-105 active:scale-95 border border-white/20 group cursor-pointer disabled:opacity-50">
                <svg wire:loading.remove wire:target="saveAndPreview" class="w-5 h-5 transition-transform duration-300 group-hover:rotate-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <svg wire:loading wire:target="saveAndPreview" class="animate-spin w-5 h-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span class="font-extrabold text-xs uppercase tracking-wider whitespace-nowrap">Preview PDF</span>
            </button>
        </div>

        <script>
            document.addEventListener('livewire:initialized', () => {
                Livewire.on('open-pdf-preview', (event) => {
                    const url = event.url || (Array.isArray(event) ? event[0]?.url : null);
                    if (url) {
                        if (window._pendingPdfWin && !window._pendingPdfWin.closed) {
                            window._pendingPdfWin.location.href = url;
                            window._pendingPdfWin = null;
                        } else {
                            window.open(url, '_blank');
                        }
                    }
                });
            });
        </script>
    @endif

    <style>
        .ck-editor__editable {
            min-height: 200px;
        }
        .custom-scrollbar::-webkit-scrollbar {
            width: 5px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #e2e8f0;
            border-radius: 10px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #cbd5e1;
        }
    </style>

    <script src="https://cdn.ckeditor.com/ckeditor5/41.1.0/classic/ckeditor.js"></script>
    <script>
        // CKEditor is initialized inline on elements using Alpine.js.
    </script>

    <!-- Modal Konfirmasi Membatalkan RPS -->
    <div x-show="showCancelModal" class="fixed inset-0 z-[9999] overflow-y-auto" style="display: none;" x-transition>
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity" @click="showCancelModal = false"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center">
            <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-md border border-slate-100 p-6 space-y-4">
                <div class="flex items-center gap-3">
                    <div class="flex-shrink-0 w-10 h-10 rounded-full bg-amber-100 flex items-center justify-center text-amber-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-extrabold text-base text-slate-800">Konfirmasi Membatalkan</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Apakah Anda yakin ingin membatalkan?</p>
                    </div>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed bg-slate-50 p-3 rounded-xl border border-slate-100">
                    Semua perubahan data yang belum disimpan akan hilang dan Anda akan kembali ke halaman daftar RPS.
                </p>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="showCancelModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl uppercase tracking-wider transition">
                        Tidak, Lanjutkan
                    </button>
                    <button type="button" @click="window.isSubmittingOrCanceling = true; window.location.href = '{{ route('rps.index') }}'" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl uppercase tracking-wider transition shadow-sm">
                        Ya, Batalkan
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
