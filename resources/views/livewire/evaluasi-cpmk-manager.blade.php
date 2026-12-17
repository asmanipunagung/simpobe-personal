<div wire:key="evaluasi-cpmk-main-container" class="p-4 bg-white min-h-screen">

    {{-- NAVIGATION HEADER --}}
    @if($kode_mk && $angkatan)
    <div class="mb-6 print:hidden">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-gray-500 mb-3" aria-label="Breadcrumb">
            <a href="{{ route('dashboard') }}" class="hover:text-indigo-600 transition">Dashboard</a>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <a href="{{ route('portofolio.index') }}" class="hover:text-indigo-600 transition">Menu Portofolio</a>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <a href="{{ route('penilaian.evaluasi_cpmk') }}" class="hover:text-indigo-600 transition">Evaluasi CPMK</a>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <span class="text-indigo-700 font-semibold">Hasil Evaluasi</span>
        </nav>

        {{-- Header Card --}}
        <div class="bg-gradient-to-r from-indigo-600 to-indigo-800 rounded-xl p-5 shadow-md flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-lg font-black text-white tracking-tight">Evaluasi CPMK</h1>
                <p class="text-indigo-200 text-xs mt-0.5 font-medium">
                    {{ $metadata['mata_kuliah'] ?? $kode_mk }}
                    <span class="mx-1 opacity-50">•</span>
                    <span class="font-mono">{{ $kode_mk }}</span>
                    <span class="mx-1 opacity-50">•</span>
                    Angkatan {{ $angkatan }}
                    @if(!empty($metadata['tahun_akademik']))
                        <span class="mx-1 opacity-50">•</span>
                        TA {{ $metadata['tahun_akademik'] }}
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('portofolio.index') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-semibold rounded-lg transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    Kembali ke Menu Portofolio
                </a>

                <button wire:click="$set('confirmingPortofolio', true)"
                    class="inline-flex items-center gap-1.5 px-3 py-2 bg-white text-indigo-700 text-xs font-bold rounded-lg hover:bg-indigo-50 transition shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    {{ $hasPortofolio ? 'Edit Portofolio' : 'Buat Portofolio' }}
                </button>

                @if($hasPortofolio)
                <a href="{{ route('portofolio.download', array_filter(['kode_mk' => $kode_mk, 'angkatan' => $angkatan, 'tahun_akademik' => $metadata['tahun_akademik'] ?? null, 'semester' => $metadata['semester'] ?? null, 'kelas' => $kelas], fn ($v) => $v && $v !== '-')) }}"
                   target="_blank"
                   class="inline-flex items-center gap-1.5 px-3 py-2 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold rounded-lg transition shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Download PDF
                </a>
                @endif

                <button onclick="window.print()"
                    class="inline-flex items-center gap-1.5 px-3 py-2 bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-semibold rounded-lg transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Print
                </button>
            </div>
        </div>
    </div>

    {{-- STATUS & REVISI VERIFIKASI PORTOFOLIO --}}
    @if($hasPortofolio && ($status_kaprodi === 'Ditolak' || $status_dekan === 'Ditolak'))
    <div class="mb-6 bg-rose-50 border-2 border-rose-300 rounded-xl p-4 shadow-sm print:hidden">
        <div class="flex items-start gap-3">
            <div class="p-2 bg-rose-100 rounded-lg text-rose-700 mt-0.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <div class="flex-1">
                <h3 class="text-sm font-bold text-rose-900 flex items-center gap-2">
                    <span>⚠️ Portofolio Memerlukan Revisi</span>
                    @if($status_kaprodi === 'Ditolak')
                        <span class="px-2 py-0.5 bg-rose-200 text-rose-800 rounded text-[10px] uppercase font-extrabold">Ditolak Kaprodi</span>
                    @endif
                    @if($status_dekan === 'Ditolak')
                        <span class="px-2 py-0.5 bg-rose-200 text-rose-800 rounded text-[10px] uppercase font-extrabold">Ditolak Dekan</span>
                    @endif
                </h3>

                @if($status_kaprodi === 'Ditolak' && $catatan_kaprodi)
                    <div class="mt-2 text-xs text-rose-800">
                        <span class="font-semibold text-rose-900">Catatan Kaprodi:</span> {{ $catatan_kaprodi }}
                        @if($verified_kaprodi_at) <span class="text-rose-600 text-[11px] block mt-0.5">Waktu Ditolak: {{ $verified_kaprodi_at }}</span> @endif
                    </div>
                @endif

                @if($status_dekan === 'Ditolak' && $catatan_dekan)
                    <div class="mt-2 text-xs text-rose-800">
                        <span class="font-semibold text-rose-900">Catatan Dekan:</span> {{ $catatan_dekan }}
                        @if($verified_dekan_at) <span class="text-rose-600 text-[11px] block mt-0.5">Waktu Ditolak: {{ $verified_dekan_at }}</span> @endif
                    </div>
                @endif
                <p class="text-[11px] text-rose-700 mt-2 font-medium">Silakan klik tombol <strong>"Edit Portofolio"</strong> untuk memperbarui data sesuai catatan revisi di atas.</p>
            </div>
        </div>
    </div>
    @elseif($hasPortofolio && $status_kaprodi === 'Disetujui' && $status_dekan === 'Disetujui')
    <div class="mb-6 bg-emerald-50 border border-emerald-300 rounded-xl p-4 shadow-sm print:hidden">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-emerald-100 rounded-lg text-emerald-700">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            </div>
            <div>
                <h3 class="text-sm font-bold text-emerald-900">Portofolio Telah Disetujui Sepenuhnya</h3>
                <p class="text-xs text-emerald-700 mt-0.5">
                    Disetujui oleh Kaprodi @if($verified_kaprodi_at) ({{ $verified_kaprodi_at }}) @endif 
                    dan Dekan @if($verified_dekan_at) ({{ $verified_dekan_at }}) @endif.
                </p>
            </div>
        </div>
    </div>
    @endif
    @endif

    {{-- 1. BAGIAN FILTER (Hidden saat print) --}}
    <div class="bg-gray-50 p-6 rounded-xl border mb-8 print:hidden">
        <h2 class="text-lg font-bold mb-4">Filter Evaluasi CPMK</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Angkatan</label>
                <input list="list_angkatan" wire:model="angkatan" 
                    class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 sm:text-sm">
                <datalist id="list_angkatan">
                    @foreach($daftar_angkatan as $th) 
                        <option value="{{ $th }}"> 
                    @endforeach
                </datalist>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Mata Kuliah</label>
                <input list="list_mk" wire:model="kode_mk" 
                    class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 sm:text-sm">
                <datalist id="list_mk">
                    @foreach($daftar_mk as $mk) 
                        <option value="{{ $mk->kode_mk }}">{{ $mk->nama_mk }}</option> 
                    @endforeach
                </datalist>
            </div>

            <div style="padding-top:20px;">
                <button wire:click="cari" class="w-full bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700 transition font-bold shadow-sm">
                    Cari Data
                </button>
            </div>
        </div>
    </div>

    {{-- 2. TAMPILAN DATA (Muncul setelah tombol cari diklik) --}}
    @if($kode_mk && $angkatan)
        {{-- Di sini tempat tabel nilai dan statistik yang sudah kita bahas sebelumnya --}}
        <div class="mt-4">
             <p class="text-sm text-gray-600 italic">Menampilkan data untuk MK: {{ $kode_mk }} Angkatan: {{ $angkatan }} @if($kelas) Kelas: {{ $kelas }} @endif</p>
             {{-- Tambahkan tabel Anda di sini --}}
        </div>
    @endif


        @if($kode_mk && $angkatan && count($students) > 0)
        {{-- TOMBOL PRINT & HEADER LAPORAN --}}
        <div class="flex flex-wrap items-center gap-2 print:hidden mb-6">
            <button wire:click="$set('confirmingPortofolio', true)" 
            class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition shadow-sm">
            <svg class="w-4 h-4 me-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
            {{ $hasPortofolio ? 'Edit Portofolio' : 'Buat Laporan Portofolio' }}
        </button>

        @if($hasPortofolio)
        <a href="{{ route('portofolio.download', array_filter(['kode_mk' => $kode_mk, 'angkatan' => $angkatan, 'tahun_akademik' => $metadata['tahun_akademik'] ?? null, 'semester' => $metadata['semester'] ?? null, 'kelas' => $kelas], fn ($v) => $v && $v !== '-')) }}" 
         target="_blank"
         class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700 shadow-sm">
         <svg class="w-4 h-4 me-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
         Download Portofolio (PDF)
     </a>
     @endif
     
     <div class="flex items-center gap-2 print:hidden">
    {{-- Tombol Print --}}
    <button onclick="window.print()" class="bg-gray-800 text-white px-4 py-2 rounded-md hover:bg-gray-700 transition flex items-center">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
        </svg>
    </button>

    {{-- Tombol Kembali (Dengan Inline Style untuk Memastikan Warna Muncul) --}}
    <a href="{{ route('penilaian.evaluasi_cpmk') }}" 
       style="background-color: #f59e0b;" 
       class="inline-flex items-center px-4 py-2 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:opacity-90 transition shadow-sm">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 me-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        Kembali
    </a>
