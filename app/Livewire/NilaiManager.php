<?php

namespace App\Livewire;

use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\PenilaianKomponen;
use App\Services\EdlinkSiakadImportService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

class NilaiManager extends Component
{
    use AuthorizesRequests, WithFileUploads, WithPagination;

    // Properti Form & Modal
    public $showModal = false;

    public $selected_id;

    public $nama_mhs_edit;

    public $nim_edit;

    public $mk_edit;

    // Properti Nilai untuk Diedit
    public $nilai_mbkm;

    public $kehadiran;

    public $tugas;

    public $kuiz;

    public $praktik;

    public $uts;

    public $uas;

    public $nilai_akhir;

    public $nilai_huruf;

    public $smt;

    public $kode_mk;

    public $tahun_akademik;

    public $kelas = '';

    public $dosen1;

    public $dosen2;

    public $dosen3;

    public array $dosen_anggota_inputs = [];

    // Properti File Import & Status Notifikasi
    public $file_import;

    public array $importErrors = [];

    public ?string $importErrorMessage = null;

    public ?string $importSuccessMessage = null;

    // Properti Filter
    public $search = '';

    public $filter_tahun = '';

    public $filter_dosen = '';

    // Properti Bulk Delete
    public array $selectedIds = [];

    public bool $selectAll = false;

    public function getComponentLabels(): array
    {
        $prodi = Auth::user()->profil->prodi ?? null;

        if ($prodi === 'S1 Farmasi' || $prodi === 'Profesi Apoteker') {
            return [
                'mbkm' => 'Kampus Berdampak',
                'kehadiran' => 'Partisipasi',
                'tugas' => 'Tugas',
                'quiz' => 'Quiz',
                'uts' => 'Ujian Teori',
                'uas' => 'Unjuk Kerja Praktik',
                'praktik' => 'Ujian Praktik',
            ];
        }

        if ($prodi === 'S1 Kebidanan' || $prodi === 'D4 Keperawatan Anestesiologi') {
            return [
                'mbkm' => 'Kampus Berdampak',
                'kehadiran' => 'Keaktifan',
                'tugas' => 'Tugas',
                'quiz' => 'Quiz',
                'uts' => 'Evaluasi 1',
                'uas' => 'Evaluasi 2',
                'praktik' => 'Praktik/ Unjuk Kerja',
            ];
        }

        if ($prodi === 'S1 Hukum') {
            return [
                'mbkm' => 'Kampus Berdampak',
                'kehadiran' => 'Partisipasi',
                'tugas' => 'Observasi',
                'quiz' => 'Unjuk Kerja',
                'uts' => 'UTS',
                'uas' => 'UAS',
                'praktik' => 'Tes Lisan',
            ];
        }

        if ($prodi === 'Profesi Ners') {
            return [
                'mbkm' => 'Kampus Berdampak',
                'kehadiran' => 'Partisipasi - Analisis',
                'tugas' => 'Observasi',
                'uts' => 'Tes Tulis',
                'praktik' => 'Praktik/ Unjuk Kerja',
            ];
        }

        return [
            'mbkm' => 'Kampus Berdampak',
            'kehadiran' => 'Keaktifan',
            'tugas' => 'Tugas',
            'quiz' => 'Quiz',
            'uts' => 'UTS',
            'uas' => 'UAS',
            'praktik' => 'Praktik',
        ];
    }

