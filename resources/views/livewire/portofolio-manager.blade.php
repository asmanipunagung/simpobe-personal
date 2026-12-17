<div>
    {{-- Notifikasi --}}
    @if (session()->has('message'))
        <div class="mb-4 bg-green-100 border-l-4 border-green-500 text-green-700 p-3 text-sm rounded shadow-sm">{{ session('message') }}</div>
    @endif

    <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
        <div>
            <h3 class="text-lg font-semibold text-gray-800">Portofolio OBE</h3>
            <p class="text-xs text-gray-500 italic">Daftar Mata Kuliah yang Memiliki Portofolio</p>
        </div>

        <div class="flex flex-wrap w-full md:w-auto gap-3 justify-end items-center">
            {{-- Filter Tahun Ajaran --}}
            <select wire:model.live="filterTahun"
                class="block text-sm border-gray-300 rounded-md focus:ring-emerald-500 focus:border-emerald-500">
                <option value="">-- Semua Tahun Ajaran --</option>
                @foreach($list_tahun as $tahun)
                    <option value="{{ $tahun }}">{{ $tahun }}</option>
                @endforeach
            </select>

            {{-- Input Pencarian --}}
            <div class="relative flex-grow max-w-xs">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
                <input type="text" wire:model.live.debounce.300ms="search"
                    placeholder="Cari Mata Kuliah..."
                    class="pl-10 block w-full text-sm border-gray-300 rounded-md focus:ring-emerald-500 focus:border-emerald-500">
            </div>
        </div>
    </div>

    <div class="w-full overflow-x-auto shadow-sm border border-gray-200 rounded-lg">
        <table class="w-full min-w-full border-collapse border border-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="border border-gray-200 px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase w-12">No</th>
                    <th class="border border-gray-200 px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mata Kuliah</th>
                    <th class="border border-gray-200 px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Tahun Ajaran</th>
                    <th class="border border-gray-200 px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Semester</th>
                    <th class="border border-gray-200 px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Penelitian</th>
                    <th class="border border-gray-200 px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Pengabmas</th>
                    <th class="border border-gray-200 px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Aksi</th>
                </tr>
            </thead>
            <tbody class="bg-white">
                @forelse($data_portofolio as $index => $dt)
                <tr class="hover:bg-gray-50 transition">
                    <td class="border border-gray-200 px-4 py-4 text-sm text-gray-500 text-center font-medium">
                        {{ $data_portofolio->firstItem() + $index }}
                    </td>
                    <td class="border border-gray-200 px-6 py-4">
                        <div class="text-sm font-medium text-gray-900">{{ $dt->nama_mk }}</div>
                        <div class="text-sm text-gray-500 font-mono">{{ $dt->kode_mk }}@if($dt->kelas) · Kelas {{ $dt->kelas }}@endif</div>
                    </td>
                    <td class="border border-gray-200 px-6 py-4 text-center text-sm text-gray-600">
                        {{ $dt->tahun_akademik }}
                    </td>
                    <td class="border border-gray-200 px-6 py-4 text-center text-sm text-gray-600 font-semibold uppercase">
                        {{ $dt->semester }}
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

                    <td class="border border-gray-200 px-6 py-4 text-center">
                        @if($dt->hasPortofolio)
                            <div class="flex justify-center items-center gap-2">
                                <a href="{{ route('penilaian.evaluasi_cpmk_hasil', array_filter(['kode_mk' => $dt->kode_mk, 'angkatan' => $dt->angkatan, 'tahun_akademik' => $dt->tahun_akademik, 'semester' => $dt->semester, 'kelas' => $dt->kelas])) }}"
                                   class="inline-flex items-center px-3 py-1.5 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 shadow-sm transition">
                                    <svg class="w-3.5 h-3.5 me-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    Edit
                                </a>
                                <a href="{{ route('portofolio.download', array_filter(['kode_mk' => $dt->kode_mk, 'angkatan' => $dt->angkatan, 'tahun_akademik' => $dt->tahun_akademik, 'semester' => $dt->semester, 'kelas' => $dt->kelas])) }}"
                                   target="_blank"
                                   class="inline-flex items-center px-3 py-1.5 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700 shadow-sm transition">
                                    <svg class="w-3.5 h-3.5 me-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                    </svg>
                                    Download
                                </a>
                            </div>
                        @else
                            <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                Belum Terisi
                            </div>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="border border-gray-200 px-6 py-12 text-center">
                        <p class="text-sm text-gray-500">Tidak ada data mata kuliah ditemukan.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- PAGINATION --}}
    <div class="mt-4 flex items-center justify-between text-sm text-gray-600">
        <span>
            Total: {{ $data_portofolio->total() }} data
            @if($data_portofolio->hasPages())
                &nbsp;·&nbsp; Halaman {{ $data_portofolio->currentPage() }} / {{ $data_portofolio->lastPage() }}
            @endif
        </span>

        @if($data_portofolio->hasPages())
            <div class="flex items-center gap-1">
                {{-- Previous --}}
                @if($data_portofolio->onFirstPage())
                    <span class="px-3 py-1.5 rounded border border-gray-200 text-gray-300 cursor-not-allowed select-none text-xs">‹ Sebelumnya</span>
                @else
                    <button wire:click="previousPage" wire:loading.attr="disabled"
                        class="px-3 py-1.5 rounded border border-gray-200 hover:bg-gray-50 hover:border-gray-300 transition text-xs">
                        ‹ Sebelumnya
                    </button>
                @endif

                {{-- Next --}}
                @if($data_portofolio->hasMorePages())
                    <button wire:click="nextPage" wire:loading.attr="disabled"
                        class="px-3 py-1.5 rounded border border-gray-200 hover:bg-gray-50 hover:border-gray-300 transition text-xs">
                        Berikutnya ›
                    </button>
                @else
                    <span class="px-3 py-1.5 rounded border border-gray-200 text-gray-300 cursor-not-allowed select-none text-xs">Berikutnya ›</span>
                @endif
            </div>
        @endif
    </div>
</div>