</div>
</div>

{{-- 2. METADATA --}}
@if(!empty($metadata))
<div class="mb-6 p-4 bg-white rounded-lg border grid grid-cols-1 md:grid-cols-2 gap-2 text-sm shadow-sm border-l-4 border-indigo-500">
    <table class="w-full">
        <tr><td class="font-bold w-40">Semester</td><td>: {{ $metadata['semester'] }}</td></tr>
        <tr><td class="font-bold">Tahun Akademik</td><td>: {{ $metadata['tahun_akademik'] }}</td></tr>
        <tr><td class="font-bold">Mata Kuliah</td><td>: {{ $metadata['mata_kuliah'] }} ({{ $kode_mk }})</td></tr>
        @if(!empty($kelas))
        <tr><td class="font-bold">Kelas</td><td>: Kelas {{ $kelas }}</td></tr>
        @endif
    </table>
    <table class="w-full">
        <tr><td class="font-bold w-40">Dosen Koordinator</td><td>: {{ $metadata['dosen_koordinator'] ?? '-' }}</td></tr>
        <tr>
            <td class="font-bold">Dosen Anggota</td>
            <td>: {{ $metadata['dosen_anggota'] ?? '-' }}
                @if(isset($metadata['dosen_anggota2']) && $metadata['dosen_anggota2'] != '-') , {{ $metadata['dosen_anggota2'] }} @endif
            </td>
        </tr>
        <tr><td class="font-bold">Total Mahasiswa</td><td>: {{ count($students) }} Orang</td></tr>
    </table>