    public function exportTemplate()
    {
        if (filled($this->kode_mk)) {
            $this->authorize('create', [
                PenilaianKomponen::class,
                (string) $this->kode_mk,
                filled($this->tahun_akademik) ? (string) $this->tahun_akademik : null,
                filled($this->smt) ? (string) $this->smt : null,
                filled($this->kelas) ? (string) $this->kelas : null,
            ]);
        }

        $prodiUser = Auth::user()->profil->prodi ?? null;
        if (! $prodiUser) {
            session()->flash('error', 'Prodi tidak ditemukan.');

            return;
        }

        $labels = $this->getComponentLabels();

        $headers = [
            'NO',
            'NIM',
            'NAMA LENGKAP',
            'JURUSAN',
            strtoupper($labels['mbkm']),
            strtoupper($labels['kehadiran']),
            strtoupper($labels['tugas']),
            strtoupper($labels['quiz']),
            strtoupper($labels['uts']),
            strtoupper($labels['uas']),
            strtoupper($labels['praktik']),
            'NILAI AKHIR',
            'NILAI HURUF',
        ];

        $prodiLogin = $this->getProdiLogin();
        $students = Mahasiswa::whereIn('prodi', $prodiLogin)
            ->orderBy('nim', 'asc')
            ->take(3)
            ->get();

        if ($students->isEmpty()) {
            $students = collect([
                (object) ['nim' => '240101001', 'nama' => 'Ahmad Fajar', 'prodi' => $prodiUser],
                (object) ['nim' => '240101002', 'nama' => 'Budi Santoso', 'prodi' => $prodiUser],
                (object) ['nim' => '240101003', 'nama' => 'Citra Dewi', 'prodi' => $prodiUser],
            ]);
        }

        $tempFile = tempnam(sys_get_temp_dir(), 'export_').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($tempFile);

        $writer->addRow(Row::fromValues($headers));

        foreach ($students as $index => $mhs) {
            $nilai = PenilaianKomponen::where('nim', $mhs->nim)
                ->where('kode_mk', $this->kode_mk)
                ->where('tahun_akademik', $this->tahun_akademik)
                ->first();

            $writer->addRow(Row::fromValues([
                $index + 1,
                $mhs->nim,
                $mhs->nama,
                $mhs->prodi,
                $nilai ? $nilai->nilai_mbkm : '',
                $nilai ? $nilai->kehadiran : '',
                $nilai ? $nilai->tugas : '',
                $nilai ? $nilai->kuiz : '',
                $nilai ? $nilai->uts : '',
                $nilai ? $nilai->uas : '',
                $nilai ? $nilai->praktik : '',
                $nilai ? $nilai->nilai_akhir : '',
                $nilai ? $nilai->nilai_huruf : '',
            ]));
        }

        $writer->close();

        $fileName = 'Template_Nilai_'.str_replace(' ', '_', $prodiUser).'.xlsx';

        return response()->download($tempFile, $fileName)->deleteFileAfterSend(true);
    }

    public function mount()
    {
        $this->dosen_anggota_inputs = ['', ''];
        if (config('simpobe.personal_mode') && Auth::check()) {
            $this->dosen1 = $this->dosen1 ?: Auth::user()->name;
            $this->tahun_akademik = $this->tahun_akademik ?: '2026/2027';
            $this->smt = $this->smt ?: 'Ganjil';
        }
    }

    public function addDosenAnggota()
    {
        $this->dosen_anggota_inputs[] = '';
    }

    public function removeDosenAnggota($index)
    {
        unset($this->dosen_anggota_inputs[$index]);
        $this->dosen_anggota_inputs = array_values($this->dosen_anggota_inputs);
    }

    public function render()
    {
        $this->authorize('viewAny', PenilaianKomponen::class);

        $user = Auth::user();
        $isPrivileged = $user->isAdmin() || $user->isKaprodiOrSetara();
        $prodiLogin = $this->getProdiLogin();

        // 1. Query Utama: Filter berdasarkan prodi yang login
        $query = PenilaianKomponen::with(['mahasiswa', 'mata_kuliah'])
            ->whereIn('prodi', $prodiLogin);

        // 2. Hak Akses: Jika bukan Admin/Kaprodi/Sekprodi/Dekan, batasi hanya MK yang diampu
        $query->when(! $isPrivileged, function ($q) use ($user) {
            $q->diampuOleh($user);
        });

        // 3. Logika Pencarian (Grouping) agar filter hak akses tidak bocor
        if (! empty($this->search)) {
            $query->where(function ($q) {
                $searchTerm = '%'.$this->search.'%';
                $q->where('nim', 'like', $searchTerm)
                    ->orWhereHas('mahasiswa', function ($m) use ($searchTerm) {
                        $m->where('nama', 'like', $searchTerm);
                    })
                    ->orWhereHas('mata_kuliah', function ($mk) use ($searchTerm) {
                        $mk->where('nama_mk', 'like', $searchTerm);
                    });
            });
        }

        // 4. Filter Tambahan (Tahun Akademik & Dosen Koordinator)
        $query->when($this->filter_tahun, fn ($q) => $q->where('tahun_akademik', $this->filter_tahun))
            ->when($this->filter_dosen, fn ($q) => $q->where('dosen1', $this->filter_dosen));

        // 5. Eksekusi Pagination
        $data_nilai = $query->orderBy('tahun_akademik', 'desc')
            ->orderBy('smt', 'asc')
            ->paginate(20);

        return view('livewire.nilai-manager', [
            'data_nilai' => $data_nilai,
            'daftar_mk' => MataKuliah::visibleFor($user)->whereIn('prodi', $prodiLogin)->get(),

            'list_tahun' => PenilaianKomponen::whereIn('prodi', $prodiLogin)
                ->when(! $isPrivileged, fn ($q) => $q->diampuOleh($user))
                ->distinct()
                ->orderBy('tahun_akademik', 'desc')
                ->pluck('tahun_akademik'),

            'list_dosen_pernah_input' => PenilaianKomponen::whereIn('prodi', $prodiLogin)
                ->when(! $isPrivileged, fn ($q) => $q->diampuOleh($user))
                ->distinct()
                ->whereNotNull('dosen1')
                ->where('dosen1', '!=', '')
                ->pluck('dosen1'),
        ]);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
        $this->selectedIds = [];
        $this->selectAll = false;
    }

