<div class="w-full">
    <div class="bg-white shadow-xl sm:rounded-lg p-6 w-full">
        <div class="text-center mb-8">
            <h1 class="text-2xl font-extrabold uppercase tracking-wider text-gray-900">
                Laporan Analisis CPL ({{ $selected_cpl ?? '...' }})
            </h1>
            <p class="text-gray-600 font-medium italic">Program Studi: {{ $prodi ?? '-' }} | Angkatan: {{ $angkatan ?? '-' }}@if(!empty($kelas)) | Kelas: {{ $kelas }}@endif</p>
            <div class="mt-2 h-1.5 w-40 bg-blue-600 mx-auto rounded-full"></div>
            @if(config('simpobe.personal_mode'))
                <div class="mt-4 inline-block px-4 py-2 rounded-lg border border-amber-300 bg-amber-50 text-amber-900 text-xs font-medium">
                    <strong>Mode Personal (Capaian CPL Parsial):</strong> Nilai CPL dihitung dari mata kuliah yang Anda ampu pada periode terpilih, bukan keseluruhan MK Prodi.
                </div>
            @endif
        </div>

        @include('livewire.partials._kurikulum-selector')

        <div class="no-print grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 mb-8 bg-gray-50 p-5 rounded-xl border border-gray-200 shadow-sm">
            <div>
                <x-label value="Angkatan" class="font-bold" />
                <select wire:model.live="angkatan" class="mt-1 w-full border-gray-300 rounded-md">
                    <option value="">-- Pilih --</option>
                    @foreach($options_angkatan as $y) <option value="{{ $y }}">{{ $y }}</option> @endforeach
                </select>
            </div>
            <div>
                <x-label value="Program Studi" class="font-bold" />
                <select wire:model.live="prodi" disabled class="mt-1 w-full border-gray-300 bg-gray-100 rounded-md cursor-not-allowed">
                    @foreach($options_prodi as $p) 
                        <option value="{{ $p }}">{{ $p }}</option> 
                    @endforeach
                </select>
            </div>
            <div>
                <x-label value="Kelas (Opsional)" class="font-bold text-gray-700" />
                <select wire:model.live="kelas" class="mt-1 w-full border-gray-300 rounded-md">
                    <option value="">-- Semua Kelas --</option>
                    @foreach($options_kelas as $k)
                        <option value="{{ $k }}">Kelas {{ $k }}</option>
                    @endforeach
                </select>
            </div>

            <div class="hidden print:block mt-16">
                <div class="flex justify-end">
                    <div class="text-center w-80">
                        <p>Dicetak Pada: {{ date('d F Y') }}</p>
                        <p class="mt-2">Ketua Program Studi {{ $prodi_login }},</p>
                        <div class="h-20"></div>
                        <p class="font-bold underline uppercase">
                            ( 
                            @if($kaprodi)
                                {{ ($kaprodi->profil->gelar_depan ? $kaprodi->profil->gelar_depan . ' ' : '') . $kaprodi->name . ($kaprodi->profil->gelar_belakang ? ', ' . $kaprodi->profil->gelar_belakang : '') }}
                            @else
                                __________________________
                            @endif
                            )
                        </p>
                        <p>NIDN. {{ $kaprodi->profil->nidn ?? '..........................' }}</p>
                    </div>
                </div>
            </div>
            <div>
                <x-label value="Pilih CPL" class="font-bold text-blue-700" />
                <select wire:model.live="selected_cpl" class="mt-1 w-full border-blue-400 rounded-md font-bold">
                    <option value="">-- Pilih CPL --</option>
                    @foreach($list_cpl as $c) <option value="{{ $c->kode_cpl }}">{{ $c->kode_cpl }} - {{ \Illuminate\Support\Str::limit($c->deskripsi_cpl, 80) }}</option> @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button onclick="window.print()" class="w-full bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition shadow font-bold h-[38px] flex items-center justify-center">
                    PRINT LAPORAN
                </button>
            </div>
            <div class="flex items-end">
                @if($selected_cpl && $angkatan && $prodi)
                    <a href="{{ route('cpl.analisis.pdf', array_merge(['angkatan' => $angkatan, 'selected_cpl' => $selected_cpl, 'kurikulum_id' => $kurikulumId], $kelas ? ['kelas' => $kelas] : [])) }}" 
                       target="_blank" 
                       class="w-full bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-md transition shadow font-bold text-center h-[38px] flex items-center justify-center">
                        DOWNLOAD PDF
                    </a>
                @else
                    <button disabled class="w-full bg-gray-300 text-gray-500 px-4 py-2 rounded-md font-bold cursor-not-allowed h-[38px] flex items-center justify-center">
                        DOWNLOAD PDF
                    </button>
                @endif
            </div>
        </div>

        @if($selected_cpl && $angkatan && $prodi)
            <div class="mb-10">
                <h3 class="font-bold text-lg mb-4 text-blue-900 uppercase border-b-2 border-blue-900 inline-block">I. Integrasi CPL dan CPMK (Struktur Bobot)</h3>
                <div class="overflow-x-auto w-full">
                    <table class="w-full border-collapse border border-gray-400 text-[11px]">
                        <thead class="bg-gray-100 text-center font-bold">
                            <tr>
                                <th class="border border-gray-400 px-2 py-2">CPL</th>
                                <th class="border border-gray-400 px-2 py-2">Nama Mata Kuliah</th>
                                <th class="border border-gray-400 px-2 py-2">CPMK</th>
                                <th class="border border-gray-400 px-1 py-2">MBKM</th>
                                <th class="border border-gray-400 px-1 py-2">Part.</th>
                                <th class="border border-gray-400 px-1 py-2">Obs.</th>
                                @if($prodi !== 'Profesi Ners')
                                    <th class="border border-gray-400 px-1 py-2">Quiz</th>
                                @endif
                                <th class="border border-gray-400 px-1 py-2">{{ $prodi === 'Profesi Ners' ? 'Tulis' : 'UTS' }}</th>
                                @if($prodi !== 'Profesi Ners')
                                    <th class="border border-gray-400 px-1 py-2">UAS</th>
                                @endif
                                <th class="border border-gray-400 px-1 py-2">Prak.</th>
                                <th class="border border-gray-400 px-2 py-2 bg-blue-50">Skor Maks</th>
                                <th class="border border-gray-400 px-2 py-2 bg-green-50">Bobot (%)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($komponen_penilaian as $kp)
                                @php 
                                    $isNers = ($prodi === 'Profesi Ners');
                                    $skor_row = ($kp->mbkm + $kp->kehadiran + $kp->tugas + ($isNers ? 0 : $kp->quiz) + $kp->uts + ($isNers ? 0 : $kp->uas) + $kp->praktik);
                                    $bobot_row = $this->total_skor_maks > 0 ? ($skor_row / $this->total_skor_maks) * 100 : 0;
                                @endphp
                                <tr class="text-center">
                                    <td class="border border-gray-400 px-2 py-1 font-bold">{{ $selected_cpl }}</td>
                                    <td class="border border-gray-400 px-2 py-1 text-left">{{ $kp->mataKuliah->nama_mk ?? $kp->kode_mk }}</td>
                                    <td class="border border-gray-400 px-2 py-1 font-bold">{{ $kp->kode_cpmk }}</td>
                                    <td class="border border-gray-400 px-1 py-1">{{ $kp->mbkm }}</td>
                                    <td class="border border-gray-400 px-1 py-1">{{ $kp->kehadiran }}</td>
                                    <td class="border border-gray-400 px-1 py-1">{{ $kp->tugas }}</td>
                                    @if(!$isNers)
                                        <td class="border border-gray-400 px-1 py-1">{{ $kp->quiz }}</td>
                                    @endif
                                    <td class="border border-gray-400 px-1 py-1">{{ $kp->uts }}</td>
                                    @if(!$isNers)
                                        <td class="border border-gray-400 px-1 py-1">{{ $kp->uas }}</td>
                                    @endif
                                    <td class="border border-gray-400 px-1 py-1">{{ $kp->praktik }}</td>
                                    <td class="border border-gray-400 px-2 py-1 font-bold bg-blue-50">{{ $skor_row }}</td>
                                    <td class="border border-gray-400 px-2 py-1 font-bold bg-green-50">{{ number_format($bobot_row, 1) }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-100 font-bold">
                            <tr>
                                <td colspan="{{ $prodi === 'Profesi Ners' ? 8 : 10 }}" class="border border-gray-400 px-2 py-2 text-right uppercase">Total Skor Maks & Bobot Kontribusi</td>
                                <td class="border border-gray-400 px-2 py-2 text-center bg-blue-100">{{ $this->total_skor_maks }}</td>
                                <td class="border border-gray-400 px-2 py-2 text-center bg-green-100">100%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
<div class="mb-10 flex flex-col lg:flex-row gap-6 items-stretch">
    
    <div class="w-full lg:w-1/3 border rounded-xl p-4 bg-white shadow-sm">
        <h3 class="font-bold text-sm mb-3 text-gray-700 uppercase">II. Predikat Ketercapaian</h3>
        <table class="w-full border-collapse border border-gray-300 text-[11px]">
            <thead class="bg-gray-50">
                <tr>
                    <th class="border border-gray-300 p-2">Rentang Skor</th>
                    <th class="border border-gray-300 p-2">Predikat</th>
                </tr>
            </thead>
            <tbody class="text-center font-medium">
                <tr><td class="border p-2">80 - 100</td><td class="border p-2 text-green-600 bg-green-50 font-bold">Tinggi</td></tr>
                <tr><td class="border p-2">60 - 79</td><td class="border p-2 text-blue-600 bg-blue-50 font-bold">Sedang</td></tr>
                <tr><td class="border p-2">40 - 59</td><td class="border p-2 text-yellow-600 bg-yellow-50 font-bold">Rendah</td></tr>
                <tr><td class="border p-2">0 - 39</td><td class="border p-2 text-red-600 bg-red-50 font-bold">Tidak Tercapai</td></tr>
            </tbody>
        </table>
    </div>

    <div class="w-full lg:w-2/3 border border-dashed border-gray-300 rounded-xl p-4 flex flex-col items-center justify-center bg-white shadow-sm">
        <h4 class="text-[10px] font-bold uppercase text-gray-400 mb-2">Radar Kompetensi</h4>
        <div class="w-full h-full flex justify-center items-center">
            <canvas id="radarChart" style="max-height: 180px !important; width: auto !important;"></canvas>
        </div>
    </div>

</div>

            <div class="w-full">
                <h3 class="font-bold text-lg mb-4 text-green-900 uppercase border-b-2 border-green-900 inline-block">III. Daftar Nilai Ketercapaian Mahasiswa</h3>
                <div class="overflow-x-auto w-full">
                    <table class="w-full border-collapse border border-gray-500 text-[10px]">
                        <thead class="bg-gray-800 text-white text-center">
                            <tr>
                                <th class="border border-gray-500 px-2 py-3" rowspan="2">NIM</th>
                                <th class="border border-gray-500 px-2 py-3" rowspan="2">Nama Lengkap Mahasiswa</th>
                                <th class="border border-gray-500 px-2 py-1" colspan="{{ count($komponen_penilaian) }}">Detail Penilaian Per Mata Kuliah & CPMK</th>
                                <th class="border border-gray-500 px-2 py-3 bg-blue-700" rowspan="2">Nilai Akhir</th>
                                <th class="border border-gray-500 px-2 py-3" rowspan="2">Hasil Capaian</th>
                            </tr>
                            <tr class="bg-gray-700">
                                @foreach($komponen_penilaian as $kp)
                                    <th class="border border-gray-500 px-1 py-2 font-normal text-[9px]">
                                        {{ $kp->mataKuliah->nama_mk ?? $kp->kode_mk }}<br><b>({{ $kp->kode_cpmk }})</b>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($mahasiswa_list as $m)
                                <tr class="hover:bg-gray-50 transition border-b border-gray-300">
                                    <td class="border border-gray-300 px-2 py-1 font-mono text-center">{{ $m['nim'] }}</td>
                                    <td class="border border-gray-300 px-2 py-1 uppercase">{{ $m['nama'] }}</td>
                                    @foreach($m['items'] as $item)
                                        <td class="border border-gray-300 px-1 py-1 text-center font-mono {{ (float)$item['skor'] === 0.0 ? 'text-gray-400 font-normal' : 'font-bold' }}">
                                            {{ (float)$item['skor'] === 0.0 ? '-' : $item['skor'] }}
                                        </td>
                                    @endforeach
                                    <td class="border border-gray-300 px-2 py-1 text-center font-bold bg-blue-50">
                                        {{ $m['predikat'] === 'Belum Ditempuh' ? '-' : $m['nilai_akhir'] }}
                                    </td>
                                    <td class="border border-gray-300 px-2 py-1 text-center font-bold uppercase text-[9px]">
                                        @php
                                            $cl = match($m['predikat']) {
                                                'Tinggi' => 'text-green-600',
                                                'Sedang' => 'text-blue-600',
                                                'Rendah' => 'text-yellow-600',
                                                'Belum Ditempuh' => 'text-slate-500 font-normal italic',
                                                default => 'text-red-600',
                                            };
                                        @endphp
                                        <span class="{{ $cl }}">{{ $m['predikat'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- IV. Analisis Ketercapaian & Evaluasi Mutu CPL Terpilih --}}
            @if(!empty($analisisData['summary']))
            <div class="mt-12 pt-8 border-t-2 border-blue-900 w-full">
                <div class="mb-6">
                    <h3 class="font-bold text-lg text-blue-900 uppercase border-b-2 border-blue-900 inline-block">
                        IV. Analisis Ketercapaian & Evaluasi Mutu {{ $selected_cpl }}
                    </h3>
                    <p class="text-xs text-gray-600 mt-1 italic">
                        Deskripsi CPL: {{ $analisisData['summary']['deskripsi_cpl'] }}
                    </p>
                </div>

                {{-- Metric Cards --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                    <div class="p-4 bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-200 rounded-xl shadow-2xs">
                        <div class="text-xs font-bold text-blue-800 uppercase tracking-wider mb-1">Rata-Rata Nilai CPL</div>
                        <div class="text-3xl font-black text-blue-900">{{ $analisisData['summary']['rata_rata'] }} <span class="text-xs font-normal text-blue-600">/ 100</span></div>
                        <div class="mt-2 text-[11px] font-bold text-blue-800">
                            Status: <span class="px-2 py-0.5 rounded border bg-white shadow-2xs {{ $analisisData['summary']['badge_class'] }}">{{ $analisisData['summary']['kategori'] }}</span>
                        </div>
                    </div>

                    <div class="p-4 bg-gradient-to-br from-emerald-50 to-teal-50 border border-emerald-200 rounded-xl shadow-2xs">
                        <div class="text-xs font-bold text-emerald-800 uppercase tracking-wider mb-1">Ketuntasan Mahasiswa (≥40)</div>
                        <div class="text-3xl font-black text-emerald-900">{{ $analisisData['summary']['tuntas_percent'] }}%</div>
                        <div class="mt-2 text-[11px] font-bold text-emerald-800">
                            {{ $analisisData['summary']['tuntas_count'] }} dari {{ $analisisData['summary']['total_evaluasi'] }} Mahasiswa Evaluasi
                        </div>
                    </div>

                    <div class="p-4 bg-gradient-to-br from-slate-50 to-gray-100 border border-slate-200 rounded-xl shadow-2xs">
                        <div class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Capaian Mahasiswa Tertinggi</div>
                        @if($analisisData['summary']['mhs_tertinggi'])
                            <div class="text-sm font-bold text-slate-900 truncate">{{ $analisisData['summary']['mhs_tertinggi']['nama'] }}</div>
                            <div class="text-xs font-mono text-slate-600">NIM: {{ $analisisData['summary']['mhs_tertinggi']['nim'] }} (Nilai: {{ $analisisData['summary']['mhs_tertinggi']['nilai_akhir'] }})</div>
                        @else
                            <div class="text-xs text-gray-500 italic">-</div>
                        @endif
                    </div>

                    <div class="p-4 bg-gradient-to-br from-amber-50 to-rose-50 border border-amber-200 rounded-xl shadow-2xs">
                        <div class="text-xs font-bold text-amber-800 uppercase tracking-wider mb-1">Mahasiswa Perlu Remedi (&lt;40)</div>
                        <div class="text-3xl font-black text-rose-900">{{ count($analisisData['mhs_remedi']) }} <span class="text-xs font-normal text-rose-700">Mahasiswa</span></div>
                        <div class="mt-2 text-[11px] font-medium text-amber-800">
                            Memerlukan asistensi pendampingan CPL
                        </div>
                    </div>
                </div>

                {{-- Tabel Evaluasi Per CPMK & MK Pendukung --}}
                <div class="mb-8">
                    <h4 class="text-xs font-bold text-gray-800 uppercase mb-3 flex items-center gap-2">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        Tabel Analisis Rinci Mata Kuliah & CPMK Pendukung {{ $selected_cpl }}
                    </h4>
                    <div class="overflow-x-auto border border-gray-300 rounded-xl shadow-2xs">
                        <table class="min-w-full divide-y divide-gray-300 text-xs">
                            <thead class="bg-gray-100 text-gray-800 font-bold">
                                <tr>
                                    <th class="px-3 py-2.5 text-left border-r border-gray-300">Nama Mata Kuliah</th>
                                    <th class="px-3 py-2.5 text-center border-r border-gray-300 w-24">Kode CPMK</th>
                                    <th class="px-3 py-2.5 text-center border-r border-gray-300 w-28">Bobot CPL (%)</th>
                                    <th class="px-3 py-2.5 text-center border-r border-gray-300 w-28">Rerata CPMK</th>
                                    <th class="px-3 py-2.5 text-center border-r border-gray-300 w-36">Ketuntasan (≥40)</th>
                                    <th class="px-3 py-2.5 text-left">Evaluasi Mutu Asesmen</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach($analisisData['cpmk_details'] as $cpmkDetail)
                                <tr>
                                    <td class="px-3 py-2 text-slate-800 font-medium border-r border-gray-200">{{ $cpmkDetail['nama_mk'] }} ({{ $cpmkDetail['kode_mk'] }})</td>
                                    <td class="px-3 py-2 text-center font-bold font-mono border-r border-gray-200">{{ $cpmkDetail['kode_cpmk'] }}</td>
                                    <td class="px-3 py-2 text-center font-mono font-bold bg-green-50 border-r border-gray-200">{{ $cpmkDetail['bobot_kontribusi'] }}%</td>
                                    <td class="px-3 py-2 text-center font-mono font-bold {{ $cpmkDetail['rata_rata_skor'] < 40 ? 'text-rose-600' : 'text-slate-900' }} border-r border-gray-200">
                                        {{ $cpmkDetail['rata_rata_skor'] }}
                                    </td>
                                    <td class="px-3 py-2 text-center border-r border-gray-200">
                                        <span class="font-bold text-slate-800">{{ $cpmkDetail['mhs_tuntas_count'] }}</span> / {{ $cpmkDetail['mhs_total_evaluasi'] }} Mhs
                                        <span class="text-[10px] text-gray-500 block">({{ $cpmkDetail['mhs_tuntas_percent'] }}%)</span>
                                    </td>
                                    <td class="px-3 py-2 text-gray-700 italic">
                                        {{ $cpmkDetail['evaluasi'] }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Tabel Mahasiswa Remedi untuk CPL Terpilih --}}
                @if(count($analisisData['mhs_remedi']) > 0)
                <div class="mb-8 bg-rose-50/50 p-4 border border-rose-200 rounded-xl">
                    <h4 class="text-xs font-bold text-rose-900 uppercase mb-3 flex items-center gap-2">
                        <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        Daftar Mahasiswa Memerlukan Remedi CPL {{ $selected_cpl }} ({{ count($analisisData['mhs_remedi']) }} Mahasiswa)
                    </h4>
                    <div class="overflow-x-auto border border-rose-200 rounded-lg bg-white">
                        <table class="min-w-full divide-y divide-rose-200 text-xs">
                            <thead class="bg-rose-100/70 text-rose-900 font-bold">
                                <tr>
                                    <th class="px-3 py-2 text-center w-12 border-r border-rose-200">No</th>
                                    <th class="px-3 py-2 text-left w-28 border-r border-rose-200">NIM</th>
                                    <th class="px-3 py-2 text-left border-r border-rose-200">Nama Mahasiswa</th>
                                    <th class="px-3 py-2 text-center w-28 border-r border-rose-200">Nilai CPL</th>
                                    <th class="px-3 py-2 text-left border-r border-rose-200">CPMK Terkendala (&lt;40)</th>
                                    <th class="px-3 py-2 text-left">Catatan Remedi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-rose-100 text-gray-800">
                                @foreach($analisisData['mhs_remedi'] as $idx => $mRemedi)
                                <tr>
                                    <td class="px-3 py-2 text-center font-medium border-r border-rose-100">{{ $idx + 1 }}</td>
                                    <td class="px-3 py-2 font-mono font-bold border-r border-rose-100">{{ $mRemedi['nim'] }}</td>
                                    <td class="px-3 py-2 font-semibold uppercase border-r border-rose-100">{{ $mRemedi['nama'] }}</td>
                                    <td class="px-3 py-2 text-center font-mono font-bold text-rose-700 border-r border-rose-100">{{ $mRemedi['nilai_akhir'] }}</td>
                                    <td class="px-3 py-2 border-r border-rose-100">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($mRemedi['failed_cpmks'] as $fc)
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] bg-rose-100 text-rose-900 border border-rose-300 font-mono">
                                                    {{ $fc['kode_cpmk'] }}: <b>{{ $fc['skor'] }}</b>
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-3 py-2 text-rose-900 italic">
                                        {{ $mRemedi['catatan'] }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                {{-- Matriks Rencana Tindak Lanjut Spesifik --}}
                <div>
                    <h4 class="text-xs font-bold text-gray-800 uppercase mb-3 flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Rencana Tindak Lanjut (RTL) Mutu Asesmen {{ $selected_cpl }}
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($analisisData['rencana_tindak_lanjut'] as $rtl)
                        <div class="p-3 bg-white border border-gray-200 rounded-xl shadow-2xs">
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <span class="text-xs font-bold text-slate-800 uppercase">{{ $rtl['aspek'] }}</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $rtl['prioritas'] === 'Tinggi' ? 'bg-rose-100 text-rose-800 border border-rose-300' : 'bg-blue-100 text-blue-800 border border-blue-300' }}">
                                    Prioritas {{ $rtl['prioritas'] }}
                                </span>
                            </div>
                            <p class="text-xs text-gray-600 mb-1.5 leading-relaxed">
                                <strong>Rencana Tindakan:</strong> {{ $rtl['tindakan'] }}
                            </p>
                            <div class="text-[11px] text-emerald-700 bg-emerald-50/60 p-1.5 rounded border border-emerald-100 font-medium">
                                🎯 <strong>Target Output:</strong> {{ $rtl['target'] }}
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            
            <div class="hidden print:block mt-16">
                <div class="flex justify-end">
                    <div class="text-center w-64">
                        <p>Dicetak Pada: {{ date('d F Y') }}</p>
                        <p class="mt-2">Ketua Program Studi,</p>
                        <div class="h-20"></div>
                        <p class="font-bold underline uppercase">( __________________________ )</p>
                        <p>NIDN. ..........................</p>
                    </div>
                </div>
            </div>
        @else
            <div class="py-40 text-center text-gray-400 italic">
                Pilih parameter filter untuk menampilkan analisis data.
            </div>
        @endif
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        let radarChart, barChart;
        function updateCharts(data) {
            const labels = ['Tinggi', 'Sedang', 'Rendah', 'Tidak Tercapai'];
            const colors = ['#16a34a', '#2563eb', '#ca8a04', '#dc2626'];

            // Radar
            const ctxR = document.getElementById('radarChart');
            if (radarChart) radarChart.destroy();
            radarChart = new Chart(ctxR, {
                type: 'radar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Skala Capaian',
                        data: data,
                        backgroundColor: 'rgba(37, 99, 235, 0.1)',
                        borderColor: '#2563eb',
                        borderWidth: 2
                    }]
                },
                options: { scales: { r: { beginAtZero: true, ticks: { display: false } } }, plugins: { legend: { display: false } } }
            });
        }
        window.addEventListener('updateCharts', e => updateCharts(e.detail.data));
    </script>
</div>