</div>
@endif

{{-- 3. TABEL NILAI PER CPMK --}}
@if($kode_mk && $angkatan && count($students) > 0)

    {{-- TABEL I: SUB CPMK --}}
    <h3 class="text-[11px] font-bold text-gray-700 mb-2 uppercase tracking-tight">I. Evaluasi Nilai Sub-CPMK</h3>
    <div class="overflow-x-auto shadow-sm border border-gray-300 rounded-md mb-6">
        <table class="w-full text-left border-collapse bg-white">
            {{-- Menggunakan bg-blue-600 agar lebih kompatibel dengan build Tailwind standar --}}
            <thead class="bg-blue-600 text-[10px] uppercase text-white font-bold">
                <tr>
                    <th class="py-1 px-2 border border-blue-700 text-center w-8">No</th>
                    <th class="py-1 px-2 border border-blue-700 text-center w-24">NIM</th>
                    <th class="py-1 px-2 border border-blue-700">Nama Mahasiswa</th>
                    @foreach($all_metodes as $m)
                    <th class="py-1 px-2 border border-blue-700 text-center min-w-[50px]">
                        {{ $m->kode_sub_cpmk }}
                    </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="text-[10px]">
                @foreach($students as $index => $s)
                <tr class="border-b hover:bg-blue-50 transition-colors">
                    <td class="py-1 px-2 border text-center text-gray-400">{{ $index + 1 }}</td>
                    <td class="py-1 px-2 border text-center font-mono font-semibold">{{ $s->nim }}</td>
                    <td class="py-1 px-2 border uppercase whitespace-nowrap">{{ $s->nama }}</td>
                    @foreach($all_metodes as $m)
                    <td class="py-1 px-2 border text-center font-bold text-gray-700">
                        {{ number_format($this->hitungNilaiSub($s, $m), 2) }}
                    </td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- TABEL II: CPMK --}}
    <h3 class="text-[11px] font-bold text-gray-700 mb-2 uppercase tracking-tight">II. Rekapitulasi Ketercapaian CPMK</h3>
    <div class="overflow-x-auto shadow-sm border border-gray-300 rounded-md mb-10">
        <table class="w-full text-left border-collapse bg-white">
            {{-- Biru sedikit lebih gelap untuk membedakan dengan Tabel I --}}
           <thead class="bg-blue-600 text-[10px] uppercase text-white font-bold">   
                <tr>
                    <th class="py-1 px-2 border border-blue-900 text-center w-8">No</th>
                    <th class="py-1 px-2 border border-blue-900 text-center w-24">NIM</th>
                    <th class="py-1 px-2 border border-blue-900">Nama Mahasiswa</th>
                    @foreach($list_cpmk as $c)
                    <th class="py-1 px-2 border border-blue-900 text-center">
                        <div>{{ $c->kode_cpl }}</div>
                        <div class="text-[8px] font-normal opacity-80">({{ $c->kode_cpmk }})</div>
                    </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="text-[10px]">
                @foreach($students as $index => $s)
                <tr class="border-b hover:bg-blue-50 transition-colors">
                    <td class="py-1 px-2 border text-center text-gray-400">{{ $index + 1 }}</td>
                    <td class="py-1 px-2 border text-center font-mono font-semibold">{{ $s->nim }}</td>
                    <td class="py-1 px-2 border uppercase whitespace-nowrap">{{ $s->nama ?? '-' }}</td>
                    @foreach($list_cpmk as $c)
                        @php 
                            $nilaiCpmk = $this->hitungNilai($s, $c->kode_cpmk);
                            $status = $this->getKetercapaian($nilaiCpmk);
                        @endphp
                        <td class="py-1 px-2 border text-center">
                            <div class="font-bold text-gray-800">{{ number_format($nilaiCpmk, 2) }}</div>
                            <div class="{{ $status['color'] }} text-[6px] font-black leading-none">{{ $status['label'] }}</div>
                        </td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

@endif