    public function updatedFilterTahun(): void
    {
        $this->resetPage();
        $this->selectedIds = [];
        $this->selectAll = false;
    }

    public function updatedFilterDosen(): void
    {
        $this->resetPage();
        $this->selectedIds = [];
        $this->selectAll = false;
    }

    public function edit($id)
    {
        $prodiLogin = $this->getProdiLogin();
        $data = PenilaianKomponen::whereHas('mahasiswa', function ($q) use ($prodiLogin) {
            $q->whereIn('prodi', $prodiLogin);
        })->with('mahasiswa', 'mata_kuliah')->findOrFail($id);

        $this->authorize('update', $data);

        $this->selected_id = $id;
        $this->nim_edit = $data->nim;
        $this->nama_mhs_edit = $data->mahasiswa->nama ?? '-';
        $this->mk_edit = $data->mata_kuliah->nama_mk ?? '-';
        $this->nilai_mbkm = $data->nilai_mbkm;
        $this->kehadiran = $data->kehadiran;
        $this->tugas = $data->tugas;
        $this->kuiz = $data->kuiz;
        $this->uts = $data->uts;
        $this->uas = $data->uas;
        $this->praktik = $data->praktik;
        $this->nilai_akhir = $data->nilai_akhir;
        $this->nilai_huruf = $data->nilai_huruf;

        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->reset(['selected_id', 'nim_edit', 'nama_mhs_edit', 'nilai_mbkm', 'kehadiran', 'tugas', 'kuiz', 'uts', 'uas', 'praktik']);
    }

    public function updateNilai()
    {
        $this->validate([
            'nilai_mbkm' => 'nullable|numeric',
            'kehadiran' => 'required|numeric',
            'tugas' => 'required|numeric',
            'kuiz' => 'required|numeric',
            'uts' => 'required|numeric',
            'uas' => 'required|numeric',
            'praktik' => 'nullable|numeric',
        ]);

        $prodiLogin = $this->getProdiLogin();
        $data = PenilaianKomponen::whereHas('mahasiswa', function ($q) use ($prodiLogin) {
            $q->whereIn('prodi', $prodiLogin);
        })->findOrFail($this->selected_id);

        $this->authorize('update', $data);

        $data->update([
            'nilai_mbkm' => $this->nilai_mbkm ?? 0,
            'kehadiran' => $this->kehadiran,
            'tugas' => $this->tugas,
            'kuiz' => $this->kuiz,
            'uts' => $this->uts,
            'uas' => $this->uas,
            'praktik' => $this->praktik ?? 0,
            'nilai_akhir' => $this->nilai_akhir,
            'nilai_huruf' => $this->nilai_huruf,
        ]);
        session()->flash('message', 'Nilai berhasil diperbarui!');
        $this->closeModal();
    }

