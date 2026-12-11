<div>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="font-extrabold text-2xl text-slate-800 leading-tight">
                    {{ __('Daftar RPS') }}
                </h2>
                <p class="text-sm text-slate-500 mt-1">Daftar Rencana Program Pembelajaran Semester (RPS) Berbasis OBE</p>
            </div>
            <div class="flex items-center gap-3">
                <button type="button"
                        wire:click="openUploadDocxModal"
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-white border border-slate-300 text-slate-700 rounded-xl font-bold text-xs uppercase tracking-widest shadow-sm hover:bg-slate-50 focus:outline-none transition ease-in-out duration-150">
                    <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                    Upload RPS (.docx)
                </button>
                <a href="{{ route('rps.create') }}" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-indigo-600 to-violet-600 text-white rounded-xl font-bold text-xs uppercase tracking-widest shadow-xl hover:from-indigo-500 hover:to-violet-500 focus:outline-none transition ease-in-out duration-150">
                    + Buat RPS Baru
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Flash Message -->
            @if (session()->has('message'))
                <div class="mb-4 p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl flex items-center gap-3 shadow-sm">
                    <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span class="text-xs font-bold">{{ session('message') }}</span>
                </div>
            @endif

            @if (session()->has('error'))
                <div class="mb-4 p-4 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl flex items-center gap-3 shadow-sm">
                    <svg class="w-5 h-5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span class="text-xs font-bold">{{ session('error') }}</span>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-xl sm:rounded-2xl border border-slate-100 p-4 sm:p-6 space-y-6">
                <!-- Search & Filters -->
                <div class="flex flex-col md:flex-row gap-4 justify-between items-center">
                    <div class="relative w-full md:w-96">
                        <input type="text" 
                               wire:model.live.debounce.300ms="search" 
                               placeholder="Cari kode/nama MK atau koordinator..." 
                               class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm pr-10 pl-4 text-xs py-2">
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-4 w-full md:w-auto justify-end">
                        <!-- Filter Tahun Ajaran -->
                        <div class="flex items-center gap-2">
                            <label class="text-[10px] font-black uppercase tracking-wider text-slate-500">Tahun Ajaran</label>
                            <select wire:model.live="filterTahunAjaran" class="rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-xs py-1.5 px-3 bg-white">
                                <option value="">Semua</option>
                                @foreach($listTahunAjaran as $ta)
                                    <option value="{{ $ta }}">{{ $ta }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Filter Status Persetujuan -->
                        <div class="flex items-center gap-2">
                            <label class="text-[10px] font-black uppercase tracking-wider text-slate-500">Status</label>
                            <select wire:model.live="filterStatus" class="rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-xs py-1.5 px-3 bg-white">
                                <option value="">Semua Status</option>
                                <option value="Pending">Pending</option>
                                <option value="Sudah Direvisi">Sudah Direvisi (Perlu Ditinjau)</option>
                                <option value="Disetujui">Disetujui</option>
                                <option value="Ditolak">Ditolak</option>
                            </select>
                        </div>

                        <!-- Sort By -->
                        <div class="flex items-center gap-2">
                            <label class="text-[10px] font-black uppercase tracking-wider text-slate-500">Urutkan</label>
                            <select wire:model.live="sortBy" class="rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-xs py-1.5 px-3 bg-white">
                                <option value="created_at">Tanggal Dibuat</option>
                                <option value="tahun_ajaran">Tahun Ajaran</option>
                            </select>
                            <select wire:model.live="sortDirection" class="rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-xs py-1.5 px-3 bg-white">
                                <option value="desc">Terbaru/Terbesar</option>
                                <option value="asc">Terlama/Terkecil</option>
                            </select>
                        </div>

                        <!-- Items Per Page -->
                        <div class="flex items-center gap-2">
                            <label class="text-[10px] font-black uppercase tracking-wider text-slate-500">Tampilkan</label>
                            <select wire:model.live="perPage" class="rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-xs py-1.5 px-3 bg-white">
                                <option value="10">10 data</option>
                                <option value="20">20 data</option>
                                <option value="all">Semua</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Table -->
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full border-collapse bg-white overflow-hidden shadow-sm">
                        <thead class="bg-slate-50 text-slate-600 text-[10px] font-black uppercase tracking-widest text-left border-b border-slate-200">
                            <tr>
                                <th class="p-4 w-12 text-center">No</th>
                                <th class="p-4 w-36 text-center">Aksi</th>
                                <th class="p-4 w-48">Mata Kuliah</th>
                                <th class="p-4 w-48">Dosen Koordinator</th>
                                <th class="p-4 w-40">Program Studi</th>
                                <th class="p-4 w-32">Tahun Ajaran</th>
                                <th class="p-4 w-32">Tanggal Dibuat</th>
                                <th class="p-4 w-40 text-center">Status</th>
                                <th class="p-4 w-32 text-center">Kelengkapan</th>
                                <th class="p-4 w-28 text-center">Pertemuan</th>
                                <th class="p-4 w-28 text-center">Integrasi Penelitian</th>
                                <th class="p-4 w-28 text-center">Integrasi PkM</th>
                            </tr>
                        </thead>
                        <tbody class="text-xs text-slate-600 divide-y divide-slate-100">
                            @forelse ($rpsList as $rps)
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="p-4 text-center font-bold text-slate-400">
                                        {{ $loop->iteration + ($rpsList->firstItem() - 1) }}
                                    </td>
                                    <td class="p-4 text-center">
                                        <div class="flex flex-col gap-2 items-center justify-center">
                                            <!-- Download Buttons -->
                                            <div class="flex items-center gap-1.5 justify-center flex-wrap">
                                                <a href="{{ route('rps.pdf', $rps->id) }}" target="_blank"
                                                   class="inline-flex items-center px-2 py-1 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-lg font-bold text-[9px] uppercase hover:bg-emerald-100/70 transition-all shadow-xs gap-1"
                                                   title="Download PDF">
                                                    <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                                    PDF
                                                </a>
                                                {{-- Tombol Manual (Hidden Sementara)
                                                <a href="{{ route('rps.manual', $rps->id) }}" target="_blank"
                                                   class="inline-flex items-center px-2 py-1 bg-amber-50 border border-amber-200 text-amber-700 rounded-lg font-bold text-[9px] uppercase hover:bg-amber-100/70 transition-all shadow-xs gap-1"
                                                   title="Download Manual (Preview & Print)">
                                                    <svg class="w-3 h-3 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                                    Manual
                                                </a>
                                                --}}
                                                 <a href="{{ route('rps.mbz', ['id' => $rps->id, 'version' => 'lama']) }}"
                                                    class="inline-flex items-center px-2 py-1 bg-violet-50 border border-violet-200 text-violet-700 rounded-lg font-bold text-[9px] uppercase hover:bg-violet-100/70 transition-all shadow-xs gap-1"
                                                    title="Download SCALSA Backup (.mbz)">
                                                     <svg class="w-3 h-3 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                                     SCALSA
                                                 </a>
                                                <button type="button" wire:click="openDownloadModal({{ $rps->id }})"
                                                   class="inline-flex items-center px-2 py-1 bg-teal-50 border border-teal-200 text-teal-700 rounded-lg font-bold text-[9px] uppercase hover:bg-teal-100/70 transition-all shadow-xs gap-1"
                                                   title="Download Format Nilai Panjang (.xlsx)">
                                                    <svg class="w-3 h-3 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                                    Format Nilai (.xlsx)
                                                </button>
                                            </div>
                                            <!-- Action Buttons -->
                                            <div class="flex items-center gap-1">
                                                <button type="button" 
                                                        wire:click="viewDetail({{ $rps->id }})" 
                                                        class="inline-flex items-center px-1.5 py-0.5 bg-slate-50 border border-slate-200 text-slate-700 rounded-lg font-bold text-[9px] uppercase hover:bg-slate-100 transition-all"
                                                        title="Detail">
                                                    Detail
                                                </button>
                                                 @if(auth()->user()->canEditOrDeleteRps($rps))
                                                     <a href="{{ route('rps.edit', $rps->id) }}"
                                                        class="inline-flex items-center px-1.5 py-0.5 bg-blue-50 border border-blue-200 text-blue-700 rounded-lg font-bold text-[9px] uppercase hover:bg-blue-100 transition-all"
                                                        title="Edit">
                                                         Edit
                                                     </a>
                                                 @endif
                                                 @if(! empty($rps->docx_path))
                                                     <a href="{{ route('rps.docx-original', $rps->id) }}"
                                                        class="inline-flex items-center px-1.5 py-0.5 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-lg font-bold text-[9px] uppercase hover:bg-emerald-100 transition-all"
                                                        title="Unduh DOCX Asli ({{ $rps->docx_original_name ?? 'RPS.docx' }})">
                                                         DOCX Asli
                                                     </a>
                                                 @endif
                                                 <button type="button" 
                                                         wire:click="showDuplicateForm({{ $rps->id }})" 
                                                         class="inline-flex items-center px-1.5 py-0.5 bg-amber-50 border border-amber-200 text-amber-700 rounded-lg font-bold text-[9px] uppercase hover:bg-amber-100 transition-all"
                                                         title="Salin">
                                                     Salin
                                                 </button>
                                                 @if(auth()->user()->canEditOrDeleteRps($rps))
                                                      <button type="button" 
                                                              wire:click="deleteRps({{ $rps->id }})" 
                                                              wire:confirm="Apakah Anda yakin ingin menghapus RPS ini?"
                                                              class="inline-flex items-center px-1.5 py-0.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-lg font-bold text-[9px] uppercase hover:bg-rose-100 transition-all"
                                                              title="Hapus">
                                                          Hapus
                                                      </button>
                                                  @endif
                                             </div>
                                         </div>
                                    </td>
                                    <td class="p-4">
                                        <div class="font-bold text-slate-800 text-sm">
                                            {{ $rps->mataKuliah?->nama_mk ?? 'Nama MK Tidak Ditemukan' }}
                                        </div>
                                        <div class="text-[11px] text-slate-500 font-mono mt-0.5 flex items-center gap-2">
                                            <span>Kode: {{ $rps->kode_mk }}</span>
                                            <span>•</span>
                                            <span>{{ $rps->mataKuliah?->sks ?? '-' }} SKS</span>
                                            <span>•</span>
                                            <span>Semester {{ $rps->mataKuliah?->smt ?? '-' }}</span>
                                        </div>
                                    </td>
                                    <td class="p-4 font-semibold text-slate-700">
                                        {{ $rps->koordinator?->name ?? '-' }}
                                    </td>
                                    <td class="p-4 text-slate-500 font-medium">
                                        {{ $singleProdi?->nama_prodi ?? 'S1 Informatika' }}
                                    </td>
                                    <td class="p-4 font-medium text-slate-700">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                            {{ $rps->tahun_ajaran ?: '2025/2026' }}
                                        </span>
                                    </td>
                                    <td class="p-4 font-medium text-slate-600">
                                        {{ $rps->created_at ? $rps->created_at->translatedFormat('d M Y') : '-' }}
                                    </td>
                                    <td class="p-4 text-center">
                                          @php
                                              $status = $rps->status_konfirmasi ?? ($rps->konfirmasi_kaprodi ? 'Disetujui' : 'Pending');
                                          @endphp
                                          <div class="flex flex-col items-center justify-center gap-1.5">
                                              <div class="flex items-center justify-center gap-1">
                                                  @if((int) auth()->user()->level === 1 || auth()->user()->isKaprodiOrSetara())
                                                      <button type="button" 
                                                              wire:click="openKonfirmasiModal({{ $rps->id }})" 
                                                              class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold border transition-all cursor-pointer {{ $status === 'Disetujui' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100/70' : ($status === 'Ditolak' ? 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100/70' : ($status === 'Sudah Direvisi' ? 'bg-indigo-50 text-indigo-700 border-indigo-200 hover:bg-indigo-100/70' : 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100/70')) }}">
                                                          @if($status === 'Disetujui')
                                                              <svg class="w-3 h-3 mr-1 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                                              Disetujui
                                                          @elseif($status === 'Ditolak')
                                                              <svg class="w-3 h-3 mr-1 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                              Ditolak {{ $rps->jumlah_revisi > 0 ? '(Rev #'.$rps->jumlah_revisi.')' : '' }}
                                                          @elseif($status === 'Sudah Direvisi')
                                                              <svg class="w-3 h-3 mr-1 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                                              Sudah Direvisi {{ $rps->jumlah_revisi > 0 ? '(Rev #'.$rps->jumlah_revisi.')' : '' }}
                                                          @else
                                                              <svg class="w-3 h-3 mr-1 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                                              Pending
                                                          @endif
                                                      </button>
                                                  @else
                                                      <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $status === 'Disetujui' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($status === 'Ditolak' ? 'bg-rose-50 text-rose-700 border-rose-200' : ($status === 'Sudah Direvisi' ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-amber-50 text-amber-700 border-amber-200')) }}">
                                                          @if($status === 'Disetujui')
                                                              <svg class="w-3 h-3 mr-1 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                                              Disetujui
                                                          @elseif($status === 'Ditolak')
                                                              <svg class="w-3 h-3 mr-1 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                              Ditolak {{ $rps->jumlah_revisi > 0 ? '(Rev #'.$rps->jumlah_revisi.')' : '' }}
                                                          @elseif($status === 'Sudah Direvisi')
                                                              <svg class="w-3 h-3 mr-1 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                                              Sudah Direvisi {{ $rps->jumlah_revisi > 0 ? '(Rev #'.$rps->jumlah_revisi.')' : '' }}
                                                          @else
                                                              <svg class="w-3 h-3 mr-1 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                                              Pending
                                                          @endif
                                                      </span>
                                                  @endif

                                                  <button type="button" wire:click="openHistoryModal({{ $rps->id }})" class="p-1 rounded-full text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition-all cursor-pointer" title="Lihat Riwayat Review">
                                                      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                  </button>
                                              </div>

                                               @if($status === 'Sudah Direvisi')
                                                   <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[9px] font-black bg-indigo-100 text-indigo-800 border border-indigo-200 shadow-xs">
                                                       ⚡ Siap Diperiksa
                                                   </span>
                                               @elseif($status === 'Pending')
                                                   <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[9px] font-black bg-amber-100 text-amber-800 border border-amber-200 shadow-xs">
                                                       👀 Siap Diperiksa
                                                   </span>
                                               @elseif($status === 'Ditolak')
                                                   <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[9px] font-bold bg-rose-50 text-rose-700 border border-rose-200" title="{{ $rps->catatan_revisi ? 'Catatan: '.$rps->catatan_revisi : 'Dosen masih mengerjakan perbaikan' }}">
                                                       ⏳ Dosen Masih Revisi
                                                   </span>
                                               @elseif($status === 'Disetujui')
                                                   <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                       ✅ Disetujui
                                                   </span>
                                               @endif
                                          </div>
                                     </td>
                                     <td class="p-4 text-center">
                                         @if($rps->isLengkap())
                                             <button type="button" wire:click="openKelengkapanModal({{ $rps->id }})" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[10px] font-bold border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100/70 transition-all cursor-pointer shadow-xs">
                                                 <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                                 Complete
                                             </button>
                                         @else
                                             <button type="button" wire:click="openKelengkapanModal({{ $rps->id }})" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[10px] font-bold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition-all cursor-pointer shadow-xs">
                                                 <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                                                 Cek Kelengkapan
                                             </button>
                                         @endif
                                     </td>
                                     <td class="p-4 text-center">
                                         <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                             {{ $rps->details->count() }} Pertemuan
                                         </span>
                                     </td>
                                     <td class="p-4 text-center">
                                         <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $rps->integrasi_penelitian ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-400 border border-slate-200' }}">
                                             {{ $rps->integrasi_penelitian ? 'Ya' : 'Tidak' }}
                                         </span>
                                     </td>
                                     <td class="p-4 text-center">
                                         <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $rps->integrasi_pkm ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-400 border border-slate-200' }}">
                                             {{ $rps->integrasi_pkm ? 'Ya' : 'Tidak' }}
                                         </span>
                                     </td>
                                 </tr>
                             @empty
                                 <tr>
                                     <td colspan="12" class="p-8 text-center text-slate-400 italic">
                                         Tidak ada data RPS ditemukan.
                                     </td>
                                 </tr>
                             @endforelse
                         </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="mt-4">
                    {{ $rpsList->links() }}
                </div>
            </div>

            <!-- Summary / Rekap Integrasi Penelitian & PkM -->
            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Card 1: Total RPS -->
                <div class="bg-white overflow-hidden shadow-md rounded-2xl border border-slate-100 p-5 flex items-center gap-4 hover:shadow-lg transition-all duration-200">
                    <div class="p-3.5 bg-indigo-50 rounded-xl text-indigo-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Total RPS</p>
                        <h4 class="text-2xl font-extrabold text-slate-800 mt-1">{{ $totalRps }}</h4>
                    </div>
                </div>

                <!-- Card 2: Terintegrasi Penelitian -->
                <div class="bg-white overflow-hidden shadow-md rounded-2xl border border-slate-100 p-5 flex items-center gap-4 hover:shadow-lg transition-all duration-200">
                    <div class="p-3.5 bg-emerald-50 rounded-xl text-emerald-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path></svg>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Integrasi Penelitian</p>
                        <h4 class="text-2xl font-extrabold text-emerald-600 mt-1">
                            {{ $rekapPenelitian }}
                            <span class="text-slate-400 text-xs font-normal ml-1">({{ $totalRps > 0 ? round(($rekapPenelitian / $totalRps) * 100) : 0 }}%)</span>
                        </h4>
                    </div>
                </div>

                <!-- Card 3: Terintegrasi PkM -->
                <div class="bg-white overflow-hidden shadow-md rounded-2xl border border-slate-100 p-5 flex items-center gap-4 hover:shadow-lg transition-all duration-200">
                    <div class="p-3.5 bg-sky-50 rounded-xl text-sky-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Integrasi PkM</p>
                        <h4 class="text-2xl font-extrabold text-sky-600 mt-1">
                            {{ $rekapPkM }}
                            <span class="text-slate-400 text-xs font-normal ml-1">({{ $totalRps > 0 ? round(($rekapPkM / $totalRps) * 100) : 0 }}%)</span>
                        </h4>
                    </div>
                </div>

                <!-- Card 4: Terintegrasi Keduanya -->
                <div class="bg-white overflow-hidden shadow-md rounded-2xl border border-slate-100 p-5 flex items-center gap-4 hover:shadow-lg transition-all duration-200">
                    <div class="p-3.5 bg-violet-50 rounded-xl text-violet-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Penelitian &amp; PkM</p>
                        <h4 class="text-2xl font-extrabold text-violet-600 mt-1">
                            {{ $rekapBoth }}
                            <span class="text-slate-400 text-xs font-normal ml-1">({{ $totalRps > 0 ? round(($rekapBoth / $totalRps) * 100) : 0 }}%)</span>
                        </h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detail Modal -->
    @if ($showDetailModal && $selectedRps)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-5xl w-full max-h-[90vh] overflow-hidden shadow-2xl flex flex-col border border-slate-100">
                <!-- Modal Header -->
                <div class="p-6 bg-slate-900 text-white flex justify-between items-start">
                    <div>
                        <div class="text-[10px] font-bold text-indigo-400 uppercase tracking-widest">Detail RPS OBE</div>
                        <h3 class="text-lg font-black mt-1">{{ $selectedRps->kode_mk }} - {{ $selectedRps->mataKuliah?->nama_mk ?? '-' }}</h3>
                        <p class="text-xs text-slate-400 mt-1">Koordinator: {{ $selectedRps->koordinator?->name ?? '-' }} | Prodi: {{ $singleProdi?->nama_prodi ?? 'S1 Informatika' }} | Tahun Ajaran: {{ $selectedRps->tahun_ajaran ?: '2025/2026' }}</p>
                    </div>
                    <button type="button" wire:click="closeDetailModal" class="text-slate-400 hover:text-white transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 overflow-y-auto space-y-8 flex-1 custom-scrollbar text-xs">
                    <!-- Section 1: Informasi Dasar -->
                    <div class="space-y-4">
                        <h4 class="text-sm font-black text-slate-800 uppercase tracking-widest flex items-center gap-2">
                            <span class="w-1.5 h-4 bg-indigo-500 rounded-full"></span>
                            Informasi Dasar
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-slate-50 p-4 rounded-xl border border-slate-100">
                            <div class="space-y-2">
                                <div class="font-bold text-slate-400 uppercase text-[9px] tracking-wider">Deskripsi Mata Kuliah</div>
                                <div class="text-slate-700 leading-relaxed">{{ $selectedRps->deskripsi ?: 'Tidak ada deskripsi' }}</div>
                            </div>
                            <div class="space-y-3">
                                <div>
                                    <div class="font-bold text-slate-400 uppercase text-[9px] tracking-wider mb-1">Dosen Pengampu</div>
                                    <div class="flex flex-wrap gap-1">
                                        @forelse($selectedRps->pengampu as $p)
                                            <span class="bg-white border border-slate-200 px-2 py-0.5 rounded-full text-[10px] font-bold text-slate-600 shadow-sm">{{ $p->name }}</span>
                                        @empty
                                            <span class="text-slate-400 italic">Tidak ada dosen pengampu</span>
                                        @endforelse
                                    </div>
                                </div>
                                <div>
                                    <div class="font-bold text-slate-400 uppercase text-[9px] tracking-wider">Mata Kuliah Prasyarat</div>
                                    <div class="font-semibold text-slate-700 mt-0.5">{{ $selectedRps->prasyarat_kode_mk ? $selectedRps->prasyarat_kode_mk : '-' }}</div>
                                </div>
                                <div>
                                    <div class="font-bold text-slate-400 uppercase text-[9px] tracking-wider">Integrasi Penelitian &amp; PkM</div>
                                    <div class="flex items-center gap-2 mt-1">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $selectedRps->integrasi_penelitian ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-400 border border-slate-200' }}">
                                            Penelitian: {{ $selectedRps->integrasi_penelitian ? 'Ya' : 'Tidak' }}
                                        </span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $selectedRps->integrasi_pkm ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-400 border border-slate-200' }}">
                                            PkM: {{ $selectedRps->integrasi_pkm ? 'Ya' : 'Tidak' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="space-y-2">
                                <div class="font-bold text-slate-400 uppercase text-[9px] tracking-wider">Bahan Kajian</div>
                                @if(is_array($selectedRps->bahan_kajian))
                                    @php
                                        $isHtml = count($selectedRps->bahan_kajian) === 1 && (str_contains($selectedRps->bahan_kajian[0] ?? '', '<') || str_contains($selectedRps->bahan_kajian[0] ?? '', '&lt;'));
                                    @endphp

                                    @if($isHtml)
                                        <div class="text-xs text-slate-700 space-y-1 prose prose-slate max-w-none">
                                            {!! $selectedRps->bahan_kajian[0] !!}
                                        </div>
                                    @else
                                        <ul class="list-decimal list-inside space-y-1 text-slate-700 text-xs">
                                            @forelse($selectedRps->bahan_kajian as $bk)
                                                @if(!empty($bk)) <li>{{ $bk }}</li> @endif
                                            @empty
                                                <span class="text-slate-400 italic">Tidak ada bahan kajian</span>
                                            @endforelse
                                        </ul>
                                    @endif
                                @else
                                    <span class="text-slate-400 italic">Tidak ada bahan kajian</span>
                                @endif
                            </div>
                            <div class="space-y-2">
                                <div class="font-bold text-slate-400 uppercase text-[9px] tracking-wider">Pustaka</div>
                                <ul class="list-decimal list-inside space-y-1 text-slate-700">
                                    @if(is_array($selectedRps->pustaka))
                                        @forelse($selectedRps->pustaka as $pustaka)
                                            @if(!empty($pustaka)) <li>{{ $pustaka }}</li> @endif
                                        @empty
                                            <span class="text-slate-400 italic">Tidak ada pustaka utama</span>
                                        @endforelse
                                    @else
                                        <span class="text-slate-400 italic">Tidak ada pustaka utama</span>
                                    @endif
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Rencana Pembelajaran -->
                    <div class="space-y-4">
                        <h4 class="text-sm font-black text-slate-800 uppercase tracking-widest flex items-center gap-2">
                            <span class="w-1.5 h-4 bg-indigo-500 rounded-full"></span>
                            Rencana Pembelajaran Mingguan
                        </h4>
                        <div class="overflow-x-auto rounded-xl border border-slate-200 shadow-sm">
                            <table class="w-full border-collapse bg-white">
                                <thead class="bg-slate-50 text-slate-600 text-[9px] font-black uppercase tracking-widest text-center border-b border-slate-200">
                                    <tr>
                                        <th class="p-2 border-r border-slate-100 w-16">MG & PT</th>
                                        <th class="p-2 border-r border-slate-100 w-28">Waktu</th>
                                        <th class="p-2 border-r border-slate-100 w-24">Sub-CPMK</th>
                                        <th class="p-2 border-r border-slate-100">Indikator</th>
                                        <th class="p-2 border-r border-slate-100">Metode & Penilaian</th>
                                        <th class="p-2 border-r border-slate-100">Pengalaman Belajar</th>
                                        <th class="p-2 border-r border-slate-100">Pustaka</th>
                                        <th class="p-2 w-16">Bobot</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse($selectedRps->details as $detail)
                                        <tr class="hover:bg-slate-50/50">
                                            <td class="p-2.5 border-r border-slate-100 text-center font-bold">
                                                M{{ $detail->minggu }} | P{{ $detail->pertemuan }}
                                            </td>
                                            <td class="p-2.5 border-r border-slate-100 text-center font-mono text-[9px] text-slate-500">
                                                {{ $detail->waktu }}
                                            </td>
                                            <td class="p-2.5 border-r border-slate-100 font-bold text-center text-indigo-600 text-[10px]">
                                                {{ $detail->sub_cpmk ?: '-' }}
                                            </td>
                                            <td class="p-2.5 border-r border-slate-100 text-slate-600 leading-relaxed">
                                                {{ $detail->indikator }}
                                            </td>
                                            <td class="p-2.5 border-r border-slate-100 text-slate-600">
                                                <div class="font-bold text-[9px] uppercase text-slate-400 mb-0.5">Penilaian:</div>
                                                <div class="mb-2">
                                                    @php
                                                        $mpList = [];
                                                        if ($detail->metode_penilaian) {
                                                            $decoded = json_decode($detail->metode_penilaian, true);
                                                            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                                                $mpList = $decoded;
                                                            } else {
                                                                $mpList = [['label' => $detail->metode_penilaian]];
                                                            }
                                                        }
                                                    @endphp
                                                    @if(empty($mpList))
                                                        -
                                                    @else
                                                        <ul class="list-disc list-inside space-y-0.5">
                                                            @foreach($mpList as $mp)
                                                                @php
                                                                    $label = trim(($mp['custom'] ?? '') ?: ($mp['label'] ?? ''));
                                                                    $bobot = isset($mp['bobot']) ? ': ' . $mp['bobot'] . '%' : '';
                                                                @endphp
                                                                @if(!empty($label))
                                                                    <li>{{ $label }}{{ $bobot }}</li>
                                                                @endif
                                                            @endforeach
                                                        </ul>
                                                    @endif
                                                </div>
                                                <div class="font-bold text-[9px] uppercase text-slate-400 mb-0.5">Pembelajaran:</div>
                                                <div>
                                                    @php
                                                        $mPemb = null;
                                                        if ($detail->metode_pembelajaran) {
                                                            $decoded = json_decode($detail->metode_pembelajaran, true);
                                                            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                                                $mPemb = $decoded;
                                                            }
                                                        }
                                                    @endphp
                                                    @if($mPemb)
                                                        <ul class="list-disc list-inside space-y-0.5">
                                                            @if(!empty($mPemb['luring']) || !empty($mPemb['daring']))
                                                                <li>Mode: {{ !empty($mPemb['luring']) ? 'Luring' : '' }}{{ !empty($mPemb['luring']) && !empty($mPemb['daring']) ? ' & ' : '' }}{{ !empty($mPemb['daring']) ? 'Daring' : '' }}</li>
                                                            @endif
                                                            @if(!empty($mPemb['teknik']))
                                                                <li>Teknik: {{ $mPemb['teknik'] }}</li>
                                                            @endif
                                                            @if(!empty($mPemb['metode']))
                                                                <li>Metode: {{ $mPemb['metode'] }}</li>
                                                            @endif
                                                        </ul>
                                                    @else
                                                        {{ $detail->metode_pembelajaran ?: '-' }}
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="p-2.5 border-r border-slate-100 text-slate-600">
                                                {{ $detail->pengalaman_belajar ?: '-' }}
                                            </td>
                                            <td class="p-2.5 border-r border-slate-100 text-slate-500 italic">
                                                {{ $detail->pustaka ?: '-' }}
                                            </td>
                                            <td class="p-2.5 text-center font-black text-indigo-600 text-[10px]">
                                                {{ $detail->bobot }}%
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="p-4 text-center text-slate-400 italic">Tidak ada data pembelajaran mingguan</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if($selectedRps->details->count() > 0)
                                    <tfoot class="bg-slate-50 border-t border-slate-200">
                                        <tr>
                                            <td colspan="7" class="p-3 text-right font-bold text-slate-600 uppercase text-[10px] tracking-wider">Total Bobot Penilaian</td>
                                            <td class="p-3 text-center font-black text-indigo-600 text-sm">
                                                {{ array_sum(array_column($selectedRps->details->toArray(), 'bobot')) }}%
                                            </td>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>

                    <!-- Section 3: Rencana Tugas & Soal Ujian -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Tugas -->
                        <div class="space-y-4">
                            <h4 class="text-sm font-black text-slate-800 uppercase tracking-widest flex items-center gap-2">
                                <span class="w-1.5 h-4 bg-amber-500 rounded-full"></span>
                                Rencana Tugas Mahasiswa
                            </h4>
                            <div class="space-y-3">
                                @forelse($selectedRps->tugas as $idx => $tugas)
                                    <div class="p-4 bg-white border border-slate-200 rounded-xl space-y-2.5 shadow-sm">
                                        <div class="flex justify-between items-center">
                                            <span class="bg-amber-100 text-amber-800 px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider">Tugas #{{ $idx + 1 }}</span>
                                            <span class="text-[9px] font-bold text-slate-400">Pertemuan: {{ is_array($tugas->pertemuan) ? implode(', ', $tugas->pertemuan) : $tugas->pertemuan }}</span>
                                        </div>
                                        <div>
                                            <div class="font-bold text-[9px] uppercase text-slate-400">Tujuan Tugas</div>
                                            <div class="text-slate-700 font-semibold mt-0.5">{{ $tugas->tujuan }}</div>
                                        </div>
                                        <div>
                                            <div class="font-bold text-[9px] uppercase text-slate-400 mb-1">Kriteria Penilaian</div>
                                            <div class="overflow-x-auto rounded-lg border border-slate-100">
                                                <table class="w-full text-[10px] text-left">
                                                    <thead class="bg-slate-50 text-[9px] font-bold text-slate-500 border-b border-slate-100">
                                                        <tr>
                                                            <th class="p-1.5">Dimensi</th>
                                                            <th class="p-1.5 text-center">Bobot</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @if(is_array($tugas->kriteria))
                                                            @foreach($tugas->kriteria as $krit)
                                                                <tr class="border-b border-slate-50">
                                                                    <td class="p-1.5 text-slate-600 font-medium">{{ $krit['dimensi'] ?? '-' }}</td>
                                                                    <td class="p-1.5 text-center font-bold text-slate-700">{{ $krit['bobot'] ?? 0 }}%</td>
                                                                </tr>
                                                            @endforeach
                                                        @endif
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="p-4 bg-slate-50 border border-dashed border-slate-200 rounded-xl text-center text-slate-400 italic">Tidak ada tugas terdaftar</div>
                                @endforelse
                            </div>
                        </div>

                        <!-- Ujian (UTS & UAS) -->
                        <div class="space-y-4">
                            <h4 class="text-sm font-black text-slate-800 uppercase tracking-widest flex items-center gap-2">
                                <span class="w-1.5 h-4 bg-rose-500 rounded-full"></span>
                                Rancangan Soal Ujian
                            </h4>
                            <div class="space-y-4">
                                <!-- UTS -->
                                <div class="p-4 bg-rose-50/20 border border-rose-100 rounded-xl space-y-3">
                                    <h5 class="text-[10px] font-black text-rose-700 uppercase tracking-widest border-b border-rose-100 pb-1.5">Ujian Tengah Semester (UTS)</h5>
                                    <div class="space-y-2">
                                        @forelse($selectedRps->ujian->where('tipe', 'UTS') as $uts)
                                            <div class="bg-white p-3 rounded-lg border border-slate-100 space-y-2 shadow-xs">
                                                <div class="flex justify-between items-center text-[9px] font-bold text-slate-400">
                                                    <span>Tipe: {{ $uts->tipe_soal }}</span>
                                                    <span>Jml Soal: {{ $uts->jumlah_soal }}</span>
                                                </div>
                                                <div>
                                                    <div class="text-[9px] font-bold text-slate-400 uppercase">Detail Materi & Soal</div>
                                                    <div class="text-slate-700 mt-0.5 leading-relaxed">{{ $uts->materi['detail_soal'] ?? '-' }}</div>
                                                </div>
                                            </div>
                                        @empty
                                            <div class="text-center text-slate-400 italic py-2">Tidak ada soal UTS yang dirancang</div>
                                        @endforelse
                                    </div>
                                </div>

                                <!-- UAS -->
                                <div class="p-4 bg-indigo-50/20 border border-indigo-100 rounded-xl space-y-3">
                                    <h5 class="text-[10px] font-black text-indigo-700 uppercase tracking-widest border-b border-indigo-100 pb-1.5">Ujian Akhir Semester (UAS)</h5>
                                    <div class="space-y-2">
                                        @forelse($selectedRps->ujian->where('tipe', 'UAS') as $uas)
                                            <div class="bg-white p-3 rounded-lg border border-slate-100 space-y-2 shadow-xs">
                                                <div class="flex justify-between items-center text-[9px] font-bold text-slate-400">
                                                    <span>Tipe: {{ $uas->tipe_soal }}</span>
                                                    <span>Jml Soal: {{ $uas->jumlah_soal }}</span>
                                                </div>
                                                <div>
                                                    <div class="text-[9px] font-bold text-slate-400 uppercase">Detail Materi & Soal</div>
                                                    <div class="text-slate-700 mt-0.5 leading-relaxed">{{ $uas->materi['detail_soal'] ?? '-' }}</div>
                                                </div>
                                            </div>
                                        @empty
                                            <div class="text-center text-slate-400 italic py-2">Tidak ada soal UAS yang dirancang</div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end">
                    <button type="button" 
                            wire:click="closeDetailModal" 
                            class="px-6 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold rounded-xl transition-colors">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Duplication Modal -->
    <x-dialog-modal wire:model="showDuplicateModal">
        <x-slot name="title">
            {{ __('Salin & Sesuaikan RPS') }}
        </x-slot>

        <x-slot name="content">
            <div class="space-y-4">
                <!-- Tahun Ajaran -->
                <div>
                    <x-label for="duplicateTahunAjaran" value="{{ __('Tahun Ajaran') }}" />
                    <x-input id="duplicateTahunAjaran" type="text" class="mt-1 block w-full text-sm" wire:model.defer="duplicateTahunAjaran" placeholder="Contoh: 2025/2026" />
                    <x-input-error for="duplicateTahunAjaran" class="mt-2" />
                </div>

                <!-- Mata Kuliah -->
                <div>
                    <x-label for="duplicateKodeMk" value="{{ __('Mata Kuliah') }}" />
                    <select id="duplicateKodeMk" class="mt-1 block w-full border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-sm" wire:model.defer="duplicateKodeMk">
                        <option value="">-- Pilih Mata Kuliah --</option>
                        @foreach($allMataKuliahs as $mk)
                            <option value="{{ $mk->kode_mk }}">{{ $mk->kode_mk }} - {{ $mk->nama_mk }}</option>
                        @endforeach
                    </select>
                    <x-input-error for="duplicateKodeMk" class="mt-2" />
                </div>

                <!-- Dosen Koordinator -->
                <div>
                    <x-label for="duplicateKoordinatorId" value="{{ __('Dosen Koordinator') }}" />
                    <select id="duplicateKoordinatorId" class="mt-1 block w-full border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-sm" wire:model.defer="duplicateKoordinatorId">
                        <option value="">-- Pilih Dosen Koordinator --</option>
                        @foreach($allDosens as $dosen)
                            <option value="{{ $dosen->id }}">{{ $dosen->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error for="duplicateKoordinatorId" class="mt-2" />
                </div>

                <!-- Program Studi -->
                <div>
                    <x-label value="{{ __('Program Studi') }}" />
                    <div class="mt-1 block w-full border border-slate-200 bg-slate-50 rounded-xl px-3 py-2 text-sm font-medium text-slate-700">
                        {{ $singleProdi?->nama_prodi ?? 'S1 Informatika' }} ({{ $singleProdi?->jenjang ?? 'S1' }})
                    </div>
                </div>
            </div>
        </x-slot>

        <x-slot name="footer">
            <x-secondary-button wire:click="closeDuplicateModal" wire:loading.attr="disabled">
                {{ __('Batal') }}
            </x-secondary-button>

            <x-button class="ml-3 bg-indigo-600 hover:bg-indigo-700" wire:click="saveDuplicate" wire:loading.attr="disabled">
                {{ __('Simpan Salinan') }}
            </x-button>
        </x-slot>
    </x-dialog-modal>

    <!-- Konfirmasi Kaprodi Modal -->
    <x-dialog-modal wire:model="showKonfirmasiModal">
        <x-slot name="title">
            {{ __('Konfirmasi RPS oleh Kaprodi') }}
        </x-slot>

        <x-slot name="content">
            <div class="space-y-4">
                <!-- Status Konfirmasi -->
                <div>
                    <x-label for="konfirmasiStatus" value="{{ __('Status Persetujuan') }}" />
                    <select id="konfirmasiStatus" class="mt-1 block w-full border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-sm" wire:model.live="konfirmasiStatus">
                        <option value="Pending">Pending / Belum Ditinjau</option>
                        <option value="Sudah Direvisi">Sudah Direvisi (Sudah Diperbaiki Dosen)</option>
                        <option value="Disetujui">Setujui (Disetujui & Diterbitkan)</option>
                        <option value="Ditolak">Tolak (Revisi / Butuh Perbaikan)</option>
                    </select>
                    <x-input-error for="konfirmasiStatus" class="mt-2" />
                </div>

                <!-- Catatan Revisi / Komentar Perbaikan -->
                @if($konfirmasiStatus === 'Ditolak')
                    <div>
                        <x-label for="konfirmasiCatatan" value="{{ __('Catatan Revisi / Perbaikan') }}" />
                        <textarea id="konfirmasiCatatan" rows="4" 
                                  class="mt-1 block w-full border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-sm" 
                                  wire:model.defer="konfirmasiCatatan" 
                                  placeholder="Tuliskan catatan perbaikan atau revisi untuk koordinator RPS..."></textarea>
                        <x-input-error for="konfirmasiCatatan" class="mt-2" />
                    </div>
                @endif
            </div>
        </x-slot>

        <x-slot name="footer">
            <x-secondary-button wire:click="closeKonfirmasiModal" wire:loading.attr="disabled">
                {{ __('Batal') }}
            </x-secondary-button>

            <x-button class="ml-3 bg-indigo-600 hover:bg-indigo-700" wire:click="saveKonfirmasi" wire:loading.attr="disabled">
                {{ __('Simpan Status') }}
            </x-button>
        </x-slot>
     </x-dialog-modal>

    <!-- Download Format Nilai Panjang Modal -->
    <x-dialog-modal wire:model="showDownloadModal">
        <x-slot name="title">
            {{ __('Pilih Angkatan untuk Format Nilai Panjang') }}
        </x-slot>

        <x-slot name="content">
            <div class="space-y-4">
                <div>
                    <x-label for="downloadAngkatan" value="{{ __('Angkatan') }}" />
                    <select id="downloadAngkatan" class="mt-1 block w-full border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl shadow-sm text-sm" wire:model.defer="downloadAngkatan">
                        <option value="">-- Pilih Angkatan --</option>
                        @foreach($angkatanList as $angk)
                            <option value="{{ $angk }}">{{ $angk }}</option>
                        @endforeach
                    </select>
                    <x-input-error for="downloadAngkatan" class="mt-2" />
                </div>
            </div>
        </x-slot>

        <x-slot name="footer">
            <x-secondary-button wire:click="closeDownloadModal" wire:loading.attr="disabled">
                {{ __('Batal') }}
            </x-secondary-button>

            <x-button class="ml-3 bg-teal-600 hover:bg-teal-700 text-white" wire:click="downloadFormat" wire:loading.attr="disabled">
                {{ __('Download (.xlsx)') }}
            </x-button>
        </x-slot>
    </x-dialog-modal>

    <!-- Riwayat Review RPS Modal -->
    <x-dialog-modal wire:model="showHistoryModal">
        <x-slot name="title">
            {{ __('Riwayat Review & Perbaikan RPS') }}
        </x-slot>

        <x-slot name="content">
            @if($historyRps)
                <div class="mb-4 bg-slate-50 p-3 rounded-xl border border-slate-100 flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-bold text-slate-800">
                            {{ $historyRps->mataKuliah?->nama_mk ?? 'Mata Kuliah' }} ({{ $historyRps->kode_mk }})
                        </h4>
                        <p class="text-xs text-slate-500 mt-0.5">Program Studi: {{ $singleProdi?->nama_prodi ?? 'S1 Informatika' }} | TA: {{ $historyRps->tahun_ajaran }}</p>
                    </div>
                    <div class="text-right">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">
                            Total Revisi: {{ $historyRps->jumlah_revisi }}x
                        </span>
                    </div>
                </div>

                <div class="space-y-4 max-h-[350px] overflow-y-auto pr-2 custom-scrollbar">
                    @php
                        $logs = $historyRps->reviewLogs()->latest()->get();
                    @endphp
                    @if($logs->isEmpty())
                        <div class="text-center py-6 text-slate-500 text-xs">
                            Belum ada riwayat peninjauan/review untuk RPS ini.
                        </div>
                    @else
                        <div class="space-y-3">
                            @foreach($logs as $log)
                                <div class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/50 flex flex-col gap-2">
                                    <div class="flex items-center justify-between">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold border {{ $log->status === 'Disetujui' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($log->status === 'Ditolak' ? 'bg-rose-50 text-rose-700 border-rose-200' : ($log->status === 'Sudah Direvisi' ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-amber-50 text-amber-700 border-amber-200')) }}">
                                            {{ $log->status }}
                                        </span>
                                        <span class="text-[10px] text-slate-400 font-medium">
                                            {{ $log->created_at->translatedFormat('d M Y, H:i') }}
                                        </span>
                                    </div>
                                    
                                    @if($log->catatan)
                                        <div class="text-xs text-slate-700 italic border-l-2 border-slate-300 pl-2.5 py-1 bg-white rounded-md shadow-xs">
                                            "{{ $log->catatan }}"
                                        </div>
                                    @endif

                                    <div class="text-[10px] text-slate-500 flex items-center gap-1 justify-end font-medium">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                        <span>Oleh: {{ $log->user->name ?? 'System' }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </x-slot>

        <x-slot name="footer">
            <x-secondary-button wire:click="closeHistoryModal" wire:loading.attr="disabled">
                {{ __('Tutup') }}
            </x-secondary-button>
        </x-slot>
    </x-dialog-modal>

    <!-- Kelengkapan RPS Modal -->
    <x-dialog-modal wire:model="showKelengkapanModal" max-width="2xl">
        <x-slot name="title">
            <div class="flex items-center justify-between w-full">
                <span>{{ __('Cek Kelengkapan Dokumen RPS') }}</span>
                @if($kelengkapanRps)
                    @if($isKelengkapanLengkap)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200 mr-4">Lengkap (Complete)</span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-200 mr-4">Belum Lengkap (Incomplete)</span>
                    @endif
                @endif
            </div>
        </x-slot>

        <x-slot name="content">
            @if($kelengkapanRps)
                <div class="mb-4 bg-slate-50 border border-slate-100 p-3.5 rounded-xl flex items-center justify-between text-xs">
                    <div>
                        <div class="font-bold text-slate-800">{{ $kelengkapanRps->mataKuliah?->nama_mk }} ({{ $kelengkapanRps->kode_mk }})</div>
                        <div class="text-[10px] text-slate-500 font-medium mt-0.5">Program Studi: {{ $singleProdi?->nama_prodi ?? 'S1 Informatika' }} | TA: {{ $kelengkapanRps->tahun_ajaran }}</div>
                    </div>
                    <div class="flex items-center gap-1">
                        <span class="text-[10px] font-black uppercase text-slate-400">Koordinator:</span>
                        <span class="font-bold text-slate-700">{{ $kelengkapanRps->koordinator?->name }}</span>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200 max-h-[400px] overflow-y-auto custom-scrollbar">
                    <table class="w-full border-collapse bg-white text-xs">
                        <thead class="bg-slate-50 text-slate-600 text-[10px] font-black uppercase tracking-wider text-left border-b border-slate-200">
                            <tr>
                                <th class="p-3 w-12 text-center border-r border-slate-200">No</th>
                                <th class="p-3 border-r border-slate-200">Aspek</th>
                                <th class="p-3 w-28 text-center border-r border-slate-200">Sesuai</th>
                                <th class="p-3 w-28 text-center">Tidak Sesuai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            {{-- Row A --}}
                            <tr class="bg-slate-50/50 font-bold">
                                <td class="p-3 text-center border-r border-slate-200">A.</td>
                                <td colspan="3" class="p-3">Kelengkapan komponen PPP/RPS:</td>
                            </tr>
                            
                            @php
                                $aspects = [
                                    '1' => ['Cover', $kelengkapanDetails['cover']],
                                    '2' => ['Visi dan Misi Universitas', $kelengkapanDetails['visiMisiUniv']],
                                    '3' => ['Visi dan Misi Fakultas', $kelengkapanDetails['visiMisiFak']],
                                    '4' => ['Visi dan Misi Program Studi', $kelengkapanDetails['visiMisiProdi']],
                                    '5' => ['Identitas Mata Kuliah', $kelengkapanDetails['identitasMk']],
                                    '6' => ['Pengesahan', $kelengkapanDetails['pengesahan']],
                                ];
                            @endphp

                            @foreach($aspects as $num => $data)
                                <tr>
                                    <td class="p-3 text-center border-r border-slate-200 text-slate-400 font-bold">{{ $num }}</td>
                                    <td class="p-3 border-r border-slate-200">{{ $data[0] }}</td>
                                    <td class="p-3 text-center border-r border-slate-200">
                                        @if($data[1])
                                            <span class="text-emerald-600 font-bold text-base">✓</span>
                                        @endif
                                    </td>
                                    <td class="p-3 text-center">
                                        @if(!$data[1])
                                            <span class="text-rose-600 font-bold text-base">✗</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach

                            {{-- Row 7 (Capaian Pembelajaran) --}}
                            <tr>
                                <td class="p-3 text-center border-r border-slate-200 text-slate-400 font-bold">7</td>
                                <td class="p-3 border-r border-slate-200 font-semibold">Capaian Pembelajaran:</td>
                                <td class="p-3 text-center border-r border-slate-200">
                                    @if($kelengkapanDetails['cpl'] && $kelengkapanDetails['cpmk'] && $kelengkapanDetails['subCpmk'] && $kelengkapanDetails['korelasi'])
                                        <span class="text-emerald-600 font-bold text-base">✓</span>
                                    @endif
                                </td>
                                <td class="p-3 text-center">
                                    @if(!($kelengkapanDetails['cpl'] && $kelengkapanDetails['cpmk'] && $kelengkapanDetails['subCpmk'] && $kelengkapanDetails['korelasi']))
                                        <span class="text-rose-600 font-bold text-base">✗</span>
                                    @endif
                                </td>
                            </tr>

                            @php
                                $subAspects = [
                                    'a' => ['Capaian Pembelajaran Lulusan (CPL)', $kelengkapanDetails['cpl']],
                                    'b' => ['Capaian Pembelajaran Mata Kuliah (CPMK)', $kelengkapanDetails['cpmk']],
                                    'c' => ['Kemampuan Akhir Tiap Tahapan Belajar (Sub-CPMK)', $kelengkapanDetails['subCpmk']],
                                    'd' => ['Korelasi CPMK terhadap CPL', $kelengkapanDetails['korelasi']],
                                ];
                            @endphp

                            @foreach($subAspects as $letter => $data)
                                <tr class="bg-slate-50/20">
                                    <td class="p-3 text-center border-r border-slate-200 text-slate-400 font-medium"></td>
                                    <td class="p-3 pl-8 border-r border-slate-200 text-slate-500 font-medium">{{ $letter }}. &nbsp; {{ $data[0] }}</td>
                                    <td class="p-3 text-center border-r border-slate-200">
                                        @if($data[1])
                                            <span class="text-emerald-500 font-semibold text-sm">✓</span>
                                        @endif
                                    </td>
                                    <td class="p-3 text-center">
                                        @if(!$data[1])
                                            <span class="text-rose-500 font-semibold text-sm">✗</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach

                            @php
                                $aspectsPart2 = [
                                    '8' => ['Penilaian', $kelengkapanDetails['penilaian']],
                                    '9' => ['Deskripsi Mata Kuliah', $kelengkapanDetails['deskripsi']],
                                    '10' => ['Uraian Bahan Kajian (Materi Pembelajaran)', $kelengkapanDetails['bahanKajian']],
                                    '11' => ['Pustaka', $kelengkapanDetails['pustaka']],
                                    '12' => ['Daftar Dosen Pengampu', $kelengkapanDetails['dosen']],
                                    '13' => ['Rancangan Pembelajaran Semester (waktu pembelajaran; sub-CPMK; indikator; metode penilaian; metode pembelajaran; pengalaman belajar mahasiswa; pustaka; bobot penilaian (%); pengampu)', $kelengkapanDetails['rancangan']],
                                    '14' => ['Rancangan Tugas (Tujuan, Uraian Tugas, Kriteria Penilaian dan Rubrik Penilaian)', $kelengkapanDetails['tugas']],
                                    '15' => ['Rancangan Soal Ujian', $kelengkapanDetails['ujian']],
                                ];
                            @endphp

                            @foreach($aspectsPart2 as $num => $data)
                                <tr>
                                    <td class="p-3 text-center border-r border-slate-200 text-slate-400 font-bold">{{ $num }}</td>
                                    <td class="p-3 border-r border-slate-200">{{ $data[0] }}</td>
                                    <td class="p-3 text-center border-r border-slate-200">
                                        @if($data[1])
                                            <span class="text-emerald-600 font-bold text-base">✓</span>
                                        @endif
                                    </td>
                                    <td class="p-3 text-center">
                                        @if(!$data[1])
                                            <span class="text-rose-600 font-bold text-base">✗</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach

                            {{-- Row B (Koordinator melakukan pendistribusian...) --}}
                            <tr class="border-t-2 border-slate-200">
                                <td class="p-3 text-center border-r border-slate-200 font-bold">B.</td>
                                <td class="p-3 border-r border-slate-200 font-semibold text-slate-800">
                                    Koordinator melakukan pendistribusian RPS ke mahasiswa melalui SCALSA
                                    @if(!((int) auth()->user()->level === 1 || auth()->user()->isKaprodiOrSetara()))
                                        <div class="text-[10px] text-slate-400 font-normal italic mt-0.5">(Hanya dapat diubah oleh Kaprodi)</div>
                                    @endif
                                </td>
                                <td class="p-3 text-center border-r border-slate-200">
                                    @if((int) auth()->user()->level === 1 || auth()->user()->isKaprodiOrSetara())
                                        <input type="checkbox" wire:click="toggleDistribusiScalsa" {{ $kelengkapanRps->distribusi_scalsa ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 h-4.5 w-4.5 cursor-pointer">
                                    @else
                                        @if($kelengkapanRps->distribusi_scalsa)
                                            <span class="text-emerald-600 font-bold text-base">✓</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="p-3 text-center">
                                    @if((int) auth()->user()->level === 1 || auth()->user()->isKaprodiOrSetara())
                                        <input type="checkbox" wire:click="toggleDistribusiScalsa" {{ !$kelengkapanRps->distribusi_scalsa ? 'checked' : '' }} class="rounded border-slate-300 text-rose-600 focus:ring-rose-500 h-4.5 w-4.5 cursor-pointer">
                                    @else
                                        @if(!$kelengkapanRps->distribusi_scalsa)
                                            <span class="text-rose-600 font-bold text-base">✗</span>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @endif
        </x-slot>

        <x-slot name="footer">
            <div class="flex items-center justify-between w-full">
                <div>
                    @if($kelengkapanRps && $isKelengkapanLengkap)
                        <a href="{{ route('rps.kelengkapan-pdf', $kelengkapanRps->id) }}" target="_blank" class="inline-flex items-center px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs uppercase transition-all shadow-xs gap-1.5 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            Download PDF
                        </a>
                    @endif
                </div>
                <x-secondary-button wire:click="closeKelengkapanModal" wire:loading.attr="disabled">
                    {{ __('Tutup') }}
                </x-secondary-button>
            </div>
        </x-slot>
    </x-dialog-modal>

    <!-- Upload & Import RPS DOCX Modal -->
    <x-dialog-modal wire:model.live="showUploadDocxModal" maxWidth="lg">
        <x-slot name="title">
            <span class="font-bold text-slate-800">Upload &amp; Impor RPS dari Word (.docx)</span>
        </x-slot>

        <x-slot name="content">
            <div class="space-y-4 text-sm text-slate-600">
                <p class="text-xs text-slate-500">
                    Unggah berkas RPS standar SI UNDA (.docx). Sistem akan mengekstrak deskripsi MK, bahan kajian, pustaka, dan jadwal 16 pertemuan secara otomatis sekaligus menyimpan berkas <strong>.docx asli</strong> sebagai lampiran.
                </p>

                <div>
                    <x-label for="docxFile" value="Berkas RPS (.docx)" class="font-bold text-xs" />
                    <input id="docxFile" type="file" wire:model="docxFile" accept=".docx"
                           class="mt-1 block w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" />
                    <x-input-error for="docxFile" class="mt-1" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-label for="docxTahunAjaran" value="Tahun Ajaran" class="font-bold text-xs" />
                        <x-input id="docxTahunAjaran" type="text" wire:model="docxTahunAjaran" placeholder="2026/2027" class="mt-1 block w-full text-xs" />
                        <x-input-error for="docxTahunAjaran" class="mt-1" />
                    </div>

                    <div>
                        <x-label for="docxKodeMk" value="Kode MK (Opsional — Auto-deteksi)" class="font-bold text-xs" />
                        <select id="docxKodeMk" wire:model="docxKodeMk" class="mt-1 block w-full rounded-md border-gray-300 text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">-- Deteksi Otomatis dari DOCX --</option>
                            @foreach($allMataKuliahs as $mkOpt)
                                <option value="{{ $mkOpt->kode_mk }}">{{ $mkOpt->kode_mk }} — {{ $mkOpt->nama_mk }}</option>
                            @endforeach
                        </select>
                        <x-input-error for="docxKodeMk" class="mt-1" />
                    </div>
                </div>
            </div>
        </x-slot>

        <x-slot name="footer">
            <div class="flex items-center justify-end gap-2">
                <x-secondary-button wire:click="closeUploadDocxModal" wire:loading.attr="disabled">
                    Batal
                </x-secondary-button>
                <x-button wire:click="importDocxRps" wire:loading.attr="disabled" wire:target="docxFile,importDocxRps">
                    <span wire:loading.remove wire:target="importDocxRps">Upload &amp; Impor</span>
                    <span wire:loading wire:target="importDocxRps">Memproses...</span>
                </x-button>
            </div>
        </x-slot>
    </x-dialog-modal>

    <style>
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
</div>