{{-- 4. VISUALISASI GRAFIK PER CPMK --}}
<div class="mt-8">
    <h3 class="text-[10px] font-black text-gray-400 uppercase mb-5 tracking-[0.2em] text-center italic">Grafik Ketercapaian per Indikator CPMK</h3>
    <div class="space-y-6">
        @foreach($list_cpmk as $c)
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm hover:shadow-md transition">
            <!-- Header Card -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b border-gray-100 pb-3 mb-4">
                <div class="flex items-center gap-2">
                    <span class="font-black text-indigo-700 text-sm">{{ $c->kode_cpmk }}</span>
                    <span class="text-[9px] bg-indigo-50 px-2 py-0.5 rounded-full font-bold text-indigo-600 border border-indigo-100 uppercase tracking-wider">{{ $c->kode_cpl }}</span>
                </div>
                
                <!-- Stats Badges -->
                <div class="flex flex-wrap gap-1.5 justify-center md:justify-end">
                    <div class="flex items-center px-2 py-0.5 bg-green-50 border border-green-200 rounded text-[9px] font-bold text-green-700">
                        Tinggi: {{ $stats[$c->kode_cpmk]['Tinggi'] }}
                    </div>
                    <div class="flex items-center px-2 py-0.5 bg-emerald-50 border border-emerald-200 rounded text-[9px] font-bold text-emerald-700">
                        Sedang: {{ $stats[$c->kode_cpmk]['Sedang'] }}
                    </div>
                    <div class="flex items-center px-2 py-0.5 bg-amber-50 border border-amber-200 rounded text-[9px] font-bold text-amber-700">
                        Rendah: {{ $stats[$c->kode_cpmk]['Rendah'] }}
                    </div>
                    <div class="flex items-center px-2 py-0.5 bg-red-50 border border-red-200 rounded text-[9px] font-bold text-red-700">
                        Tidak Tercapai: {{ $stats[$c->kode_cpmk]['Tidak Tercapai'] }}
                    </div>
                </div>
            </div>

            <!-- Charts Container -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-center">
                <!-- Bar Chart -->
                <div class="border border-gray-100 rounded-xl p-4 bg-gray-50/30">
                    <h4 class="text-[10px] font-bold text-gray-500 uppercase tracking-wider text-center mb-3">Grafik Batang Ketercapaian</h4>
                    <div style="height: 220px;" wire:ignore>
                        <canvas id="chart-{{ $c->kode_cpmk }}"></canvas>
                    </div>
                </div>
                
                <!-- Radar Chart -->
                <div class="border border-gray-100 rounded-xl p-4 bg-gray-50/30">
                    <h4 class="text-[10px] font-bold text-gray-500 uppercase tracking-wider text-center mb-3">Grafik Radar (Spider Web)</h4>
                    <div style="height: 220px;" wire:ignore>
                        <canvas id="radar-{{ $c->kode_cpmk }}"></canvas>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>

@elseif($kode_mk && $angkatan)
<div class="text-center py-20 bg-gray-50 border-2 border-dashed rounded-xl mt-6">
    <p class="text-gray-400 font-medium">Data tidak ditemukan untuk Angkatan {{ $angkatan }} dan MK {{ $kode_mk }}.</p>
</div>
@else
<div class="text-center py-20 bg-gray-50 border-2 border-dashed rounded-xl mt-6">
    <p class="text-gray-400 font-medium italic">Silakan pilih Angkatan dan Mata Kuliah, lalu klik "Cari Data" untuk melihat evaluasi.</p>
</div>
@endif