    protected array $messages = [
        'file_import.required' => 'Silakan unggah file Excel nilai terlebih dahulu.',
        'file_import.mimes' => 'File yang diunggah harus berformat Excel (.xlsx, .xls) atau CSV.',
        'file_import.max' => 'Ukuran file Excel tidak boleh lebih dari 10 MB.',
        'kode_mk.required' => 'Mata kuliah wajib dipilih.',
        'tahun_akademik.required' => 'Tahun akademik wajib diisi.',
        'smt.required' => 'Semester wajib diisi.',
    ];

    public function importProses()
    {
        $this->importErrors = [];
        $this->importErrorMessage = null;
        $this->importSuccessMessage = null;

        $this->validate([
            'file_import' => 'required|mimes:xlsx,xls,csv|max:10240',
            'kode_mk' => 'required',
            'tahun_akademik' => 'required',
            'smt' => 'required',
        ]);

        $this->authorize('create', [
            PenilaianKomponen::class,
            (string) $this->kode_mk,
            (string) $this->tahun_akademik,
            (string) $this->smt,
            filled($this->kelas) ? (string) $this->kelas : null,
        ]);

        $prodiUser = Auth::user()->profil->prodi ?? null;
        $nikUser = Auth::user()->profil->nik ?? null;
        $prodiLogin = $this->getProdiLogin();

        // Validasi tambahan jika NIK atau Prodi tidak ditemukan di profil
        if (! $nikUser || ! $prodiUser) {
            $this->importErrorMessage = 'Gagal Mengimpor: Data NIK atau Program Studi Anda belum terisi di profil. Silakan lengkapi profil akun Anda terlebih dahulu.';
            session()->flash('error', $this->importErrorMessage);

            return;
        }

        $anggotaList = array_values(array_filter(array_map('trim', $this->dosen_anggota_inputs)));
        $dosen1Val = trim($this->dosen1 ?? '') ?: '-';
        $dosen2Val = isset($anggotaList[0]) ? $anggotaList[0] : '-';
        $dosen3Val = count($anggotaList) > 1 ? implode(', ', array_slice($anggotaList, 1)) : '-';

        $uploadedPath = $this->file_import->getRealPath();
        $uploadedExt = strtolower((string) $this->file_import->getClientOriginalExtension());
        $edlinkService = app(EdlinkSiakadImportService::class);

        if ($edlinkService->isMultiRowGradebook($uploadedPath) || $uploadedExt === 'csv') {
            try {
                $targetKelas = trim((string) $this->kelas) !== '' ? trim((string) $this->kelas) : 'AUTO';
                $summary = $edlinkService->importFromFile(
                    $uploadedPath,
                    (string) $this->kode_mk,
                    (string) $this->tahun_akademik,
                    (string) $this->smt,
                    $targetKelas,
                    Auth::user()
                );

                $classList = ! empty($summary['classes']) ? implode(', ', $summary['classes']) : $summary['kelas'];
                $this->importSuccessMessage = "Berhasil mengimpor {$summary['processed']} data nilai (kelas: {$classList}, {$summary['mahasiswa_created']} mahasiswa baru ditambahkan otomatis).";
                session()->flash('message', $this->importSuccessMessage);
                $this->reset(['file_import']);
            } catch (\Throwable $e) {
                $this->importErrorMessage = 'Gagal Mengimpor Rekap Nilai: '.$e->getMessage();
                session()->flash('error', $this->importErrorMessage);
            }

            return;
        }

        $reader = new Reader;
        $errors = [];
        $successCount = 0;

        try {
            $reader->open($this->file_import->getRealPath());
            DB::beginTransaction();

            $headerMap = [];
            $headerRowIndex = null;

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $index => $row) {
                    $cells = $row->toArray();

                    // Cari baris header jika belum ditemukan (periksa 10 baris pertama)
                    if ($headerRowIndex === null && $index <= 10) {
                        $isHeaderRow = false;
                        foreach ($cells as $colVal) {
                            $str = strtoupper(trim((string) $colVal));
                            if (str_contains($str, 'NIM') || str_contains($str, 'NAMA') || str_contains($str, 'PARTISIPASI') || str_contains($str, 'KEAKTIFAN') || str_contains($str, 'KEHADIRAN') || str_contains($str, 'TUGAS') || str_contains($str, 'UTS') || str_contains($str, 'UAS') || str_contains($str, 'AKHIR')) {
                                $isHeaderRow = true;
                                break;
                            }
                        }

                        if ($isHeaderRow) {
                            $headerRowIndex = $index;
                            foreach ($cells as $colIdx => $colVal) {
                                $str = strtoupper(trim((string) $colVal));
                                if ($str === '') {
                                    continue;
                                }

                                if (str_contains($str, 'NIM')) {
                                    $headerMap['nim'] = $colIdx;
                                } elseif (str_contains($str, 'NAMA') || str_contains($str, 'MAHASISWA')) {
                                    $headerMap['nama'] = $colIdx;
                                } elseif (str_contains($str, 'PRODI') || str_contains($str, 'JURUSAN')) {
                                    $headerMap['prodi'] = $colIdx;
                                } elseif (str_contains($str, 'MBKM') || str_contains($str, 'BERDAMPAK')) {
                                    $headerMap['mbkm'] = $colIdx;
                                } elseif (str_contains($str, 'PARTISIPASI') || str_contains($str, 'KEAKTIFAN') || str_contains($str, 'KEHADIRAN') || str_contains($str, 'PRESENSI') || str_contains($str, 'ABSENSI')) {
                                    $headerMap['kehadiran'] = $colIdx;
                                } elseif (str_contains($str, 'TUGAS') || str_contains($str, 'OBSERVASI')) {
                                    $headerMap['tugas'] = $colIdx;
                                } elseif (str_contains($str, 'QUIZ') || str_contains($str, 'KUIZ')) {
                                    $headerMap['kuiz'] = $colIdx;
                                } elseif (str_contains($str, 'UNJUK KERJA PRAKTIK')) {
                                    $headerMap['uas'] = $colIdx;
                                } elseif (str_contains($str, 'EVALUASI 2') || (str_contains($str, 'UAS') && ! str_contains($str, 'LUAS'))) {
                                    $headerMap['uas'] = $colIdx;
                                } elseif (str_contains($str, 'UTS') || str_contains($str, 'TEORI') || str_contains($str, 'EVALUASI 1') || str_contains($str, 'TES TULIS')) {
                                    $headerMap['uts'] = $colIdx;
                                } elseif (str_contains($str, 'PRAKTIK') || str_contains($str, 'LISAN') || str_contains($str, 'UNJUK KERJA')) {
                                    if (str_contains($str, 'UNJUK KERJA') && ! isset($headerMap['kuiz']) && ! str_contains($str, 'PRAKTIK')) {
                                        $headerMap['kuiz'] = $colIdx;
                                    } elseif (! isset($headerMap['praktik'])) {
                                        $headerMap['praktik'] = $colIdx;
                                    }
                                } elseif (str_contains($str, 'AKHIR')) {
                                    $headerMap['nilai_akhir'] = $colIdx;
                                } elseif (str_contains($str, 'HURUF')) {
                                    $headerMap['nilai_huruf'] = $colIdx;
                                }
                            }

                            continue;
                        }
                    }

                    if ($headerRowIndex !== null && $index <= $headerRowIndex) {
                        continue;
                    }

                    // Periksa jika seluruh baris kosong
                    $isEmptyRow = true;
                    foreach ($cells as $c) {
                        if ($c !== null && trim((string) $c) !== '') {
                            $isEmptyRow = false;
                            break;
                        }
                    }
                    if ($isEmptyRow) {
                        continue;
                    }

                    // Ekstraksi NIM
                    $rawNim = null;
                    if (isset($headerMap['nim']) && isset($cells[$headerMap['nim']])) {
                        $rawNim = $cells[$headerMap['nim']];
                    } else {
                        foreach ([1, 0, 2] as $colCandidate) {
                            if (isset($cells[$colCandidate])) {
                                $cand = trim((string) $cells[$colCandidate]);
                                if ($cand !== '' && ! preg_match('/^(no|nim|nama|prodi|jurusan)$/i', $cand)) {
                                    $rawNim = $cand;
                                    break;
                                }
                            }
                        }
                    }

                    $nim = $rawNim !== null ? trim((string) $rawNim) : null;
                    if ($nim !== null) {
                        $nim = preg_replace('/\.0+$/', '', $nim);
                    }

                    if (! $nim) {
                        $errors[] = "Baris ke-$index: Kolom NIM kosong atau tidak terbaca dari file Excel.";

                        continue;
                    }

                    // Validasi NIM terhadap prodi yang login
                    $mahasiswa = Mahasiswa::where('nim', $nim)->first();
                    if (! $mahasiswa && strlen($nim) > 0) {
                        $cleanNim = ltrim($nim, '0');
                        if ($cleanNim !== '') {
                            $mahasiswa = Mahasiswa::where('nim', $cleanNim)->first();
                        }
                    }
                    if (! $mahasiswa && strlen($nim) > 0) {
                        $mahasiswa = Mahasiswa::where('nim', 'like', '%'.$nim.'%')->first();
                    }
                    if (! $mahasiswa && strlen($nim) > 0) {
                        $mahasiswa = Mahasiswa::whereRaw('TRIM(nim) = ?', [$nim])
                            ->orWhereRaw("TRIM(BOTH '0' FROM nim) = ?", [ltrim($nim, '0')])
                            ->first();
                    }

                    if (! $mahasiswa) {
                        $errors[] = "Baris ke-$index: Mahasiswa dengan NIM '$nim' belum terdaftar di sistem. Silakan tambahkan data mahasiswa terlebih dahulu di menu Mahasiswa.";

                        continue;
                    }

                    if (! empty($prodiLogin)) {
                        $mhsProdiNorm = strtolower(trim((string) preg_replace('/^(s1|d3|d4|profesi)\s+/i', '', (string) $mahasiswa->prodi)));
                        $matchedProdi = false;
                        foreach ($prodiLogin as $pl) {
                            $loginProdiNorm = strtolower(trim((string) preg_replace('/^(s1|d3|d4|profesi)\s+/i', '', (string) $pl)));
                            if ($mhsProdiNorm === $loginProdiNorm || str_contains($mhsProdiNorm, $loginProdiNorm) || str_contains($loginProdiNorm, $mhsProdiNorm)) {
                                $matchedProdi = true;
                                break;
                            }
                        }

                        if (! $matchedProdi) {
                            $errors[] = "Baris ke-$index: Mahasiswa NIM '$nim' ({$mahasiswa->nama}) terdaftar di prodi '{$mahasiswa->prodi}'. Data ini tidak sesuai dengan prodi akun Anda (".implode(', ', $prodiLogin).').';

                            continue;
                        }
                    }

                    $hasMbkmHeader = isset($headerMap['mbkm']) || count($cells) >= 13;

                    $getScoreVal = function (string $key, int $defaultMbkmIdx, int $defaultNoMbkmIdx) use ($headerMap, $cells, $hasMbkmHeader) {
                        if (isset($headerMap[$key]) && isset($cells[$headerMap[$key]])) {
                            return $this->parseDecimalValue($cells[$headerMap[$key]]);
                        }
                        $idx = $hasMbkmHeader ? $defaultMbkmIdx : $defaultNoMbkmIdx;
                        if (isset($headerMap['nim']) && $headerMap['nim'] === $idx) {
                            return 0.0;
                        }
                        if (isset($headerMap['nama']) && $headerMap['nama'] === $idx) {
                            return 0.0;
                        }
                        if (isset($headerMap['prodi']) && $headerMap['prodi'] === $idx) {
                            return 0.0;
                        }

                        return $this->parseDecimalValue($cells[$idx] ?? 0);
                    };

                    $mbkmVal = isset($headerMap['mbkm']) ? $this->parseDecimalValue($cells[$headerMap['mbkm']] ?? 0) : ($hasMbkmHeader ? $this->parseDecimalValue($cells[4] ?? 0) : 0.0);
                    $kehadiranVal = $getScoreVal('kehadiran', 5, 4);
                    $tugasVal = $getScoreVal('tugas', 6, 5);
                    $kuizVal = $getScoreVal('kuiz', 7, 6);
                    $utsVal = $getScoreVal('uts', 8, 7);
                    $uasVal = $getScoreVal('uas', 9, 8);
                    $praktikVal = $getScoreVal('praktik', 10, 9);
                    $nilaiAkhirVal = $getScoreVal('nilai_akhir', 11, 10);

                    $rawHuruf = isset($headerMap['nilai_huruf']) ? ($cells[$headerMap['nilai_huruf']] ?? '-') : ($hasMbkmHeader ? ($cells[12] ?? '-') : ($cells[11] ?? '-'));
                    $nilaiHurufVal = substr(trim((string) $rawHuruf), 0, 5) ?: '-';

                    // Validasi rentang nilai sebelum disimpan ke database
                    $scoresToCheck = [
                        'mbkm' => $mbkmVal,
                        'kehadiran' => $kehadiranVal,
                        'tugas' => $tugasVal,
                        'kuiz' => $kuizVal,
                        'uts' => $utsVal,
                        'uas' => $uasVal,
                        'praktik' => $praktikVal,
                        'nilai_akhir' => $nilaiAkhirVal,
                    ];

                    $hasScoreRangeError = false;
                    foreach ($scoresToCheck as $sVal) {
                        if ($sVal < 0 || $sVal > 100) {
                            $errors[] = "Baris ke-$index (NIM '$nim'): Gagal menyimpan data karena angka nilai yang dimasukkan melebihi batas (maksimal 100).";
                            $hasScoreRangeError = true;
                            break;
                        }
                    }

                    if ($hasScoreRangeError) {
                        continue;
                    }

                    try {
                        PenilaianKomponen::updateOrCreate(
                            [
                                'nim' => $nim,
                                'kode_mk' => $this->kode_mk,
                                'tahun_akademik' => $this->tahun_akademik,
                            ],
                            [
                                'smt' => $this->smt,
                                'user_id' => Auth::id(),
                                'nik' => substr((string) $nikUser, 0, 50),
                                'prodi' => substr((string) $mahasiswa->prodi, 0, 100),
                                'nilai_mbkm' => $mbkmVal,
                                'kehadiran' => $kehadiranVal,
                                'tugas' => $tugasVal,
                                'kuiz' => $kuizVal,
                                'uts' => $utsVal,
                                'uas' => $uasVal,
                                'praktik' => $praktikVal,
                                'dosen1' => (string) $dosen1Val,
                                'dosen2' => (string) $dosen2Val,
                                'dosen3' => (string) $dosen3Val,
                                'nilai_akhir' => $nilaiAkhirVal,
                                'nilai_huruf' => $nilaiHurufVal,
                            ]
                        );
                        $successCount++;
                    } catch (QueryException $qe) {
                        $msg = strtolower($qe->getMessage());
                        if (str_contains($msg, 'truncate') || str_contains($msg, 'too long') || str_contains($msg, 'string data')) {
                            $errors[] = "Baris ke-$index (NIM '$nim'): Gagal menyimpan data karena teks yang dimasukkan terlalu panjang.";
                        } elseif (str_contains($msg, 'out of range') || str_contains($msg, 'numeric')) {
                            $errors[] = "Baris ke-$index (NIM '$nim'): Gagal menyimpan data karena angka nilai yang dimasukkan melebihi batas (maksimal 100).";
                        } else {
                            $errors[] = "Baris ke-$index (NIM '$nim'): Terjadi kendala saat menyimpan data nilai ke database (SQL: ".$qe->getMessage().').';
                        }
                    }
                }
            }

