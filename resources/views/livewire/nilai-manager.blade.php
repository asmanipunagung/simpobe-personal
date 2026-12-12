<div x-data="{ showInstructionsModal: false }">
    {{-- FORM INPUT DAN IMPORT (PENGATURAN GLOBAL) --}}
    <div class="bg-white p-6 rounded-lg shadow-sm mb-6 border border-gray-100">
        <div class="flex items-center justify-between mb-4 flex-wrap gap-2">
            <h3 class="text-sm font-bold text-gray-700 uppercase tracking-wider">Form Pengaturan Nilai & Dosen</h3>
            <button type="button" @click="showInstructionsModal = true" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 text-blue-700 border border-blue-200 rounded-lg text-xs font-bold hover:bg-blue-100 transition shadow-sm">
                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Petunjuk Upload Nilai</span>
            </button>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase">Semester</label>
                <input type="text" wire:model="smt"
                    class="mt-1 block w-full border-gray-300 rounded text-sm focus:ring-indigo-500 focus:border-indigo-500"
                    placeholder="Contoh: Ganjil / 5">
                @error('smt') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase">Mata Kuliah</label>
                <input list="list_mk" wire:model="kode_mk" 
                    class="mt-1 block w-full border-gray-300 rounded text-sm focus:ring-indigo-500 focus:border-indigo-500" 
                    placeholder="Ketik Kode atau Nama MK...">
                <datalist id="list_mk">
                    @foreach($daftar_mk as $mk)
                        <option value="{{ $mk->kode_mk }}">{{ $mk->nama_mk }}</option>
                    @endforeach
                </datalist>
                @error('kode_mk') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase">Tahun Akademik</label>
                <input type="text" wire:model="tahun_akademik" placeholder="Contoh: 2026/2027" 
                    class="mt-1 block w-full border-gray-300 rounded text-sm focus:ring-indigo-500 focus:border-indigo-500">
                @error('tahun_akademik') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase">Kelas (Opsional)</label>
                <input type="text" wire:model="kelas" placeholder="Otomatis dari sheet (mis. 5A)" 
                    class="mt-1 block w-full border-gray-300 rounded text-sm focus:ring-indigo-500 focus:border-indigo-500">
                @error('kelas') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="mb-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase">Dosen Koordinator (1)</label>
                    <input type="text" wire:model="dosen1" list="list_dosen"
                        class="mt-1 block w-full border-gray-300 rounded text-sm bg-blue-50 focus:ring-indigo-500 focus:border-indigo-500">
                </div>
            </div>

            <label class="block text-xs font-semibold text-gray-600 uppercase mb-2">Dosen Anggota</label>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($dosen_anggota_inputs as $index => $val)
                <div class="flex items-center gap-2">
                    <div class="flex-1">
                        <input type="text" wire:model="dosen_anggota_inputs.{{ $index }}" list="list_dosen" placeholder="Dosen Anggota {{ $index + 2 }}..."
                            class="block w-full border-gray-300 rounded text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                    @if(count($dosen_anggota_inputs) > 1)
                    <button type="button" wire:click="removeDosenAnggota({{ $index }})" class="text-red-500 hover:text-red-700 p-1.5 border border-red-200 rounded-lg bg-red-50 hover:bg-red-100 transition shadow-sm" title="Hapus Dosen">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </button>
                    @endif
                </div>
                @endforeach
            </div>
            
            <div class="mt-3">
                <button type="button" wire:click="addDosenAnggota" class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-indigo-200 rounded-lg text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 transition shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Tambah Dosen Anggota
                </button>
            </div>

            <datalist id="list_dosen">
                @foreach($list_dosen_pernah_input as $nama)
                    <option value="{{ $nama }}">
                @endforeach
            </datalist>
        </div>

        <div class="flex items-start justify-between border-t pt-4 gap-4 flex-col md:flex-row">
            <div class="flex-1 w-full">
                {{-- File Input + Import Button --}}
                <div class="flex items-center gap-3 mb-2">
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1 sr-only">File Excel</label>
                    <input type="file" wire:model="file_import"
                        id="file_import_input"
                        accept=".xlsx,.xls,.csv"
                        class="text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer w-full md:w-auto">
                    <button wire:click="importProses" wire:loading.attr="disabled"
                        class="flex-shrink-0 inline-flex items-center gap-2 bg-indigo-600 text-white px-4 py-2 rounded-lg text-xs font-bold shadow-sm hover:bg-indigo-700 transition disabled:opacity-60 disabled:cursor-not-allowed">
                        <svg wire:loading.remove wire:target="importProses" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                        <svg wire:loading wire:target="importProses" class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        <span wire:loading.remove wire:target="importProses">IMPORT SEKARANG</span>
                        <span wire:loading wire:target="importProses">MEMPROSES...</span>
                    </button>
                </div>

                @error('file_import') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror

                {{-- Progress Bar: muncul saat file sedang diupload (wire:loading untuk wire:model) --}}
                <div wire:loading wire:target="file_import" class="mt-3 w-full">
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-[10px] font-semibold text-indigo-600 uppercase tracking-wide">Mengunggah file...</span>
                        <span class="text-[10px] text-gray-400">Harap tunggu</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2 overflow-hidden">
                        <div class="h-2 rounded-full bg-gradient-to-r from-indigo-400 via-indigo-500 to-indigo-600 animate-pulse"
                            style="width: 70%; animation: progress-indeterminate 1.5s ease-in-out infinite;"></div>
                    </div>
                </div>

                {{-- Progress Bar: muncul saat proses import berjalan di server --}}
                <div wire:loading wire:target="importProses" class="mt-3 w-full">
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-[10px] font-semibold text-emerald-600 uppercase tracking-wide">Memproses data Excel...</span>
                        <span class="text-[10px] text-gray-400">Jangan tutup halaman ini</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2.5 overflow-hidden">
                        <div class="h-2.5 rounded-full bg-gradient-to-r from-emerald-400 via-emerald-500 to-green-500"
                            style="width: 100%; animation: progress-indeterminate 1s ease-in-out infinite;"></div>
                    </div>
                    <p class="mt-1.5 text-[10px] text-gray-500 italic">Import sedang berjalan. Data akan tersimpan otomatis setelah selesai.</p>
                </div>
            </div>

            <div class="flex items-center gap-3 flex-wrap mt-2 md:mt-0">
                <button type="button" @click="showInstructionsModal = true" class="flex-shrink-0 text-xs font-bold text-blue-600 underline flex items-center hover:text-blue-800 transition">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    PETUNJUK UPLOAD
                </button>
                <button wire:click="exportTemplate" class="flex-shrink-0 text-xs font-bold text-green-700 underline flex items-center hover:text-green-800 transition">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                    </svg>
                    DOWNLOAD TEMPLATE
                </button>
            </div>
        </div>

        <style>
            @keyframes progress-indeterminate {
                0%   { transform: translateX(-100%); }
                100% { transform: translateX(200%); }
            }
            [wire\\:loading][wire\\:target="file_import"] .h-2 div,
            [wire\\:loading][wire\\:target="importProses"] .h-2\\.5 div {
                animation: progress-indeterminate 1.5s ease-in-out infinite;
            }
        </style>
    </div>


    {{-- AREA NOTIFIKASI --}}
    @if ($importSuccessMessage || session()->has('message')) 
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 mb-4 rounded-xl shadow-sm flex items-start gap-3">
            <svg class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div class="text-xs font-semibold leading-relaxed">
                {{ $importSuccessMessage ?? session('message') }}
            </div>
        </div> 
    @endif

    @if ($importErrorMessage || session()->has('error')) 
        <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 mb-4 rounded-xl shadow-sm flex items-start gap-3">
            <svg class="w-5 h-5 text-rose-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div class="text-xs font-bold leading-relaxed">
                {{ $importErrorMessage ?? session('error') }}
            </div>
        </div> 
    @endif

    @if (!empty($importErrors) || session()->has('error_list')) 
        <div class="bg-amber-50 border border-amber-200 text-amber-900 p-4 mb-4 rounded-xl shadow-sm">
            <div class="flex items-center gap-2 mb-2">
                <svg class="w-5 h-5 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span class="text-xs font-extrabold uppercase tracking-wide">Detail Kendala Baris File Excel:</span>
            </div>
            <ul class="list-disc list-inside text-xs space-y-1 text-amber-800 font-medium max-h-48 overflow-y-auto custom-scrollbar">
                @foreach ($importErrors ?: session('error_list') as $errItem)
                    <li>{{ $errItem }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 mb-4 rounded-xl shadow-sm">
            <div class="flex items-center gap-2 mb-1.5">
                <svg class="w-5 h-5 text-rose-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="text-xs font-extrabold uppercase tracking-wide">Gagal Mengimpor - Harap Lengkapi Isian Berikut:</span>
            </div>
            <ul class="list-disc list-inside text-xs space-y-1 text-rose-700 font-medium">
                @foreach ($errors->all() as $validationErr)
                    <li>{{ $validationErr }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- FILTER DAN PENCARIAN --}}
    <div class="flex flex-col md:flex-row gap-4 mb-6 items-end">
        {{-- Input Pencarian --}}
        <div class="w-full md:w-2/4">
            <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">
                Cari Data 
                <span wire:loading wire:target="search" class="text-indigo-500 animate-pulse">(Mencari...)</span>
            </label>
            <div class="flex shadow-sm relative">
                <span class="inline-flex items-center px-3 text-gray-500 bg-gray-50 border border-r-0 border-gray-300 rounded-l-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
                <input type="text" 
                    wire:model.live.debounce.500ms="search" 
                    placeholder="Ketik Nama, NIM, atau Mata Kuliah..." 
                    class="block w-full min-w-0 flex-1 py-2 px-3 text-sm border-gray-300 rounded-none rounded-r-lg focus:ring-indigo-500 focus:border-indigo-500">
            </div>
        </div>

        {{-- Filter Tahun Akademik --}}
        <div class="w-full md:w-1/4">
            <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Tahun Akademik</label>
            <div class="flex shadow-sm">
                <span class="inline-flex items-center px-3 text-gray-500 bg-gray-50 border border-r-0 border-gray-300 rounded-l-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </span>
                <select wire:model.live="filter_tahun" 
                    class="block w-full min-w-0 flex-1 py-2 px-3 text-sm border-gray-300 rounded-none rounded-r-lg focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                    <option value="">Semua Tahun Akademik</option>
                    @foreach($list_tahun as $tahun)
                        <option value="{{ $tahun }}">{{ $tahun }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Filter Dosen Koordinator - Hanya tampil untuk Kaprodi --}}
        @if(Auth::user()->isKaprodiOrSetara())
            <div class="w-full md:w-1/4">
                <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Dosen Koordinator</label>
                <div class="flex shadow-sm">
                    <span class="inline-flex items-center px-3 text-gray-500 bg-gray-50 border border-r-0 border-gray-300 rounded-l-lg">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </span>
                    <select wire:model.live="filter_dosen" 
                        class="block w-full min-w-0 flex-1 py-2 px-3 text-sm border-gray-300 rounded-none rounded-r-lg focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                        <option value="">Semua Dosen</option>
                        @foreach($list_dosen_pernah_input as $dosen)
                            <option value="{{ $dosen }}">{{ $dosen }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        @endif
    </div>

    {{-- BULK ACTIONS BAR --}}
    @if(count($selectedIds) > 0)
        <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg flex items-center justify-between shadow-sm">
            <span class="text-xs text-red-700 font-bold">
                Terpilih {{ count($selectedIds) }} data nilai.
            </span>
            <button onclick="confirm('Hapus {{ count($selectedIds) }} data nilai terpilih?') || event.stopImmediatePropagation()" 
                wire:click="deleteSelected" 
                class="px-4 py-2 bg-red-600 hover:bg-red-750 text-white font-bold rounded-lg text-xs uppercase tracking-wider transition duration-300 shadow-lg shadow-red-600/10">
                Hapus Terpilih
            </button>
        </div>
    @endif

    {{-- TABEL DATA --}}
    <div class="overflow-x-auto bg-white rounded-lg shadow border">
        <table class="w-full text-[10px] border-collapse">
            <thead>
                <tr class="bg-gray-100 text-gray-700 uppercase font-bold text-center">
                    <th class="p-2 border w-10 text-center">
                        <input type="checkbox" wire:model.live="selectAll" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    </th>
                    <th class="p-2 border">No</th>
                    <th class="p-2 border">SMT</th>
                    <th class="p-2 border">Mata Kuliah</th>
                    <th class="p-2 border">Tahun Akademik</th>
                    <th class="p-2 border text-left">NIM</th>
                    <th class="p-2 border text-left">Nama</th>
                    <th class="p-2 border text-left">Prodi</th>
                    @php $labels = $this->getComponentLabels(); @endphp
                    @foreach($labels as $field => $label)
                        <th class="p-1 border bg-blue-50">{{ $label }}</th>
                    @endforeach
                    <th class="p-1 border bg-indigo-100 font-bold">Akhir</th>
                    <th class="p-1 border bg-indigo-100 font-bold">Huruf</th>
                    <th class="p-2 border text-left">Dosen Koordinator</th>
                    <th class="p-2 border">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @php $prevGroup = null; @endphp
                @foreach($data_nilai as $n)
                    @php 
                        $currentGroup = $n->smt . $n->kode_mk . $n->tahun_akademik . ($n->kelas ?? '');
                        $isNewGroup = ($currentGroup !== $prevGroup);
                        $prevGroup = $currentGroup;
                        $rowStyle = $isNewGroup ? 'border-t-2 border-gray-300' : 'border-t border-gray-100';
                    @endphp
                    <tr class="{{ $rowStyle }} hover:bg-gray-50">
                        <td class="p-2 border text-center">
                            <input type="checkbox" wire:model.live="selectedIds" value="{{ $n->id }}" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        </td>
                        <td class="p-2 border text-center text-gray-400">{{ $loop->iteration }}</td>
                        <td class="p-2 border text-center font-bold {{ !$isNewGroup ? 'text-transparent' : 'bg-gray-50' }}">
                            {{ $n->smt }}
                            @if($isNewGroup && !empty($n->kelas))
                                <span class="block mt-0.5 text-[9px] font-semibold text-indigo-700">{{ $n->kelas }}</span>
                            @endif
                        </td>
                        <td class="p-2 border font-medium {{ !$isNewGroup ? 'text-transparent' : 'bg-gray-50' }}">
                            {{ $n->kode_mk }} - {{ $n->mata_kuliah->nama_mk ?? '' }}
                        </td>
                        <td class="p-2 border text-center {{ !$isNewGroup ? 'text-transparent' : 'bg-gray-50' }}">
                            {{ $n->tahun_akademik }}
                        </td>
                        <td class="p-2 border font-mono text-indigo-700">{{ $n->nim }}</td>
                        <td class="p-2 border uppercase">{{ $n->mahasiswa->nama ?? 'Data Tidak Ditemukan' }}</td>
                        <td class="p-2 border text-gray-500">{{ $n->mahasiswa->prodi ?? '-' }}</td>
                        @foreach(array_keys($labels) as $field)
                            @php
                                $prop = $field;
                                if ($field === 'mbkm') {
                                    $prop = 'nilai_mbkm';
                                } elseif ($field === 'quiz') {
                                    $prop = 'kuiz';
                                }
                            @endphp
                            <td class="p-1 border text-center">{{ number_format($n->$prop ?? 0, 0) }}</td>
                        @endforeach
                        <td class="p-1 border text-center font-bold bg-indigo-50 text-indigo-700">{{ $n->nilai_akhir }}</td>
                        <td class="p-1 border text-center font-bold bg-indigo-50">{{ $n->nilai_huruf }}</td>
                        <td class="p-2 border italic text-gray-600">{{ $n->dosen1 }}</td>
                        <td class="p-2 border text-center">
                            <div class="flex justify-center gap-1">
                                <button wire:click="edit({{ $n->id }})" class="p-1 bg-amber-100 text-amber-700 rounded hover:bg-amber-200" title="Edit Nilai Baris Ini">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2.5 2.5 0 113.536 3.536L12 17.242H8v-4.242L17.586 3.586z"/></svg>
                                </button>
                                <button onclick="confirm('Hapus data nilai ini?') || event.stopImmediatePropagation()" 
                                    wire:click="delete({{ $n->id }})" 
                                    class="p-1 bg-red-100 text-red-700 rounded hover:bg-red-200" title="Hapus">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    
    <div class="mt-2">
        {{ $data_nilai->links() }}
    </div>

    @if($showModal)
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" wire:click="closeModal"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border-2 border-indigo-200">
                <div class="bg-indigo-600 px-4 py-3 flex justify-between items-center">
                    <h3 class="text-white font-bold text-sm uppercase tracking-wider">Update Komponen Nilai</h3>
                    <button wire:click="closeModal" class="text-white hover:text-gray-200">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                
                <div class="bg-white px-6 py-4">
                    <div class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">
                        <p class="text-[10px] text-gray-500 font-bold uppercase tracking-tight">Identitas Mahasiswa</p>
                        <p class="text-sm font-extrabold text-indigo-900">{{ $nama_mhs_edit }}</p>
                        <p class="text-xs text-gray-600 font-mono">{{ $nim_edit }} | {{ $mk_edit }}</p>
                    </div>

                    @php $labels = $this->getComponentLabels(); @endphp
                    <div class="grid grid-cols-4 gap-3">
                        @foreach(array_keys($labels) as $field)
                            @php
                                $prop = $field;
                                if ($field === 'mbkm') {
                                    $prop = 'nilai_mbkm';
                                } elseif ($field === 'quiz') {
                                    $prop = 'kuiz';
                                }
                            @endphp
                            <div>
                                <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">{{ $labels[$field] }}</label>
                                <input type="number" wire:model="{{ $prop }}" class="w-full text-sm border-gray-300 rounded focus:ring-indigo-500">
                            </div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-2 gap-4 mt-6 pt-4 border-t border-dashed border-gray-200">
                        <div>
                            <label class="block text-[10px] font-bold text-indigo-700 uppercase mb-1">Nilai Akhir</label>
                            <input type="text" wire:model="nilai_akhir" class="w-full text-sm font-bold bg-indigo-50 border-indigo-200 rounded text-center text-indigo-800">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-indigo-700 uppercase mb-1">Grade / Huruf</label>
                            <input type="text" wire:model="nilai_huruf" class="w-full text-sm font-bold bg-indigo-50 border-indigo-200 rounded text-center text-indigo-800">
                        </div>
                    </div>
                </div>

                <div class="bg-gray-50 px-6 py-4 sm:flex sm:flex-row-reverse gap-2">
                    <button type="button" wire:click="updateNilai" wire:loading.attr="disabled" class="w-full inline-flex justify-center rounded bg-indigo-600 px-4 py-2 text-xs font-bold text-white shadow hover:bg-indigo-700 sm:w-auto">
                        <span wire:loading.remove>SIMPAN PERUBAHAN</span>
                        <span wire:loading>MENYIMPAN...</span>
                    </button>
                    <button type="button" wire:click="closeModal" class="mt-3 w-full inline-flex justify-center rounded border border-gray-300 bg-white px-4 py-2 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 sm:mt-0 sm:w-auto">
                        BATAL
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- MODAL PETUNJUK IMPORT NILAI --}}
    <div x-show="showInstructionsModal"
         x-cloak
         x-transition:enter="ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="instructions-modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" @click="showInstructionsModal = false"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-slate-100">
                <!-- Modal Header -->
                <div class="bg-gradient-to-r from-blue-600 to-indigo-700 px-6 py-4 flex justify-between items-center text-white">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-white/10 rounded-xl">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-extrabold text-base leading-tight" id="instructions-modal-title">Petunjuk Upload Nilai Mahasiswa</h3>
                            <p class="text-xs text-blue-100 mt-0.5">Panduan langkah demi langkah pengunggah data nilai berbasis OBE</p>
                        </div>
                    </div>
                    <button type="button" @click="showInstructionsModal = false" class="text-blue-100 hover:text-white transition-colors p-1">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Modal Content -->
                <div class="px-6 py-5 space-y-4 text-xs text-slate-600 max-h-[70vh] overflow-y-auto">
                    <!-- Step 1 -->
                    <div class="flex gap-4 p-3.5 bg-slate-50 rounded-xl border border-slate-100">
                        <div class="flex-shrink-0 w-7 h-7 rounded-full bg-blue-600 text-white font-black flex items-center justify-center text-xs shadow-sm">1</div>
                        <div>
                            <h4 class="font-bold text-slate-800 text-xs mb-1">Unduh Template Excel</h4>
                            <p class="leading-relaxed">Klik tombol <span class="font-bold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">DOWNLOAD TEMPLATE</span> untuk mengunduh file Excel (`.xlsx`) resmi. File ini sudah berisi daftar mahasiswa prodi Anda serta kolom komponen penilaian yang berlaku.</p>
                        </div>
                    </div>

                    <!-- Step 2 -->
                    <div class="flex gap-4 p-3.5 bg-slate-50 rounded-xl border border-slate-100">
                        <div class="flex-shrink-0 w-7 h-7 rounded-full bg-blue-600 text-white font-black flex items-center justify-center text-xs shadow-sm">2</div>
                        <div>
                            <h4 class="font-bold text-slate-800 text-xs mb-1">Isi Form Pengaturan Global</h4>
                            <p class="leading-relaxed">Lengkapi form bagian atas sebelum mengunggah file:</p>
                            <ul class="list-disc list-inside mt-1.5 space-y-0.5 text-slate-500 font-medium pl-1">
                                <li class="text-slate-600"><strong class="text-slate-700">Semester</strong>: Masukkan angka semester pelaksanaan (contoh: 1, 2, dst).</li>
                                <li class="text-slate-600"><strong class="text-slate-700">Mata Kuliah</strong>: Pilih Kode atau Nama Mata Kuliah dari daftar.</li>
                                <li class="text-slate-600"><strong class="text-slate-700">Tahun Akademik</strong>: Masukkan tahun ajaran (contoh: 2025/2026).</li>
                                <li class="text-slate-600"><strong class="text-slate-700">Dosen Koordinator &amp; Anggota</strong>: Masukkan nama Dosen Koordinator dan Dosen Anggota (jika tim pengajar).</li>
                            </ul>
                        </div>
                    </div>

                    <!-- Step 3 -->
                    <div class="flex gap-4 p-3.5 bg-slate-50 rounded-xl border border-slate-100">
                        <div class="flex-shrink-0 w-7 h-7 rounded-full bg-blue-600 text-white font-black flex items-center justify-center text-xs shadow-sm">3</div>
                        <div>
                            <h4 class="font-bold text-slate-800 text-xs mb-1">Pengisian Nilai pada File Excel</h4>
                            <p class="leading-relaxed">Buka file Excel template yang telah diunduh, lalu isikan nilai tiap mahasiswa:</p>
                            <ul class="list-disc list-inside mt-1.5 space-y-0.5 text-slate-500 font-medium pl-1">
                                <li class="text-slate-600">Isikan nilai angka dengan rentang <strong class="text-slate-700">0 sampai 100</strong> pada kolom komponen penilaian (MBKM, Kehadiran, Tugas, Quiz, UTS, UAS, Praktik).</li>
                                <li class="text-slate-600">Kolom <strong class="text-slate-700">Nilai Akhir</strong> dan <strong class="text-slate-700">Nilai Huruf</strong> pada Excel dapat diisi atau dikosongkan.</li>
                                <li class="text-slate-600"><strong class="text-rose-600">PENTING:</strong> Jangan mengubah atau menghapus baris header (baris ke-1) pada file Excel.</li>
                            </ul>
                        </div>
                    </div>

                    <!-- Step 4 -->
                    <div class="flex gap-4 p-3.5 bg-slate-50 rounded-xl border border-slate-100">
                        <div class="flex-shrink-0 w-7 h-7 rounded-full bg-blue-600 text-white font-black flex items-center justify-center text-xs shadow-sm">4</div>
                        <div>
                            <h4 class="font-bold text-slate-800 text-xs mb-1">Unggah &amp; Eksekusi Import</h4>
                            <p class="leading-relaxed">Pilih file Excel yang telah diisi pada tombol <span class="font-semibold text-slate-700">Choose file</span>, kemudian klik tombol <span class="font-bold text-white bg-indigo-600 px-2 py-0.5 rounded shadow-sm">IMPORT SEKARANG</span>. Tunggu hingga indikator proses selesai dan pesan berhasil muncul.</p>
                        </div>
                    </div>

                    <!-- Catatan Penting -->
                    <div class="p-3.5 bg-amber-50 rounded-xl border border-amber-200 text-amber-900">
                        <div class="font-bold flex items-center gap-1.5 mb-1 text-amber-800">
                            <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span>Catatan &amp; Ketentuan Tambahan:</span>
                        </div>
                        <ul class="list-disc list-inside space-y-1 text-[11px] leading-relaxed text-amber-800">
                            <li>Pastikan NIK Dosen dan Program Studi pada akun Anda sudah terisi lengkap pada menu Profil User.</li>
                            <li>Jika NIM Mahasiswa pada Excel tidak terdaftar pada program studi Anda, baris tersebut akan dilewati dan ditampilkan laporan informasinya.</li>
                        </ul>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="bg-slate-50 px-6 py-3 border-t border-slate-100 flex justify-end">
                    <button type="button" @click="showInstructionsModal = false" class="px-5 py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-xl text-xs uppercase tracking-wider transition shadow-sm">
                        Tutup Petunjuk
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>