<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Daftar Portofolio Mata Kuliah') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                
<div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
    <h2 class="text-2xl font-bold text-gray-800">Portofolio OBE</h2>
    
    <div class="flex flex-row w-full md:w-3/4 gap-2 items-center">
        {{-- Filter Tahun Ajaran --}}
        <div class="flex-1">
            <select onchange="updateFilters('tahun', this.value);" 
                class="w-full py-2 px-3 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                <option value="">-- Semua Tahun Ajaran --</option>
                @foreach($list_tahun as $tahun)
                    <option value="{{ $tahun }}" 
                        {{ $filterTahun == $tahun ? 'selected' : '' }}>
                        {{ $tahun }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Filter Status Verifikasi --}}
        <div class="flex-1">
            <select onchange="updateFilters('status', this.value);" 
                class="w-full py-2 px-3 border border-gray-300 rounded-lg text-sm focus:ring-indigo-500 focus:border-indigo-500">
                <option value="">-- Semua Status --</option>
                <option value="Sudah Direvisi" {{ ($filterStatus ?? '') == 'Sudah Direvisi' ? 'selected' : '' }}>Sudah Direvisi (Siap Diperiksa)</option>
                <option value="Pending" {{ ($filterStatus ?? '') == 'Pending' ? 'selected' : '' }}>👀 Pending (Siap Diperiksa)</option>
                <option value="Ditolak" {{ ($filterStatus ?? '') == 'Ditolak' ? 'selected' : '' }}>⏳ Ditolak (Proses Perbaikan Dosen)</option>
                <option value="Disetujui" {{ ($filterStatus ?? '') == 'Disetujui' ? 'selected' : '' }}>Disetujui</option>
            </select>
        </div>

        {{-- Filter Kelas --}}
        @if($isApoteker ?? false)
        <div class="flex-1">
            <select onchange="updateFilters('kelas', this.value);" 
                class="w-full py-2 px-3 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                <option value="">-- Semua Kelas --</option>
                @foreach($list_kelas as $k)
                    <option value="{{ $k }}" 
                        {{ ($filterKelas ?? '') == $k ? 'selected' : '' }}>
                        Kelas {{ $k }}
                    </option>
                @endforeach
            </select>
        </div>
        @endif

        {{-- Pilihan Show 10, 20, All --}}
        <div class="w-28">
            <select onchange="updateFilters('per_page', this.value);" 
                class="w-full py-2 px-3 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>Show 10</option>
                <option value="20" {{ $perPage == 20 ? 'selected' : '' }}>Show 20</option>
                <option value="all" {{ $perPage === 'all' || $perPage == 999999 ? 'selected' : '' }}>Show All</option>
            </select>
        </div>

        {{-- Input Pencarian --}}
        <div class="relative flex-1">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
            </span>
            <input type="text" id="searchInput" onkeyup="searchTable()" 
                placeholder="Cari Mata Kuliah..." 
                class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg w-full focus:ring-emerald-500 focus:border-emerald-500 text-sm">
        </div>
    </div>