            DB::commit();
            $this->reset(['file_import']);

            if ($successCount > 0) {
                $this->importSuccessMessage = "Berhasil! Sebanyak $successCount data nilai mahasiswa berhasil diimpor.";
                session()->flash('message', $this->importSuccessMessage);
            } else {
                $this->importErrorMessage = 'Import Gagal: Tidak ada data nilai yang berhasil disimpan dari file Excel. Silakan periksa daftar kendala di bawah ini.';
                session()->flash('error', $this->importErrorMessage);
            }

            if (count($errors) > 0) {
                $this->importErrors = $errors;
                session()->flash('error_list', $errors);
            }

        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            $errMsg = strtolower($e->getMessage());
            if (str_contains($errMsg, 'open') || str_contains($errMsg, 'zip') || str_contains($errMsg, 'corrupted') || str_contains($errMsg, 'format')) {
                $this->importErrorMessage = 'Gagal membaca file Excel. Pastikan berkas tidak rusak (corrupted) dan berformat Excel (.xlsx atau .xls) yang valid.';
            } else {
                $this->importErrorMessage = 'Terjadi kendala saat memproses file Excel: '.$e->getMessage();
            }
            $this->importErrors = ['Detail kendala sistem: '.$e->getMessage()];
            session()->flash('error', $this->importErrorMessage);
            session()->flash('error_list', $this->importErrors);
        } finally {
            $reader->close();
        }
    }

    public function delete($id)
    {
        $prodiLogin = $this->getProdiLogin();
        $data = PenilaianKomponen::whereHas('mahasiswa', function ($q) use ($prodiLogin) {
            $q->whereIn('prodi', $prodiLogin);
        })->findOrFail($id);

        $this->authorize('delete', $data);

        $data->delete();
        session()->flash('message', 'Data berhasil dihapus.');
    }

    private function parseDecimalValue(mixed $val): float
    {
        if ($val === null || $val === '') {
            return 0.0;
        }

        $str = trim((string) $val);
        $str = preg_replace('/\s+/u', '', $str);
        $str = str_replace(',', '.', $str);

        if (substr_count($str, '.') > 1) {
            $parts = explode('.', $str);
            $dec = array_pop($parts);
            $str = implode('', $parts).'.'.$dec;
        }

        $str = preg_replace('/[^\d\.-]/', '', $str);

        return is_numeric($str) ? (float) $str : 0.0;
    }

    private function getProdiLogin(): array
    {
        $prodiUser = Auth::user()->profil->prodi ?? null;

        return $prodiUser ? [$prodiUser] : [];
    }

    public function getVisibleIds(): array
    {
        $prodiLogin = $this->getProdiLogin();
        $user = Auth::user();
        $isPrivileged = $user->isAdmin() || $user->isKaprodiOrSetara();

        $query = PenilaianKomponen::whereIn('prodi', $prodiLogin);

        $query->when(! $isPrivileged, function ($q) use ($user) {
            $q->diampuOleh($user);
        });

        if (! empty($this->search)) {
            $query->where(function ($q) {
                $searchTerm = '%'.$this->search.'%';
                $q->where('nim', 'like', $searchTerm)
                    ->orWhereHas('mahasiswa', function ($m) use ($searchTerm) {
                        $m->where('nama', 'like', $searchTerm);
                    })
                    ->orWhereHas('mata_kuliah', function ($mk) use ($searchTerm) {
                        $mk->where('nama_mk', 'like', $searchTerm);
                    });
            });
        }

        $query->when($this->filter_tahun, fn ($q) => $q->where('tahun_akademik', $this->filter_tahun))
            ->when($this->filter_dosen, fn ($q) => $q->where('dosen1', $this->filter_dosen));

        return $query->pluck('id')->map(fn ($id) => (string) $id)->toArray();
    }

    public function updatedSelectAll($value): void
    {
        if ($value) {
            $this->selectedIds = $this->getVisibleIds();
        } else {
            $this->selectedIds = [];
        }
    }

    public function updatedSelectedIds(): void
    {
        $visibleIds = $this->getVisibleIds();
        if (count($visibleIds) > 0 && count(array_intersect($visibleIds, $this->selectedIds)) === count($visibleIds)) {
            $this->selectAll = true;
        } else {
            $this->selectAll = false;
        }
    }

    public function deleteSelected(): void
    {
        if (! empty($this->selectedIds)) {
            $prodiLogin = $this->getProdiLogin();
            $user = Auth::user();
            $isPrivileged = $user->isAdmin() || $user->isKaprodiOrSetara();

            $records = PenilaianKomponen::whereIn('prodi', $prodiLogin)
                ->whereIn('id', $this->selectedIds)
                ->get();

            foreach ($records as $record) {
                $this->authorize('delete', $record);
            }

            $query = PenilaianKomponen::whereIn('prodi', $prodiLogin)
                ->whereIn('id', $this->selectedIds);

            $query->when(! $isPrivileged, function ($q) use ($user) {
                $q->diampuOleh($user);
            });

            $deletedCount = $query->delete();
            $this->selectedIds = [];
            $this->selectAll = false;
            session()->flash('message', "$deletedCount data nilai berhasil dihapus secara massal.");
        }
    }
}
