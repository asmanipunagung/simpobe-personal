<div>
    <style>
        @media print {
            .no-print { display: none !important; }
            .print-only { display: block !important; }
            body { background-color: white !important; padding: 0 !important; }
            .shadow-xl { shadow: none !important; border: 1px solid #ddd; }
        }
    </style>

    <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-800 border-b-2 border-blue-500 pb-2">Ketercapaian CPL Mahasiswa</h2>
            
            @if(count($search_results) > 0)
                <a href="{{ route('cpl.ketercapaian.pdf', array_merge(['angkatan' => $angkatan, 'kurikulum_id' => $kurikulumId, 'search' => $search], $kelas ? ['kelas' => $kelas] : [])) }}" 
                   target="_blank" 
                   class="no-print inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700 transition shadow-md gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    DOWNLOAD PDF
                </a>
            @endif
        </div>

        @if(config('simpobe.personal_mode'))
            <div class="mb-4 px-4 py-2.5 rounded-lg border border-amber-300 bg-amber-50 text-amber-900 text-xs font-medium">
                <strong>Mode Personal (Capaian CPL Parsial):</strong> Rekap ini merepresentasikan capaian CPL dari mata kuliah yang Anda ampu pada periode terpilih.
            </div>
        @endif

        @include('livewire.partials._kurikulum-selector')

        <div class="no-print grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4 mb-8 bg-gray-50 p-6 rounded-xl border border-gray-200 shadow-sm">
            <div>
                <x-label value="Angkatan" class="font-bold mb-1" />
                <select wire:model="angkatan" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                    <option value="">-- Pilih --</option>
                    @foreach($options_angkatan as $year) <option value="{{ $year }}">{{ $year }}</option> @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Program Studi</label>
                <select wire:model="prodi" 
                        disabled 
                        class="mt-1 block w-full bg-gray-100 border-gray-300 rounded-md shadow-sm focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm cursor-not-allowed">
                    @foreach($options_prodi as $p)
                        <option value="{{ $p }}">{{ $p }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">*Prodi terkunci sesuai profil login Anda.</p>
            </div>

            <div>
                <x-label value="Kelas (Opsional)" class="font-bold mb-1" />
                <select wire:model="kelas" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                    <option value="">-- Semua Kelas --</option>
                    @foreach($options_kelas as $k)
                        <option value="{{ $k }}">Kelas {{ $k }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-label value="Cari Mahasiswa (Nama/NIM)" class="font-bold mb-1" />
                <x-input type="text" wire:model.live="search" placeholder="Tidak wajib diisi ..." class="mt-1 block w-full" />
            </div>

            <div>
                <div class="h-5 mb-1"></div>
                <button wire:click="cari" class="mt-1 w-full inline-flex justify-center items-center px-4 py-2.5 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition shadow-md">
                    Tampilkan
                </button>
            </div>
        </div>

        <div class="hidden print-only mb-4 text-center">
            <h1 class="text-xl font-bold uppercase">Laporan Ketercapaian CPL Mahasiswa</h1>
            <p>Angkatan: {{ $angkatan }} | Prodi: {{ $prodi }}@if(!empty($kelas)) | Kelas: {{ $kelas }}@endif</p>
            <hr class="mt-2 border-black">
        </div>

        <div class="overflow-x-auto border border-gray-200 rounded-lg">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="px-3 py-3 text-center text-xs font-bold text-gray-700 uppercase border-r w-12">No</th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r">NIM</th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r">Nama</th>
                        @foreach($list_cpl as $cpl)
                            <th class="px-2 py-3 text-center text-xs font-bold text-blue-800 uppercase border-r bg-blue-50">
                                {{ $cpl->kode_cpl }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($search_results as $index => $mhs)
                        <tr class="hover:bg-blue-50 transition">
                            <td class="px-3 py-3 text-center text-sm font-medium text-gray-500 border-r">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900 border-r">{{ $mhs['nim'] }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 border-r">{{ $mhs['nama'] }}</td>
                            @foreach($list_cpl as $cpl)
                                <td class="px-2 py-3 whitespace-nowrap text-sm text-center border-r font-mono">
                                    @php $val = $mhs['cpl'][$cpl->kode_cpl]; @endphp
                                    <span class="{{ $val != '-' && $val < 40 ? 'text-red-600 font-bold' : 'text-gray-800' }}">
                                        {{ $val }}
                                    </span>
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 3 + count($list_cpl) }}" class="px-4 py-16 text-center text-gray-400 italic">
                                Data tidak ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-8">
    {{-- Grafik Batang --}}
    <div class="bg-white p-4 border border-gray-200 rounded-lg shadow-sm">
        <h3 class="text-sm font-bold text-gray-700 mb-4 uppercase">Grafik Batang Ketercapaian CPL (%)</h3>
        <div style="height: 350px;" wire:ignore>
            <canvas id="barCpl"></canvas>
        </div>
    </div>

    {{-- Grafik Radar --}}
    <div class="bg-white p-4 border border-gray-200 rounded-lg shadow-sm">
        <h3 class="text-sm font-bold text-gray-700 mb-4 uppercase">Radar Ketercapaian CPL</h3>
        <div style="height: 350px;" wire:ignore>
            <canvas id="radarCpl"></canvas>
        </div>
    </div>
</div>

{{-- Poin Analisis Ketercapaian CPL Mahasiswa --}}
@if(!empty($analisisData['summary']) && $analisisData['summary']['total_mahasiswa'] > 0)
<div class="mt-10 pt-8 border-t border-gray-200 no-print">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h3 class="text-xl font-extrabold text-slate-800 flex items-center gap-2">
                <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                Poin Analisis Ketercapaian CPL Mahasiswa
            </h3>
            <p class="text-xs text-gray-500 mt-1">Laporan evaluasi komprehensif ketercapaian Capaian Pembelajaran Lulusan (CPL) per angkatan.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="px-3 py-1 bg-indigo-50 border border-indigo-200 text-indigo-700 text-xs font-bold rounded-full">
                Angkatan {{ $angkatan }}
            </span>
            <span class="px-3 py-1 bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold rounded-full">
                {{ $analisisData['summary']['total_mahasiswa'] }} Mahasiswa Evaluasi
            </span>
        </div>
    </div>

    {{-- Metric Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        {{-- Rata-rata CPL --}}
        <div class="p-4 bg-gradient-to-br from-indigo-50 to-blue-50 border border-indigo-100 rounded-xl shadow-xs">
            <div class="text-xs font-bold text-indigo-700 uppercase tracking-wider mb-1">Rata-Rata CPL Prodi</div>
            <div class="text-3xl font-black text-indigo-900">{{ $analisisData['summary']['rata_rata_keseluruhan'] }} <span class="text-xs font-semibold text-indigo-600">/ 100</span></div>
            <div class="mt-2 text-[11px] font-bold text-indigo-800 flex items-center gap-1">
                <span>Kategori:</span>
                <span class="px-2 py-0.5 bg-white rounded border border-indigo-200 shadow-2xs">{{ $analisisData['summary']['kategori_keseluruhan'] }}</span>
            </div>
        </div>

        {{-- CPL Tertinggi --}}
        <div class="p-4 bg-gradient-to-br from-emerald-50 to-teal-50 border border-emerald-100 rounded-xl shadow-xs">
            <div class="text-xs font-bold text-emerald-700 uppercase tracking-wider mb-1">CPL Capaian Tertinggi</div>
            <div class="text-2xl font-black text-emerald-900 flex items-baseline gap-2">
                <span>{{ $analisisData['summary']['cpl_tertinggi']['kode_cpl'] ?? '-' }}</span>
                <span class="text-lg font-bold text-emerald-700">({{ $analisisData['summary']['cpl_tertinggi']['rata_rata'] ?? 0 }})</span>
            </div>
            <div class="mt-2 text-[11px] text-emerald-800 truncate" title="{{ $analisisData['summary']['cpl_tertinggi']['deskripsi_cpl'] ?? '' }}">
                {{ $analisisData['summary']['cpl_tertinggi']['deskripsi_cpl'] ?? '-' }}
            </div>
        </div>

        {{-- CPL Terendah --}}
        <div class="p-4 bg-gradient-to-br from-rose-50 to-amber-50 border border-rose-100 rounded-xl shadow-xs">
            <div class="text-xs font-bold text-rose-700 uppercase tracking-wider mb-1">CPL Perlu Perhatian</div>
            <div class="text-2xl font-black text-rose-900 flex items-baseline gap-2">
                <span>{{ $analisisData['summary']['cpl_terendah']['kode_cpl'] ?? '-' }}</span>
                <span class="text-lg font-bold text-rose-700">({{ $analisisData['summary']['cpl_terendah']['rata_rata'] ?? 0 }})</span>
            </div>
            <div class="mt-2 text-[11px] text-rose-800 truncate" title="{{ $analisisData['summary']['cpl_terendah']['deskripsi_cpl'] ?? '' }}">
                {{ $analisisData['summary']['cpl_terendah']['deskripsi_cpl'] ?? '-' }}
            </div>
        </div>

        {{-- Tingkat Ketuntasan --}}
        <div class="p-4 bg-gradient-to-br from-slate-50 to-gray-100 border border-slate-200 rounded-xl shadow-xs">
            <div class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Ketuntasan CPL (≥40)</div>
            <div class="text-3xl font-black text-slate-900">{{ $analisisData['summary']['persentase_kelulusan_cpl'] }}%</div>
            <div class="mt-2 text-[11px] font-bold text-slate-700">
                {{ $analisisData['summary']['tuntas_cpl_count'] }} dari {{ $analisisData['summary']['total_cpl'] }} CPL Memenuhi Target
            </div>
        </div>
    </div>

    {{-- Distribusi Capaian Mahasiswa --}}
    <div class="bg-white p-5 border border-gray-200 rounded-xl shadow-xs mb-8">
        <h4 class="text-sm font-bold text-gray-800 uppercase mb-3 flex items-center gap-2">
            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            Distribusi Tingkat Ketercapaian Mahasiswa
        </h4>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- 1. Tinggi (80 - 100) -->
            <div class="p-3.5 bg-emerald-50/70 border border-emerald-200 rounded-lg">
                <div class="flex justify-between items-center mb-1 text-xs font-bold text-emerald-800">
                    <span>Tinggi (80 - 100)</span>
                    <span>{{ $analisisData['distribusi_mhs']['tinggi']['count'] }} Mhs ({{ $analisisData['distribusi_mhs']['tinggi']['percent'] }}%)</span>
                </div>
                <div class="w-full bg-emerald-200 h-2 rounded-full overflow-hidden">
                    <div class="bg-emerald-600 h-full rounded-full" style="width: {{ $analisisData['distribusi_mhs']['tinggi']['percent'] }}%"></div>
                </div>
            </div>

            <!-- 2. Sedang (60 - 79) -->
            <div class="p-3.5 bg-blue-50/70 border border-blue-200 rounded-lg">
                <div class="flex justify-between items-center mb-1 text-xs font-bold text-blue-800">
                    <span>Sedang (60 - 79)</span>
                    <span>{{ $analisisData['distribusi_mhs']['sedang']['count'] }} Mhs ({{ $analisisData['distribusi_mhs']['sedang']['percent'] }}%)</span>
                </div>
                <div class="w-full bg-blue-200 h-2 rounded-full overflow-hidden">
                    <div class="bg-blue-600 h-full rounded-full" style="width: {{ $analisisData['distribusi_mhs']['sedang']['percent'] }}%"></div>
                </div>
            </div>

            <!-- 3. Rendah (40 - 59) -->
            <div class="p-3.5 bg-amber-50/70 border border-amber-200 rounded-lg">
                <div class="flex justify-between items-center mb-1 text-xs font-bold text-amber-800">
                    <span>Rendah (40 - 59)</span>
                    <span>{{ $analisisData['distribusi_mhs']['rendah']['count'] }} Mhs ({{ $analisisData['distribusi_mhs']['rendah']['percent'] }}%)</span>
                </div>
                <div class="w-full bg-amber-200 h-2 rounded-full overflow-hidden">
                    <div class="bg-amber-500 h-full rounded-full" style="width: {{ $analisisData['distribusi_mhs']['rendah']['percent'] }}%"></div>
                </div>
            </div>

            <!-- 4. Tidak Tercapai (0 - 39) -->
            <div class="p-3.5 bg-rose-50/70 border border-rose-200 rounded-lg">
                <div class="flex justify-between items-center mb-1 text-xs font-bold text-rose-800">
                    <span>Tidak Tercapai (&lt; 40)</span>
                    <span>{{ $analisisData['distribusi_mhs']['tidak_tercapai']['count'] ?? 0 }} Mhs ({{ $analisisData['distribusi_mhs']['tidak_tercapai']['percent'] ?? 0 }}%)</span>
                </div>
                <div class="w-full bg-rose-200 h-2 rounded-full overflow-hidden">
                    <div class="bg-rose-600 h-full rounded-full" style="width: {{ $analisisData['distribusi_mhs']['tidak_tercapai']['percent'] ?? 0 }}%"></div>
                </div>
            </div>
        </div>

        {{-- Ringkasan Mata Kuliah & Komponen Penilaian Belum Tercapai --}}
        @if(!empty($analisisData['unachieved_summary']) && count($analisisData['unachieved_summary']['top_failed_mk']) > 0)
        <div class="mt-4 pt-4 border-t border-gray-100">
            <h5 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                Rincian Mata Kuliah &amp; Komponen Penilaian Tidak Tercapai (&lt; 40)
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Top MK Belum Tercapai -->
                <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-lg">
                    <span class="text-[11px] font-bold text-slate-700 uppercase block mb-2">📚 Mata Kuliah Paling Banyak Belum Tercapai:</span>
                    <div class="space-y-2 max-h-56 overflow-y-auto pr-1">
                        @foreach($analisisData['unachieved_summary']['top_failed_mk'] as $mkFail)
                        <div class="p-2 bg-white rounded border border-slate-200/80 text-xs">
                            <div class="flex justify-between items-center font-bold text-slate-800">
                                <span>[{{ $mkFail['kode_mk'] }}] {{ $mkFail['nama_mk'] }}</span>
                                @if($mkFail['count_na_failed'] > 0)
                                    <span class="px-1.5 py-0.5 bg-rose-100 text-rose-800 rounded text-[10px]">{{ $mkFail['count_na_failed'] }} Mhs Nilai &lt;40</span>
                                @endif
                            </div>
                            @if(!empty($mkFail['components']))
                            <div class="flex flex-wrap gap-1 mt-1 text-[10px]">
                                <span class="text-slate-500">Komponen &lt;40:</span>
                                @foreach($mkFail['components'] as $cName => $cCnt)
                                    <span class="px-1.5 py-0.5 bg-amber-50 text-amber-800 border border-amber-200 rounded font-semibold">{{ $cName }}: {{ $cCnt }} mhs</span>
                                @endforeach
                            </div>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>

                <!-- Frekuensi Komponen Penilaian Belum Tercapai -->
                <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-lg">
                    <span class="text-[11px] font-bold text-slate-700 uppercase block mb-2">🎯 Frekuensi Komponen Penilaian Belum Tercapai (&lt;40):</span>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach($analisisData['unachieved_summary']['top_failed_components'] as $compName => $compCnt)
                        <div class="p-2.5 bg-white rounded border border-rose-100 flex items-center justify-between">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                <span class="text-xs font-bold text-slate-800">{{ $compName }}</span>
                            </div>
                            <span class="px-2 py-0.5 bg-rose-50 text-rose-700 font-extrabold text-xs rounded-full border border-rose-200">{{ $compCnt }} kali</span>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>

    {{-- Tabel Mahasiswa Memerlukan Pendampingan / Remedi --}}
    @if(!empty($analisisData['mhs_perlu_perhatian']) && count($analisisData['mhs_perlu_perhatian']) > 0)
    <div class="mb-8 bg-amber-50/50 p-5 border border-amber-200 rounded-xl shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
            <h4 class="text-sm font-bold text-amber-900 uppercase flex items-center gap-2">
                <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                Daftar Mahasiswa Memerlukan Pendampingan / Remedi ({{ count($analisisData['mhs_perlu_perhatian']) }} Mahasiswa)
            </h4>
            <span class="text-[11px] text-amber-800 font-medium">*Fokus khusus pada mahasiswa dengan CPL terambil yang belum mencapai batas minimal (&lt; 40)</span>
        </div>
        <div class="overflow-x-auto border border-amber-200 rounded-lg bg-white">
            <table class="min-w-full divide-y divide-amber-200 text-xs">
                <thead class="bg-amber-100/70 text-amber-900">
                    <tr>
                        <th class="px-3 py-2.5 text-center font-bold uppercase w-12 border-r border-amber-200">No</th>
                        <th class="px-4 py-2.5 text-left font-bold uppercase w-28 border-r border-amber-200">NIM</th>
                        <th class="px-4 py-2.5 text-left font-bold uppercase border-r border-amber-200">Nama Mahasiswa</th>
                        <th class="px-4 py-2.5 text-center font-bold uppercase w-32 border-r border-amber-200">Rerata CPL</th>
                        <th class="px-4 py-2.5 text-left font-bold uppercase border-r border-amber-200">CPL Belum Tuntas (&lt; 40)</th>
                        <th class="px-4 py-2.5 text-left font-bold uppercase border-r border-amber-200">MK &amp; Komponen Penilaian &lt; 40</th>
                        <th class="px-4 py-2.5 text-left font-bold uppercase">Catatan Remedi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-amber-100 text-gray-800">
                    @foreach($analisisData['mhs_perlu_perhatian'] as $idx => $mhsFail)
                    <tr class="hover:bg-amber-50/40 transition">
                        <td class="px-3 py-2.5 text-center font-medium text-amber-800 border-r border-amber-100">{{ $idx + 1 }}</td>
                        <td class="px-4 py-2.5 font-mono font-bold text-gray-900 border-r border-amber-100">{{ $mhsFail['nim'] }}</td>
                        <td class="px-4 py-2.5 font-semibold text-slate-800 border-r border-amber-100">{{ $mhsFail['nama'] }}</td>
                        <td class="px-4 py-2.5 text-center font-mono font-bold text-slate-900 border-r border-amber-100">
                            {{ $mhsFail['rata_rata_cpl'] }}
                            <span class="text-[10px] text-gray-500 font-normal block">({{ $mhsFail['cpl_terambil_count'] }} CPL)</span>
                        </td>
                        <td class="px-4 py-2.5 border-r border-amber-100">
                            <div class="flex flex-wrap gap-1">
                                @forelse($mhsFail['failed_cpls'] as $failedItem)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-bold bg-rose-50 text-rose-800 border border-rose-200">
                                        <span class="font-mono">{{ $failedItem['kode_cpl'] }}:</span>
                                        <span class="text-rose-600 font-black">{{ $failedItem['nilai'] }}</span>
                                    </span>
                                @empty
                                    <span class="text-emerald-700 font-semibold text-[11px]">Semua CPL ≥ 40</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="px-4 py-2.5 border-r border-amber-100 max-w-xs">
                            <div class="space-y-1 text-[11px]">
                                @foreach($mhsFail['failed_mk_details'] ?? [] as $fmk)
                                    <div class="bg-slate-50 p-1.5 rounded border border-slate-200">
                                        <div class="font-bold text-slate-800 flex justify-between">
                                            <span>{{ $fmk['kode_mk'] }} - {{ $fmk['nama_mk'] }}</span>
                                            <span class="{{ $fmk['nilai_akhir'] < 40 ? 'text-rose-600 font-extrabold' : 'text-slate-600' }}">NA: {{ $fmk['nilai_akhir'] }}</span>
                                        </div>
                                        @if(count($fmk['failed_components']) > 0)
                                        <div class="flex flex-wrap gap-1 mt-1">
                                            @foreach($fmk['failed_components'] as $fc)
                                                <span class="px-1 py-0.2 bg-rose-100 text-rose-800 text-[10px] font-bold rounded">{{ $fc['komponen'] }}: {{ $fc['nilai'] }}</span>
                                            @endforeach
                                        </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </td>
                        <td class="px-4 py-2.5 text-amber-900 font-medium italic">
                            {{ $mhsFail['catatan'] }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Tabel Analisis Rinci per CPL --}}
    <div class="mb-8">
        <h4 class="text-sm font-bold text-gray-800 uppercase mb-3 flex items-center gap-2">
            <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            Tabel Analisis Evaluasi & Rekomendasi per CPL
        </h4>
        <div class="overflow-x-auto border border-gray-200 rounded-xl shadow-xs">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-center text-xs font-bold text-gray-600 uppercase w-20">Kode CPL</th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase">Deskripsi CPL</th>
                        <th class="px-4 py-3 text-center text-xs font-bold text-gray-600 uppercase w-28">Rata-Rata</th>
                        <th class="px-4 py-3 text-center text-xs font-bold text-gray-600 uppercase w-32">Ketuntasan Mhs</th>
                        <th class="px-4 py-3 text-center text-xs font-bold text-gray-600 uppercase w-44">Kategori & Status</th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase">Rekomendasi Tindak Lanjut</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100 text-xs">
                    @foreach($analisisData['details'] as $cplDetail)
                    <tr class="hover:bg-slate-50 transition">
                        <td class="px-4 py-3 font-bold text-indigo-700 text-center font-mono">{{ $cplDetail['kode_cpl'] }}</td>
                        <td class="px-4 py-3 text-gray-700 max-w-xs">{{ $cplDetail['deskripsi_cpl'] }}</td>
                        <td class="px-4 py-3 text-center font-bold text-sm font-mono {{ $cplDetail['rata_rata'] < 40 ? 'text-rose-600' : 'text-slate-800' }}">
                            {{ $cplDetail['rata_rata'] }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="font-bold text-slate-800">{{ $cplDetail['mhs_tuntas_count'] }}</span> / {{ $analisisData['summary']['total_mahasiswa'] }} Mhs
                            <div class="text-[10px] text-gray-500 font-semibold">({{ $cplDetail['mhs_tuntas_percent'] }}%)</div>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $cplDetail['badge_class'] }}">
                                {{ $cplDetail['kategori'] }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-700 italic">
                            {{ $cplDetail['rekomendasi'] }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Matriks Rencana Tindak Lanjut (RTL) --}}
    <div>
        <h4 class="text-sm font-bold text-gray-800 uppercase mb-3 flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            Matriks Rencana Tindak Lanjut (RTL) Mutu Pembelajaran
        </h4>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($analisisData['rencana_tindak_lanjut'] as $rtl)
            <div class="p-4 bg-white border border-gray-200 rounded-xl shadow-2xs hover:border-indigo-300 transition">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-xs font-bold text-slate-800 uppercase">{{ $rtl['aspek'] }}</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $rtl['prioritas'] === 'Tinggi' ? 'bg-rose-100 text-rose-800 border border-rose-300' : ($rtl['prioritas'] === 'Sedang' ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-blue-100 text-blue-800 border border-blue-300') }}">
                        Prioritas {{ $rtl['prioritas'] }}
                    </span>
                </div>
                <p class="text-xs text-gray-600 mb-2 leading-relaxed">
                    <strong>Rencana Tindakan:</strong> {{ $rtl['tindakan'] }}
                </p>
                <div class="text-[11px] text-emerald-700 bg-emerald-50/60 p-2 rounded border border-emerald-100 font-medium">
                    🎯 <strong>Target Output:</strong> {{ $rtl['target'] }}
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif

{{-- Script Chart.js --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@script
<script>
    let barChart = null;
    let radarChart = null;

    function renderCharts(labels, data) {
        const ctxBar = document.getElementById('barCpl').getContext('2d');
        const ctxRadar = document.getElementById('radarCpl').getContext('2d');

        // Hapus chart lama jika ada
        if (barChart) barChart.destroy();
        if (radarChart) radarChart.destroy();

        // Konfigurasi Bar Chart dengan Logika Warna
        barChart = new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Rata-rata Nilai CPL',
                    data: data,
                    // LOGIKA WARNA DINAMIS
                    backgroundColor: function(context) {
                        const value = context.dataset.data[context.dataIndex];
                        return value < 40 ? 'rgba(239, 68, 68, 0.7)' : 'rgba(59, 130, 246, 0.7)'; // Merah jika < 40, Biru jika >= 40
                    },
                    borderColor: function(context) {
                        const value = context.dataset.data[context.dataIndex];
                        return value < 40 ? 'rgb(239, 68, 68)' : 'rgb(59, 130, 246)';
                    },
                    borderWidth: 1,
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }, // Sembunyikan legend karena warna berbeda-beda
                    // Tambahkan garis ambang batas (Optional)
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) label += ': ';
                                label += context.parsed.y;
                                return context.parsed.y < 40 ? label + ' (Tidak Tercapai)' : label;
                            }
                        }
                    }
                },
                scales: {
                    y: { 
                        beginAtZero: true, 
                        max: 100,
                        grid: {
                            color: function(context) {
                                if (context.tick.value === 40) return 'rgba(220, 38, 38, 0.5)'; // Garis merah di angka 40
                                return 'rgba(0, 0, 0, 0.1)';
                            },
                            lineWidth: function(context) {
                                if (context.tick.value === 40) return 2; // Tebalkan garis di angka 40
                                return 1;
                            }
                        }
                    }
                }
            }
        });

        // Konfigurasi Radar Chart (Tetap menggunakan satu warna jaring agar rapi)
        radarChart = new Chart(ctxRadar, {
            type: 'radar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Profil Ketercapaian',
                    data: data,
                    fill: true,
                    backgroundColor: 'rgba(79, 70, 229, 0.2)',
                    borderColor: 'rgb(79, 70, 229)',
                    pointBackgroundColor: function(context) {
                        const value = context.dataset.data[context.dataIndex];
                        return value < 40 ? 'rgb(239, 68, 68)' : 'rgb(79, 70, 229)';
                    },
                    pointBorderColor: '#fff',
                    pointRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: { 
                        min: 0, 
                        max: 100, 
                        ticks: { stepSize: 20 },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)'
                        }
                    }
                }
            }
        });
    }

    $wire.on('update-charts', (event) => {
        const labels = event.labels || event[0]?.labels || [];
        const data = event.data || event[0]?.data || [];
        renderCharts(labels, data);
    });
</script>
@endscript
        
        <div class="hidden print-only mt-10">
            <div class="flex justify-end">
                <div class="text-center">
                    <p>Dicetak pada: {{ date('d/m/Y') }}</p>
                    <br><br><br>
                    <p class="font-bold underline">( ____________________ )</p>
                    <p>Dosen Pembimbing/Kaprodi</p>
                </div>
            </div>
        </div>
    </div>
</div>