</div>
                
                <div class="w-full overflow-x-auto shadow-sm border border-gray-200 rounded-lg">
    <table class="w-full min-w-full border-collapse border border-gray-200" id="portofolioTable">
    <thead class="bg-gray-50">
        <tr>
            <th class="border border-gray-200 px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase w-12">No</th>
            <th class="border border-gray-200 px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Aksi</th>
            <th class="border border-gray-200 px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mata Kuliah</th>
            @if($isApoteker ?? false)
                <th class="border border-gray-200 px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Kelas</th>
            @endif
            <th class="border border-gray-200 px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Tahun Ajaran</th>
            <th class="border border-gray-200 px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Semester</th>
            <th class="border border-gray-200 px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dosen Koordinator</th>
            <th class="border border-gray-200 px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Waktu Dibuat</th>
            <th class="border border-gray-200 px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Verif Dosen</th>
            <th class="border border-gray-200 px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Verif Kaprodi</th>
            <th class="border border-gray-200 px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Verif Dekan</th>
            <th class="border border-gray-200 px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Penelitian</th>
            <th class="border border-gray-200 px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Pengabmas</th>
        </tr>
    </thead>
    <tbody class="bg-white">
        @forelse($data_portofolio as $index => $dt)
        <tr class="hover:bg-gray-50 transition">
            <td class="border border-gray-200 px-4 py-4 text-sm text-gray-500 text-center font-medium">
                {{ ($data_portofolio->currentPage() - 1) * $data_portofolio->perPage() + $index + 1 }}
            </td>

            {{-- KOLOM AKSI --}}
            <td class="border border-gray-200 px-6 py-4 text-center">
                <div class="flex items-center justify-center gap-2">
                    @if($dt->hasPortofolio)
                        <a href="{{ route('portofolio.download', array_filter(['kode_mk' => $dt->kode_mk, 'angkatan' => $dt->angkatan, 'tahun_akademik' => $dt->tahun_akademik, 'semester' => $dt->semester, 'kelas' => $dt->kelas ?? null, 'prodi' => $dt->prodi ?? null])) }}" 
                           target="_blank"
                           class="inline-flex items-center px-3 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700 shadow-sm transition" title="Download PDF">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                            </svg>
                        </a>
                        <a href="{{ route('penilaian.evaluasi_cpmk_hasil', array_filter(['angkatan' => $dt->angkatan, 'kode_mk' => $dt->kode_mk, 'tahun_akademik' => $dt->tahun_akademik, 'semester' => (string) $dt->semester, 'kelas' => $dt->kelas ?? null])) }}" 
                           class="inline-flex items-center px-3 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 shadow-sm transition" title="Edit Portofolio">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                        </a>
                        <button type="button" 
                                onclick="openHistoryModal('{{ $dt->kode_mk }}', '{{ $dt->angkatan }}', @js(['tahun_akademik' => $dt->tahun_akademik, 'semester' => (string) $dt->semester, 'kelas' => $dt->kelas ?? null]))" 
                                class="inline-flex items-center px-3 py-2 bg-slate-700 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-slate-800 shadow-sm transition" title="Riwayat Verifikasi">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </button>
                    @else
                        <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                            Belum Terisi
                        </div>
                        @if($dt->angkatan)
                            <a href="{{ route('penilaian.evaluasi_cpmk_hasil', array_filter(['angkatan' => $dt->angkatan, 'kode_mk' => $dt->kode_mk, 'tahun_akademik' => $dt->tahun_akademik, 'semester' => (string) $dt->semester, 'kelas' => $dt->kelas ?? null])) }}" 
                               class="inline-flex items-center px-3 py-2 bg-indigo-50 border border-indigo-200 text-indigo-700 rounded-md font-semibold text-xs uppercase tracking-widest hover:bg-indigo-100 shadow-sm transition" title="Isi Portofolio">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                </svg>
                            </a>
                        @endif
                    @endif
                </div>
            </td>

            <td class="border border-gray-200 px-6 py-4">
                <div class="text-sm font-medium text-gray-900 search-target">{{ $dt->nama_mk }}</div>
                <div class="text-sm text-gray-500 font-mono search-target">{{ $dt->kode_mk }}</div>
            </td>
            @if($isApoteker ?? false)
                <td class="border border-gray-200 px-6 py-4 text-center text-sm font-bold text-indigo-600 search-target">
                    {{ !empty($dt->kelas) ? 'Kelas ' . $dt->kelas : '-' }}
                </td>
            @endif
            <td class="border border-gray-200 px-6 py-4 text-center text-sm text-gray-600">
                {{ $dt->tahun_akademik }}
            </td>
            <td class="border border-gray-200 px-6 py-4 text-center text-sm text-gray-600 font-semibold uppercase">
                {{ $dt->semester }}
            </td>
            
            {{-- KOLOM DOSEN KOORDINATOR --}}
            <td class="border border-gray-200 px-6 py-4 text-sm text-gray-700">
                <div class="flex items-center justify-between gap-2" id="coordinator-container-{{ $dt->kode_mk }}-{{ str_replace('/', '-', $dt->tahun_akademik) }}">
                    <span id="coordinator-text-{{ $dt->kode_mk }}-{{ str_replace('/', '-', $dt->tahun_akademik) }}" class="font-medium text-gray-800">
                        {{ $dt->dosen_koordinator }}
                    </span>
                    @if(Auth::user()->isAdmin() || Auth::user()->isKaprodiOrSetara())
                        <button onclick="editCoordinator('{{ $dt->kode_mk }}', '{{ $dt->tahun_akademik }}')" 
                                class="text-indigo-600 hover:text-indigo-900 transition p-1 hover:bg-indigo-50 rounded" title="Edit Koordinator">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                        </button>
                    @endif
                </div>
                <div class="hidden flex items-center gap-1.5" id="coordinator-form-{{ $dt->kode_mk }}-{{ str_replace('/', '-', $dt->tahun_akademik) }}">
                    <input type="text" 
                           id="coordinator-input-{{ $dt->kode_mk }}-{{ str_replace('/', '-', $dt->tahun_akademik) }}" 
                           class="w-36 px-2 py-1 text-xs border border-gray-300 rounded focus:ring-emerald-500 focus:border-emerald-500 search-target" 
                           value="{{ $dt->dosen_koordinator === '-' ? '' : $dt->dosen_koordinator }}" />
                    <button onclick="saveCoordinator('{{ $dt->kode_mk }}', '{{ $dt->tahun_akademik }}')" 
                            class="bg-emerald-600 hover:bg-emerald-700 text-white p-1 rounded transition flex items-center justify-center" title="Simpan">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                    </button>
                    <button onclick="cancelEdit('{{ $dt->kode_mk }}', '{{ $dt->tahun_akademik }}')" 
                            class="bg-gray-500 hover:bg-gray-600 text-white p-1 rounded transition flex items-center justify-center" title="Batal">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </td>

            {{-- KOLOM WAKTU DIBUAT --}}
            <td class="border border-gray-200 px-6 py-4 text-center text-sm text-gray-600">
                {{ $dt->created_at ? \Carbon\Carbon::parse($dt->created_at)->locale('id')->translatedFormat('d M Y') : '-' }}
            </td>

            {{-- KOLOM VERIF DOSEN --}}
            <td class="border border-gray-200 px-6 py-4 text-center">
                @if($dt->hasPortofolio)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold bg-green-50 text-green-700 border border-green-200">
                        <svg class="w-3 h-3 mr-1 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        Selesai
                    </span>
                @else
                    <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                        Belum Dibuat
                    </span>
                @endif
            </td>

            {{-- KOLOM VERIF KAPRODI --}}
            <td class="border border-gray-200 px-6 py-4 text-center">
                @php
                    $statusK = $dt->status_kaprodi ?? 'Pending';
                    $canPersonalSelfVerify = config('simpobe.personal_mode') && Auth::user()->isAdmin();
                    $canVerifyK = $dt->hasPortofolio && ($canPersonalSelfVerify || Auth::user()->isStrictKaprodi());
                @endphp
                <div class="flex flex-col items-center justify-center gap-1">
                    @if($canVerifyK)
                        <button type="button" 
                                onclick="openVerifyModal('{{ $dt->kode_mk }}', '{{ $dt->angkatan }}', 'kaprodi', '{{ $statusK }}', '{{ addslashes($dt->catatan_kaprodi ?? '') }}')" 
                                class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold border transition-all cursor-pointer {{ $statusK === 'Disetujui' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100/70' : ($statusK === 'Ditolak' ? 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100/70' : ($statusK === 'Sudah Direvisi' ? 'bg-indigo-50 text-indigo-700 border-indigo-200 hover:bg-indigo-100/70' : 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100/70')) }}">
                            @if($statusK === 'Disetujui')
                                <svg class="w-3 h-3 mr-1 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                Disetujui
                            @elseif($statusK === 'Ditolak')
                                <svg class="w-3 h-3 mr-1 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                Ditolak {{ $dt->jumlah_revisi > 0 ? '(Rev #'.$dt->jumlah_revisi.')' : '' }}
                            @elseif($statusK === 'Sudah Direvisi')
                                <svg class="w-3 h-3 mr-1 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                Sudah Direvisi {{ $dt->jumlah_revisi > 0 ? '(Rev #'.$dt->jumlah_revisi.')' : '' }}
                            @else
                                Pending
                            @endif
                        </button>
                    @else
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $statusK === 'Disetujui' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($statusK === 'Ditolak' ? 'bg-rose-50 text-rose-700 border-rose-200' : ($statusK === 'Sudah Direvisi' ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-amber-50 text-amber-700 border-amber-200')) }}" title="{{ $dt->catatan_kaprodi }}">
                            @if($statusK === 'Disetujui')
                                <svg class="w-3 h-3 mr-1 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                Disetujui
                            @elseif($statusK === 'Ditolak')
                                <svg class="w-3 h-3 mr-1 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                Ditolak {{ $dt->jumlah_revisi > 0 ? '(Rev #'.$dt->jumlah_revisi.')' : '' }}
                            @elseif($statusK === 'Sudah Direvisi')
                                <svg class="w-3 h-3 mr-1 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                Sudah Direvisi {{ $dt->jumlah_revisi > 0 ? '(Rev #'.$dt->jumlah_revisi.')' : '' }}
                            @else
                                Pending
                            @endif
                        </span>
                    @endif

                    @if($statusK === 'Sudah Direvisi')
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-black bg-indigo-100 text-indigo-800 border border-indigo-200">
                            Siap Diperiksa
                        </span>
                    @elseif($statusK === 'Pending')
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-black bg-amber-100 text-amber-800 border border-amber-200">
                            👀 Siap Diperiksa
                        </span>
                    @elseif($statusK === 'Ditolak')
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-rose-50 text-rose-700 border border-rose-200" title="{{ $dt->catatan_kaprodi ? 'Catatan: '.$dt->catatan_kaprodi : 'Dosen masih mengerjakan perbaikan' }}">
                            ⏳ Dosen Masih Revisi
                        </span>
                    @elseif($statusK === 'Disetujui')
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Disetujui
                        </span>
                    @endif
                </div>
            </td>

            {{-- KOLOM VERIF DEKAN --}}
            <td class="border border-gray-200 px-6 py-4 text-center">
                @php
                    $statusD = $dt->status_dekan ?? 'Pending';
                    $canPersonalSelfVerify = config('simpobe.personal_mode') && Auth::user()->isAdmin();
                    $canVerifyD = $dt->hasPortofolio && ($canPersonalSelfVerify || Auth::user()->isDekan());
                @endphp
                <div class="flex flex-col items-center justify-center gap-1">
                    @if($canVerifyD)
                        <button type="button" 
                                onclick="openVerifyModal('{{ $dt->kode_mk }}', '{{ $dt->angkatan }}', 'dekan', '{{ $statusD }}', '{{ addslashes($dt->catatan_dekan ?? '') }}')" 
                                class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold border transition-all cursor-pointer {{ $statusD === 'Disetujui' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100/70' : ($statusD === 'Ditolak' ? 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100/70' : ($statusD === 'Sudah Direvisi' ? 'bg-indigo-50 text-indigo-700 border-indigo-200 hover:bg-indigo-100/70' : 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100/70')) }}">
                            @if($statusD === 'Disetujui')
                                <svg class="w-3 h-3 mr-1 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                Disetujui
                            @elseif($statusD === 'Ditolak')
                                <svg class="w-3 h-3 mr-1 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                Ditolak {{ $dt->jumlah_revisi > 0 ? '(Rev #'.$dt->jumlah_revisi.')' : '' }}
                            @elseif($statusD === 'Sudah Direvisi')
                                <svg class="w-3 h-3 mr-1 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                Sudah Direvisi {{ $dt->jumlah_revisi > 0 ? '(Rev #'.$dt->jumlah_revisi.')' : '' }}
                            @else
                                Pending
                            @endif
                        </button>
                    @else
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $statusD === 'Disetujui' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($statusD === 'Ditolak' ? 'bg-rose-50 text-rose-700 border-rose-200' : ($statusD === 'Sudah Direvisi' ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-amber-50 text-amber-700 border-amber-200')) }}" title="{{ $dt->catatan_dekan }}">
                            @if($statusD === 'Disetujui')
                                <svg class="w-3 h-3 mr-1 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                Disetujui
                            @elseif($statusD === 'Ditolak')
                                <svg class="w-3 h-3 mr-1 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                Ditolak {{ $dt->jumlah_revisi > 0 ? '(Rev #'.$dt->jumlah_revisi.')' : '' }}
                            @elseif($statusD === 'Sudah Direvisi')
                                <svg class="w-3 h-3 mr-1 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                Sudah Direvisi {{ $dt->jumlah_revisi > 0 ? '(Rev #'.$dt->jumlah_revisi.')' : '' }}
                            @else
                                Pending
                            @endif
                        </span>
                    @endif

                    @if($statusD === 'Sudah Direvisi')
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-black bg-indigo-100 text-indigo-800 border border-indigo-200">
                            Siap Diperiksa
                        </span>
                    @elseif($statusD === 'Pending')
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-black bg-amber-100 text-amber-800 border border-amber-200">
                            👀 Siap Diperiksa
                        </span>
                    @elseif($statusD === 'Ditolak')
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-rose-50 text-rose-700 border border-rose-200" title="{{ $dt->catatan_dekan ? 'Catatan: '.$dt->catatan_dekan : 'Dosen masih mengerjakan perbaikan' }}">
                            ⏳ Dosen Masih Revisi
                        </span>
                    @elseif($statusD === 'Disetujui')
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Disetujui
                        </span>
                    @endif
                </div>
            </td>

            {{-- KOLOM INTEGRASI PENELITIAN --}}
            <td class="border border-gray-200 px-6 py-4 text-center">
                @if($dt->is_penelitian)
                    <span class="text-emerald-600 bg-emerald-100 rounded-full p-1 inline-block">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                    </span>
                @else
                    <span class="text-gray-200">—</span>
                @endif
            </td>

            {{-- KOLOM INTEGRASI PENGABMAS --}}
            <td class="border border-gray-200 px-6 py-4 text-center">
                @if($dt->is_pengabmas)
                    <span class="text-blue-600 bg-blue-100 rounded-full p-1 inline-block">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                    </span>
                @else
                    <span class="text-gray-200">—</span>
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="12" class="border border-gray-200 px-6 py-12 text-center">
                <p class="text-sm text-gray-500">Tidak ada data mata kuliah ditemukan.</p>
            </td>
        </tr>
        @endforelse
    </tbody>
</table>
</div>
<div class="mt-6">
    {{ $data_portofolio->appends(request()->query())->links() }}
</div>
            </div>
        </div>
    </div>

    <script>
        function searchTable() {
            let input = document.getElementById("searchInput");
            let filter = input.value.toUpperCase();
            let table = document.getElementById("portofolioTable");
            let tr = table.getElementsByTagName("tr");

            for (let i = 1; i < tr.length; i++) {
                let td = tr[i].getElementsByClassName("search-target");
                let found = false;
                for (let j = 0; j < td.length; j++) {
                    if (td[j].innerHTML.toUpperCase().indexOf(filter) > -1 || (td[j].value && td[j].value.toUpperCase().indexOf(filter) > -1)) {
                        found = true;
                        break;
                    }
                }
                tr[i].style.display = found ? "" : "none";
            }
        }

        function editCoordinator(kodeMk, tahunAkademik) {
            const key = kodeMk + '-' + tahunAkademik.replace('/', '-');
            document.getElementById('coordinator-container-' + key).classList.add('hidden');
            document.getElementById('coordinator-form-' + key).classList.remove('hidden');
        }

        function cancelEdit(kodeMk, tahunAkademik) {
            const key = kodeMk + '-' + tahunAkademik.replace('/', '-');
            document.getElementById('coordinator-container-' + key).classList.remove('hidden');
            document.getElementById('coordinator-form-' + key).classList.add('hidden');
        }

        function saveCoordinator(kodeMk, tahunAkademik) {
            const key = kodeMk + '-' + tahunAkademik.replace('/', '-');
            const input = document.getElementById('coordinator-input-' + key);
            const newName = input.value.trim();

            fetch('{{ route("portofolio.update_koordinator") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    kode_mk: kodeMk,
                    tahun_akademik: tahunAkademik,
                    dosen_koordinator: newName
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('coordinator-text-' + key).innerText = newName || '-';
                    cancelEdit(kodeMk, tahunAkademik);
                } else {
                    alert('Gagal menyimpan nama dosen koordinator.');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Terjadi kesalahan jaringan.');
            });
        }

        function updateFilters(param, value) {
            const url = new URL(window.location.href);
            if (value) {
                url.searchParams.set(param, value);
            } else {
                url.searchParams.delete(param);
            }
            // Reset page number on filter changes
            url.searchParams.delete('page');
            window.location.href = url.toString();
        }

        function openHistoryModal(kodeMk, angkatan, period = {}) {
            const container = document.getElementById('history-timeline-container');
            container.innerHTML = '<div class="text-center py-6 text-gray-500 text-sm">Memuat riwayat verifikasi...</div>';
            document.getElementById('historyModal').classList.remove('hidden');

            const query = new URLSearchParams(Object.fromEntries(Object.entries(period).filter(([, v]) => v)));
            fetch(`/portofolio/history/${kodeMk}/${angkatan}?${query.toString()}`)
                .then(res => res.json())
                .then(data => {
                    if (!data.success || !data.histories || data.histories.length === 0) {
                        container.innerHTML = '<div class="text-center py-6 text-gray-500 text-sm">Belum ada riwayat verifikasi untuk portofolio ini.</div>';
                        return;
                    }

                    let html = '<div class="relative border-l-2 border-slate-200 ml-4 space-y-6 my-2">';
                    data.histories.forEach(h => {
                        const isApproved = h.status === 'Disetujui';
                        const isRejected = h.status === 'Ditolak';
                        const dotColor = isApproved ? 'bg-emerald-500 ring-emerald-100' : (isRejected ? 'bg-rose-500 ring-rose-100' : 'bg-indigo-500 ring-indigo-100');
                        const badgeClass = isApproved ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : (isRejected ? 'bg-rose-100 text-rose-800 border-rose-200' : 'bg-indigo-100 text-indigo-800 border-indigo-200');

                        html += `
                            <div class="relative pl-6">
                                <div class="absolute -left-[9px] top-1.5 w-4 h-4 rounded-full ${dotColor} ring-4"></div>
                                <div class="bg-slate-50 border border-slate-200 rounded-lg p-3 shadow-xs">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <span class="text-xs font-bold text-slate-800">${h.role_label}: ${h.verifier_name || 'Verifikator'}</span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border ${badgeClass}">
                                            ${h.status}
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mb-2 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        Waktu: ${h.created_at_formatted}
                                    </div>
                                    ${h.catatan ? `
                                        <div class="mt-2 text-xs bg-rose-50 border border-rose-200 rounded-md p-2.5 text-rose-900">
                                            <div class="font-bold text-[11px] text-rose-700 flex items-center gap-1 mb-1">
                                                <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                                Catatan Revisi / Alasan Penolakan:
                                            </div>
                                            <p class="whitespace-pre-line text-xs font-medium">${h.catatan}</p>
                                        </div>
                                    ` : ''}
                                </div>
                            </div>
                        `;
                    });
                    html += '</div>';
                    container.innerHTML = html;
                })
                .catch(err => {
                    console.error(err);
                    container.innerHTML = '<div class="text-center py-6 text-rose-500 text-sm">Gagal memuat riwayat verifikasi.</div>';
                });
        }

        function closeHistoryModal() {
            document.getElementById('historyModal').classList.add('hidden');
        }

        function openVerifyModal(kodeMk, angkatan, role, currentStatus, currentCatatan) {
            document.getElementById('verify-kode-mk').value = kodeMk;
            document.getElementById('verify-angkatan').value = angkatan;
            document.getElementById('verify-role').value = role;
            document.getElementById('verify-status').value = currentStatus;
            document.getElementById('verify-catatan').value = currentCatatan || '';
            
            toggleCatatanField();
            document.getElementById('verifyModal').classList.remove('hidden');
        }

        function closeVerifyModal() {
            document.getElementById('verifyModal').classList.add('hidden');
        }

        function toggleCatatanField() {
            const status = document.getElementById('verify-status').value;
            const container = document.getElementById('verify-catatan-container');
            if (status === 'Ditolak') {
                container.classList.remove('hidden');
            } else {
                container.classList.add('hidden');
            }
        }

        function submitVerify() {
            const kodeMk = document.getElementById('verify-kode-mk').value;
            const angkatan = document.getElementById('verify-angkatan').value;
            const role = document.getElementById('verify-role').value;
            const status = document.getElementById('verify-status').value;
            const catatan = document.getElementById('verify-catatan').value;

            if (status === 'Ditolak' && !catatan.trim()) {
                alert('Catatan revisi wajib diisi jika status ditolak.');
                return;
            }

            fetch('{{ route("portofolio.verify") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    kode_mk: kodeMk,
                    angkatan: angkatan,
                    role: role,
                    status: status,
                    catatan: catatan
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Gagal memperbarui verifikasi.');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Terjadi kesalahan jaringan.');
            });
        }
    </script>

    <!-- Modal Verifikasi -->
    <div id="verifyModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeVerifyModal()"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-emerald-100 sm:mx-0 sm:h-10 sm:w-10">
                            <svg class="h-6 w-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                            <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                Verifikasi Portofolio
                            </h3>
                            <div class="mt-4 space-y-4">
                                <input type="hidden" id="verify-kode-mk">
                                <input type="hidden" id="verify-angkatan">
                                <input type="hidden" id="verify-role">
                                
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Status Verifikasi</label>
                                    <select id="verify-status" onchange="toggleCatatanField()" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm">
                                        <option value="Pending">Pending</option>
                                        <option value="Disetujui">Disetujui</option>
                                        <option value="Ditolak">Ditolak</option>
                                    </select>
                                </div>

                                <div id="verify-catatan-container" class="hidden">
                                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Catatan Revisi / Penolakan</label>
                                    <textarea id="verify-catatan" rows="3" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm" placeholder="Tulis alasan penolakan atau revisi..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse gap-2">
                    <button type="button" onclick="submitVerify()" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-emerald-600 text-base font-medium text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 sm:ml-3 sm:w-auto sm:text-sm">
                        Simpan
                    </button>
                    <button type="button" onclick="closeVerifyModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 sm:mt-0 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Riwayat Verifikasi -->
    <div id="historyModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="history-modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" aria-hidden="true" onclick="closeHistoryModal()"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <div class="bg-gradient-to-r from-slate-800 to-slate-900 px-6 py-4 flex items-center justify-between">
                    <div class="flex items-center gap-2 text-white">
                        <svg class="w-5 h-5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <h3 class="text-base font-bold text-white" id="history-modal-title">
                            Riwayat Verifikasi & Revisi
                        </h3>
                    </div>
                    <button type="button" onclick="closeHistoryModal()" class="text-slate-400 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <div class="p-6 bg-white max-h-[70vh] overflow-y-auto">
                    <div id="history-timeline-container">
                        <div class="text-center py-6 text-gray-500 text-sm">Memuat riwayat verifikasi...</div>
                    </div>
                </div>
                <div class="bg-slate-50 px-6 py-3 border-t border-slate-100 flex justify-end">
                    <button type="button" onclick="closeHistoryModal()" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-800 rounded-lg text-xs font-bold transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>