<style>
    @media print {
        .print\:hidden { display: none !important; }
        body { padding: 0; margin: 0; background: white; }
        .shadow-md, .shadow-sm { box-shadow: none !important; border: 1px solid #ddd !important; }
    }
</style>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.ckeditor.com/ckeditor5/41.1.0/classic/ckeditor.js" data-navigate-once></script>
{{-- Plugin datalabels biasanya kurang terbaca di Radar, tapi tetap saya sertakan jika Anda ingin --}}
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>

<script>
    function initCharts() {
        const stats = @json($stats);
        const labels = ['Tinggi', 'Sedang', 'Rendah', 'Tidak Tercapai'];
        // Warna solid untuk Bar
        const colors = ['#059669', '#10B981', '#D97706', '#DC2626'];
        // Warna transparan untuk Radar Area
        const radarColor = 'rgba(79, 70, 229, 0.2)'; 
        const radarBorder = 'rgba(79, 70, 229, 1)';

        let totalTinggi = 0, totalSedang = 0, totalRendah = 0, totalTidak = 0;

    /* ===============================
       1. BAR CHART PER CPMK (AS IS)
    =============================== */
        Object.keys(stats).forEach(id => {
            const ctx = document.getElementById(`chart-${id}`);
            if (!ctx) return;

            totalTinggi += stats[id]['Tinggi'] || 0;
            totalSedang += stats[id]['Sedang'] || 0;
            totalRendah += stats[id]['Rendah'] || 0;
            totalTidak += stats[id]['Tidak Tercapai'] || 0;

            let existingChart = Chart.getChart(ctx);
            if (existingChart) existingChart.destroy();

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['T', 'S', 'R', 'TT'],
                    datasets: [{
                        data: [
                            stats[id]['Tinggi'] || 0,
                            stats[id]['Sedang'] || 0,
                            stats[id]['Rendah'] || 0,
                            stats[id]['Tidak Tercapai'] || 0
                        ],
                        backgroundColor: colors,
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 8 } } },
                        x: { ticks: { font: { size: 9, weight: 'bold' } } }
                    }
                }
            });
        });

    /* ===============================
       2. RADAR CHART PER CPMK (MODIFIED)
    =============================== */
        Object.keys(stats).forEach(id => {
            const ctxRadarCPMK = document.getElementById(`radar-${id}`);
            if (!ctxRadarCPMK) return;

            let radarExist = Chart.getChart(ctxRadarCPMK);
            if (radarExist) radarExist.destroy();

            new Chart(ctxRadarCPMK, {
                type: 'radar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Jumlah Mahasiswa',
                        data: [
                            stats[id]['Tinggi'] || 0,
                            stats[id]['Sedang'] || 0,
                            stats[id]['Rendah'] || 0,
                            stats[id]['Tidak Tercapai'] || 0
                        ],
                        fill: true,
                        backgroundColor: radarColor,
                        borderColor: radarBorder,
                        pointBackgroundColor: radarBorder,
                        pointBorderColor: '#fff',
                        pointHoverBackgroundColor: '#fff',
                        pointHoverBorderColor: radarBorder
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        datalabels: { display: false } // Radar lebih bersih tanpa datalabels
                    },
                    scales: {
                        r: {
                            angleLines: { display: true },
                            suggestedMin: 0,
                            ticks: { stepSize: 1, font: { size: 8 } },
                            pointLabels: { font: { size: 10, weight: 'bold' } }
                        }
                    }
                }
            });
        });

    /* ===============================
       3. PIE AKUMULASI (AS IS)
    =============================== */
        const ctxPie = document.getElementById('cpmkChartPie');
        if (ctxPie) {
            let pieTotal = Chart.getChart(ctxPie);
            if (pieTotal) pieTotal.destroy();

            new Chart(ctxPie, {
                type: 'pie',
                data: {
                    labels: labels,
                    datasets: [{
                        data: [totalTinggi, totalSedang, totalRendah, totalTidak],
                        backgroundColor: colors,
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                plugins: [ChartDataLabels],
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        datalabels: {
                            color: '#fff',
                            formatter: (val, ctx) => {
                                const sum = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                return val > 0 ? ((val / sum) * 100).toFixed(1) + '%' : '';
                            }
                        }
                    }
                }
            });
        }
    }

    document.addEventListener('DOMContentLoaded', initCharts);
    document.addEventListener('livewire:navigated', initCharts);
    window.addEventListener('render-charts', initCharts);
</script>

{{-- MODAL PORTOFOLIO --}}
<x-dialog-modal wire:model="confirmingPortofolio">
    <x-slot name="title">
        <div class="flex flex-col">
            <div class="flex items-center gap-2 text-indigo-600 uppercase tracking-widest text-sm font-bold">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <span>{{ $hasPortofolio ? 'Edit' : 'Buat' }} Laporan Portofolio Mata Kuliah</span>
            </div>
            <div class="mt-1 text-[10px] text-gray-500 font-medium lowercase">
                Otoritas Prodi: <span class="font-bold text-red-500 uppercase">{{ Auth::user()->profil->prodi ?? 'PRODI TIDAK TERDETEKSI' }}</span>
            </div>
        </div>
    </x-slot>

    <x-slot name="content">
        <div class="space-y-6">
            {{-- Session Alerts --}}
            @if (session()->has('error'))
            <div x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'start' })" class="p-3.5 bg-red-100 border border-red-300 rounded-lg text-red-700 text-xs font-bold flex items-center gap-2">
                <svg class="w-4 h-4 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
            @endif

            @if (session()->has('message'))
            <div x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'start' })" class="p-3.5 bg-emerald-50 border border-emerald-300 rounded-lg text-emerald-800 text-xs font-bold flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ session('message') }}</span>
            </div>
            @endif

            {{-- Revision Alert Banner if Rejected --}}
            @if(($status_kaprodi ?? '') === 'Ditolak' || ($status_dekan ?? '') === 'Ditolak')
            <div class="p-4 bg-rose-50 border border-rose-200 rounded-xl text-xs shadow-xs">
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <div class="flex items-center gap-2 text-rose-800 font-extrabold uppercase text-[11px]">
                        <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        <span>Portofolio Memerlukan Perbaikan / Revisi</span>
                    </div>
                    <span class="px-2 py-0.5 rounded text-[9px] font-black bg-rose-100 text-rose-800 border border-rose-300 uppercase">Status: Ditolak</span>
                </div>
                <div class="text-[11px] text-rose-900 bg-white/80 p-3 rounded-lg border border-rose-200/80 mb-3 font-medium whitespace-pre-line">
                    <strong class="text-rose-700 block mb-0.5">Catatan Perbaikan dari Verifikator:</strong>
                    {{ $catatan_kaprodi ?: ($catatan_dekan ?: 'Mohon perbaiki data portofolio sesuai arahan Kaprodi/Dekan.') }}
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-[11px] text-rose-700 bg-rose-100/50 p-2.5 rounded-lg">
                    <span>Menyimpan draf tidak otomatis mengubah status. Setelah seluruh revisi selesai, klik <strong>"Tandai & Ajukan Ulang"</strong>.</span>
                    <button type="button" 
                            wire:click="submitPortofolioRevision" 
                            wire:loading.attr="disabled"
                            wire:confirm="Apakah Anda yakin telah menyelesaikan seluruh perbaikan dan ingin mengajukan ulang portofolio ini?"
                            class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg text-xs transition shadow-xs cursor-pointer shrink-0">
                        Tandai & Ajukan Ulang
                    </button>
                </div>
            </div>
            @endif

            {{-- Validation Errors Alert Banner --}}
            @if ($errors->any())
            <div x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'start' })" class="p-3.5 bg-red-50 border border-red-200 rounded-lg text-red-700 text-xs">
                <div class="font-bold uppercase tracking-wide mb-1 flex items-center gap-1.5 text-red-800">
                    <svg class="w-4 h-4 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Form Belum Lengkap / Terjadi Kesalahan Validasi:</span>
                </div>
                <ul class="list-disc list-inside space-y-0.5 ml-1 text-[11px]">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            {{-- Dummy Data Toggle --}}
            <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 flex items-start gap-3">
                <div class="flex items-center h-5 mt-0.5">
                    <input id="dummy_toggle" type="checkbox" wire:model.live="useDummyData"
                        class="w-4 h-4 rounded border-amber-300 text-amber-500 shadow-sm focus:ring-amber-400">
                </div>
                <div>
                    <label for="dummy_toggle" class="text-xs font-bold text-amber-800 uppercase tracking-wide cursor-pointer">
                        Isi Data Otomatis
                    </label>
                    <p class="text-[10px] text-amber-600 mt-0.5">
                        Centang untuk mengisi/memperbarui seluruh form (Link Drive, Integrasi, Refleksi & Rencana Perbaikan) secara otomatis.
                        @if($hasPortofolio)<span class="font-bold text-amber-700">(Bisa digunakan saat edit. Hapus centang untuk mengembalikan data tersimpan)</span>@endif
                    </p>
                </div>
            </div>

            {{-- Info Mata Kuliah --}}
            <div class="bg-gray-100 p-3 rounded border border-gray-200 text-[11px]">
                <span class="text-indigo-700 font-bold uppercase">Mata Kuliah:</span> 
                <span class="text-gray-700 font-semibold">{{ $metadata['mata_kuliah'] ?? '-' }} ({{ $kode_mk }})</span>
            </div>

            {{-- 1. PENETAPAN --}}
            <div class="bg-indigo-50 p-3 rounded border border-indigo-100">
                <h3 class="text-[11px] font-black text-indigo-700 mb-3 tracking-widest uppercase">1. PENETAPAN</h3>
                <div>
                    <x-label value="Link URL RPS (Opsional)" class="text-[10px] uppercase font-bold text-gray-500" />
                    <x-input type="url" class="w-full mt-1 text-sm" wire:model="link_rps" placeholder="https://... (opsional)" />
                    <x-input-error for="link_rps" class="mt-1" />
                </div>
            </div>

            {{-- 2. PELAKSANAAN --}}
            <div class="bg-indigo-50 p-3 rounded border border-indigo-100">
                <h3 class="text-[11px] font-black text-indigo-700 mb-3 tracking-widest uppercase">2. PELAKSANAAN</h3>
                <div class="space-y-4">
                    {{-- Link Jurnal --}}
                    <div>
                        <x-label value="Link Jurnal Pengajaran (Opsional)" class="text-[10px] uppercase font-bold text-gray-500" />
                        <x-input type="url" class="w-full mt-1 text-sm" wire:model="lik_jurnal_pengajaran" placeholder="https://... (opsional)" />
                        <x-input-error for="lik_jurnal_pengajaran" class="mt-1" />
                    </div>

                    {{-- Checkbox Integrasi Menggunakan Alpine.js --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        {{-- Integrasi Penelitian --}}
                        <div x-data="{ open: @entangle('has_penelitian') }" class="bg-white p-2 rounded border border-indigo-200">
                            <label class="flex items-center space-x-2 cursor-pointer">
                                <input type="checkbox" x-model="open" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                <span class="text-[10px] uppercase font-bold text-gray-600">Integrasi Penelitian</span>
                            </label>
                            <div x-show="open" x-transition class="mt-2">
                                <x-input type="text" class="w-full text-xs" wire:model="integrasi_penelitian" placeholder="Input Judul Penelitian..." />
                                <x-input-error for="integrasi_penelitian" class="mt-1" />
                            </div>
                        </div>

                        {{-- Integrasi Pengabmas --}}
                        <div x-data="{ open: @entangle('has_pengabmas') }" class="bg-white p-2 rounded border border-indigo-200">
                            <label class="flex items-center space-x-2 cursor-pointer">
                                <input type="checkbox" x-model="open" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                <span class="text-[10px] uppercase font-bold text-gray-600">Integrasi Pengabmas</span>
                            </label>
                            <div x-show="open" x-transition class="mt-2">
                                <x-input type="text" class="w-full text-xs" wire:model="integrasi_pengabmas" placeholder="Input Judul Pengabmas..." />
                                <x-input-error for="integrasi_pengabmas" class="mt-1" />
                            </div>
                        </div>
                    </div>

                    {{-- Presensi & Bahan Ajar --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-label value="Link Presensi Mahasiswa (Opsional)" class="text-[10px] uppercase font-bold text-gray-500" />
                            <x-input type="url" class="w-full mt-1 text-sm" wire:model="link_presensi_kehadiran_mahasiswa" placeholder="https://... (opsional)" />
                            <x-input-error for="link_presensi_kehadiran_mahasiswa" class="mt-1" />
                        </div>
                        <div>
                            <x-label value="Link Bahan Ajar (Opsional)" class="text-[10px] uppercase font-bold text-gray-500" />
                            <x-input type="url" class="w-full mt-1 text-sm" wire:model="link_bahan_ajar" placeholder="https://... (opsional)" />
                            <x-input-error for="link_bahan_ajar" class="mt-1" />
                        </div>
                    </div>

                    {{-- Analisis Soal & Sampel Pekerjaan --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-label value="Link Analisis Soal (Opsional)" class="text-[10px] uppercase font-bold text-gray-500" />
                            <x-input type="url" class="w-full mt-1 text-sm" wire:model="link_analisis_soal" placeholder="https://... (opsional)" />
                            <x-input-error for="link_analisis_soal" class="mt-1" />
                        </div>
                        <div>
                            <x-label value="Link Sampel Pekerjaan Mahasiswa (Opsional)" class="text-[10px] uppercase font-bold text-gray-500" />
                            <x-input type="url" class="w-full mt-1 text-sm" wire:model="link_sampel_pekerjaan_mahasiswa" placeholder="https://... (opsional)" />
                            <x-input-error for="link_sampel_pekerjaan_mahasiswa" class="mt-1" />
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. EVALUASI --}}
            <div class="bg-indigo-50 p-3 rounded border border-indigo-100">
                <h3 class="text-[11px] font-black text-indigo-700 mb-3 tracking-widest uppercase">3. EVALUASI</h3>
                <div>
                    <x-label value="Link Nilai Panjang (Opsional)" class="text-[10px] uppercase font-bold text-gray-500" />
                    <x-input type="url" class="w-full mt-1 text-sm" wire:model="link_nilai_panjang" placeholder="https://... (opsional)" />
                    <x-input-error for="link_nilai_panjang" class="mt-1" />
                </div>
            </div>

            {{-- 4. PENGENDALIAN DAN PENINGKATAN --}}
            <div class="bg-indigo-50 p-3 rounded border border-indigo-100">
                <h3 class="text-[11px] font-black text-indigo-700 mb-3 tracking-widest uppercase">4. PENGENDALIAN & PENINGKATAN</h3>
                
                @forelse($list_cpmk as $c)
                <div class="mb-4 p-3 bg-white rounded-lg border border-gray-200" wire:key="cpmk-input-card-{{ $c->kode_cpmk }}">
                    <div class="font-bold text-gray-700 text-[10px] mb-2 uppercase italic">
                        {{ $c->kode_cpmk }} : {{ $c->cpmk->deskripsi_cpmk ?? '' }}
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="text-[9px] font-bold uppercase text-gray-500 mb-1 block">Refleksi &amp; Analisis</label>
                            <div wire:ignore
                                 x-data="{ value: @entangle('cpmk_inputs.' . $c->kode_cpmk . '.refleksi') }"
                                 x-init="
                                     const initEditorRef = () => {
                                         if (typeof ClassicEditor === 'undefined') {
                                             setTimeout(initEditorRef, 100);
                                             return;
                                         }
                                         if ($refs.editorRefleksi._ckeditor) {
                                             return;
                                         }
                                         ClassicEditor.create($refs.editorRefleksi, {
                                             toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'undo', 'redo']
                                         }).then(editor => {
                                             $refs.editorRefleksi._ckeditor = editor;
                                             let isUpdating = false;
                                             
                                             editor.setData(value || '');
                                             
                                             editor.model.document.on('change:data', () => {
                                                 if (!isUpdating) {
                                                     isUpdating = true;
                                                     value = editor.getData();
                                                     isUpdating = false;
                                                 }
                                             });
                                             
                                             $watch('value', val => {
                                                 if (!isUpdating && editor.getData() !== (val || '')) {
                                                     isUpdating = true;
                                                     editor.setData(val || '');
                                                     isUpdating = false;
                                                 }
                                             });
                                         }).catch(error => {
                                             console.error('CKEditor Refleksi Error:', error);
                                         });
                                     };
                                     initEditorRef();
                                 ">
                                <textarea x-ref="editorRefleksi" id="refleksi-{{ $c->kode_cpmk }}" 
                                    placeholder="Tulis refleksi dan analisis hasil pembelajaran..." 
                                    class="w-full text-xs border-gray-300 rounded-md shadow-sm focus:border-indigo-500" rows="4"></textarea>
                            </div>
                            <x-input-error for="cpmk_inputs.{{ $c->kode_cpmk }}.refleksi" class="mt-1" />
                        </div>
                        <div>
                            <label class="text-[9px] font-bold uppercase text-gray-500 mb-1 block">Rencana Perbaikan</label>
                            <div wire:ignore
                                 x-data="{ value: @entangle('cpmk_inputs.' . $c->kode_cpmk . '.perbaikan') }"
                                 x-init="
                                     const initEditorPer = () => {
                                         if (typeof ClassicEditor === 'undefined') {
                                             setTimeout(initEditorPer, 100);
                                             return;
                                         }
                                         if ($refs.editorPerbaikan._ckeditor) {
                                             return;
                                         }
                                         ClassicEditor.create($refs.editorPerbaikan, {
                                             toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'undo', 'redo']
                                         }).then(editor => {
                                             $refs.editorPerbaikan._ckeditor = editor;
                                             let isUpdating = false;
                                             
                                             editor.setData(value || '');
                                             
                                             editor.model.document.on('change:data', () => {
                                                 if (!isUpdating) {
                                                     isUpdating = true;
                                                     value = editor.getData();
                                                     isUpdating = false;
                                                 }
                                             });
                                             
                                             $watch('value', val => {
                                                 if (!isUpdating && editor.getData() !== (val || '')) {
                                                     isUpdating = true;
                                                     editor.setData(val || '');
                                                     isUpdating = false;
                                                 }
                                             });
                                         }).catch(error => {
                                             console.error('CKEditor Perbaikan Error:', error);
                                         });
                                     };
                                     initEditorPer();
                                 ">
                                <textarea x-ref="editorPerbaikan" id="perbaikan-{{ $c->kode_cpmk }}" 
                                    placeholder="Tulis rencana perbaikan untuk semester berikutnya..." 
                                    class="w-full text-xs border-gray-300 rounded-md shadow-sm focus:border-indigo-500" rows="4"></textarea>
                            </div>
                            <x-input-error for="cpmk_inputs.{{ $c->kode_cpmk }}.perbaikan" class="mt-1" />
                        </div>
                    </div>
                </div>
                @empty
                <div class="p-3 text-xs text-amber-700 bg-amber-50 rounded border border-amber-200 italic">
                    Belum ada CPMK yang terelasi dengan Mata Kuliah ini ({{ $kode_mk }}). Pastikan pemetaan Relasi CPMK sudah diatur.
                </div>
                @endforelse
            </div>
        </div>
    </x-slot>

    <x-slot name="footer">
        <x-input-error for="metadata" class="mr-auto" />
        <x-secondary-button wire:click="$set('confirmingPortofolio', false)" wire:loading.attr="disabled" wire:target="savePortofolio, submitPortofolioRevision">
            Batal
        </x-secondary-button>

        <button type="button"
            wire:click="savePortofolio" 
            wire:loading.attr="disabled"
            wire:target="savePortofolio, submitPortofolioRevision"
            class="ml-2 inline-flex items-center px-4 py-2 bg-slate-700 hover:bg-slate-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest transition shadow-sm disabled:opacity-50">
            <span wire:loading.remove wire:target="savePortofolio">Simpan Draf</span>
            <span wire:loading wire:target="savePortofolio" class="inline-flex items-center gap-1.5">
                <svg class="animate-spin h-3.5 w-3.5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Menyimpan...
            </span>
        </button>

        @if(($status_kaprodi ?? '') === 'Ditolak' || ($status_dekan ?? '') === 'Ditolak')
        <button type="button"
            wire:click="submitPortofolioRevision" 
            wire:loading.attr="disabled"
            wire:target="submitPortofolioRevision"
            wire:confirm="Apakah Anda yakin telah menyelesaikan seluruh perbaikan dan ingin mengajukan ulang portofolio ini?"
            class="ml-2 inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest transition shadow-sm disabled:opacity-50">
            <span wire:loading.remove wire:target="submitPortofolioRevision">Tandai Selesai & Ajukan Ulang</span>
            <span wire:loading wire:target="submitPortofolioRevision" class="inline-flex items-center gap-1.5">
                <svg class="animate-spin h-3.5 w-3.5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Mengajukan Ulang...
            </span>
        </button>
        @endif
    </x-slot>
</x-dialog-modal>
    </div>
    </div>