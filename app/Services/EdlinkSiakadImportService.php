<?php

namespace App\Services;

use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\PenilaianKomponen;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

class EdlinkSiakadImportService
{
    /**
     * Peta sinonim header CSV/XLSX flat dari SIAKAD & Edlink ke kunci standar internal.
     *
     * @var array<string, array<int, string>>
     */
    private const HEADER_ALIASES = [
        'nim' => ['nim', 'npm', 'nomor induk', 'no induk', 'student id'],
        'nama' => ['nama', 'nama mahasiswa', 'nama_mahasiswa', 'student name', 'mahasiswa'],
        'angkatan' => ['angkatan', 'tahun masuk', 'tahun_masuk'],
        'kelas' => ['kelas', 'class', 'rombel'],
        'kehadiran' => ['kehadiran', 'presensi', 'absensi', 'attendance'],
        'tugas' => ['tugas', 'assignment', 'tugas terstruktur'],
        'kuiz' => ['kuiz', 'kuis', 'quiz'],
        'praktik' => ['praktik', 'praktikum', 'lab', 'proyek'],
        'uts' => ['uts', 'mid', 'midterm', 'evaluasi tengah semester'],
        'uas' => ['uas', 'final', 'evaluasi akhir semester'],
        'nilai_mbkm' => ['nilai_mbkm', 'nilai mbkm', 'mbkm', 'magang'],
        'nilai_akhir' => ['nilai_akhir', 'nilai akhir', 'na', 'nilai', 'total', 'skor akhir'],
        'nilai_huruf' => ['nilai_huruf', 'nilai huruf', 'huruf', 'grade'],
    ];

    /**
     * Periksa cepat apakah berkas merupakan format Rekap Penilaian Dosen bertingkat (3 baris header).
     */
    public function isMultiRowGradebook(string $path): bool
    {
        if (! is_file($path) || ! is_readable($path)) {
            return false;
        }

        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'csv') {
            return false;
        }

        try {
            $sheets = $this->readAllSheets($path);
            foreach ($sheets as $sheet) {
                if ($this->detectMultiRowLayout($sheet['rows']) !== null) {
                    return true;
                }
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }

    /**
     * Impor daftar mahasiswa, KRS, dan nilai komponen dari berkas XLSX atau CSV.
     * Mendukung format flat (SIAKAD/Edlink) dan format rekap penilaian dosen bertingkat 3 baris (multi-sheet).
     *
     * @return array{processed: int, skipped: int, mahasiswa_created: int, kelas: string, classes: array<int, string>, format: string}
     */
    public function importFromFile(
        string $path,
        string $kodeMk,
        string $tahunAkademik,
        string $semester,
        string $kelas = 'REG',
        ?User $dosen = null
    ): array {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException("Berkas nilai tidak ditemukan atau tidak dapat dibaca: {$path}");
        }

        $mk = MataKuliah::where('kode_mk', $kodeMk)->first();
        if (! $mk) {
            throw new InvalidArgumentException("Mata kuliah dengan kode '{$kodeMk}' belum terdaftar di database.");
        }

        $sheets = $this->readAllSheets($path);
        $dosen = $dosen ?? User::where('level', 1)->first() ?? User::first();
        $dosenName = $dosen?->name ?? (string) config('simpobe.owner.name', 'Dosen Pengampu');
        $dosenNik = $dosen?->profil?->nik ?? $dosen?->profil?->nidn;
        $prodiName = Prodi::currentName();
        $requestedKelas = strtoupper(trim($kelas));
        $defaultKelas = ($requestedKelas === '' || $requestedKelas === 'AUTO') ? 'REG' : $requestedKelas;

        // 1. Cek apakah ada sheet berformat Rekap Penilaian bertingkat (3 baris header)
        $multiRowSheets = [];
        foreach ($sheets as $sheet) {
            $layout = $this->detectMultiRowLayout($sheet['rows']);
            if ($layout !== null) {
                $multiRowSheets[] = [
                    'name' => $sheet['name'],
                    'rows' => $sheet['rows'],
                    'layout' => $layout,
                ];
            }
        }

        if (! empty($multiRowSheets)) {
            return $this->importMultiRowSheets(
                $multiRowSheets,
                $kodeMk,
                $tahunAkademik,
                $semester,
                $requestedKelas,
                $defaultKelas,
                $dosen,
                $dosenName,
                $dosenNik,
                $prodiName
            );
        }

        // 2. Fallback ke format flat 1-baris header (CSV / XLSX SIAKAD / Edlink)
        $rows = $sheets[0]['rows'] ?? [];
        if (count($rows) < 2) {
            return [
                'processed' => 0,
                'skipped' => 0,
                'mahasiswa_created' => 0,
                'kelas' => $defaultKelas,
                'classes' => [],
                'format' => 'flat',
            ];
        }

        $columnMap = $this->mapHeaderRow($rows[0]);
        if (! isset($columnMap['nim'])) {
            throw new InvalidArgumentException('Kolom NIM/NPM tidak ditemukan pada baris header berkas.');
        }

        $summary = [
            'processed' => 0,
            'skipped' => 0,
            'mahasiswa_created' => 0,
            'kelas' => $defaultKelas,
            'classes' => [],
            'format' => 'flat',
        ];
        $seenClasses = [];

        DB::transaction(function () use (
            $rows,
            $columnMap,
            $kodeMk,
            $tahunAkademik,
            $semester,
            $defaultKelas,
            $dosen,
            $dosenName,
            $dosenNik,
            $prodiName,
            &$summary,
            &$seenClasses
        ): void {
            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                $nim = $this->cleanNim($this->cell($row, $columnMap, 'nim'));
                if ($nim === '') {
                    $summary['skipped']++;

                    continue;
                }

                $nama = trim((string) $this->cell($row, $columnMap, 'nama'));
                $angkatanRaw = trim((string) $this->cell($row, $columnMap, 'angkatan'));
                $angkatan = $this->resolveAngkatan($angkatanRaw, $nim);
                $rowKelas = strtoupper(trim((string) $this->cell($row, $columnMap, 'kelas'))) ?: $defaultKelas;

                $kehadiran = $this->parseDecimal($this->cell($row, $columnMap, 'kehadiran'));
                $tugas = $this->parseDecimal($this->cell($row, $columnMap, 'tugas'));
                $kuiz = $this->parseDecimal($this->cell($row, $columnMap, 'kuiz'));
                $praktik = $this->parseDecimal($this->cell($row, $columnMap, 'praktik'));
                $uts = $this->parseDecimal($this->cell($row, $columnMap, 'uts'));
                $uas = $this->parseDecimal($this->cell($row, $columnMap, 'uas'));
                $nilaiMbkm = $this->parseDecimal($this->cell($row, $columnMap, 'nilai_mbkm'));

                $rawNilaiAkhir = $this->cell($row, $columnMap, 'nilai_akhir');
                $nilaiAkhir = ($rawNilaiAkhir !== null && trim((string) $rawNilaiAkhir) !== '')
                    ? $this->parseDecimal($rawNilaiAkhir)
                    : $this->computeNilaiAkhir($kehadiran, $tugas, $kuiz, $praktik, $uts, $uas, $nilaiMbkm);

                $rawHuruf = trim((string) $this->cell($row, $columnMap, 'nilai_huruf'));
                $nilaiHuruf = $rawHuruf !== '' ? strtoupper($rawHuruf) : $this->toNilaiHuruf($nilaiAkhir);

                $created = $this->persistStudentRecord(
                    $nim,
                    $nama,
                    $angkatan,
                    $rowKelas,
                    $kodeMk,
                    $tahunAkademik,
                    $semester,
                    $kehadiran,
                    $tugas,
                    $kuiz,
                    $praktik,
                    $uts,
                    $uas,
                    $nilaiMbkm,
                    $nilaiAkhir,
                    $nilaiHuruf,
                    $dosen,
                    $dosenName,
                    $dosenNik,
                    $prodiName
                );

                if ($created) {
                    $summary['mahasiswa_created']++;
                }
                $seenClasses[$rowKelas] = true;
                $summary['processed']++;
            }
        });

        $summary['classes'] = array_keys($seenClasses);
        if (! empty($summary['classes'])) {
            $summary['kelas'] = $summary['classes'][0];
        }

        return $summary;
    }

    /**
     * Impor satu atau lebih sheet berformat rekap penilaian dosen bertingkat (3 baris header).
     *
     * @param  array<int, array{name: string, rows: array<int, array<int, mixed>>, layout: array<string, mixed>}>  $sheets
     * @return array{processed: int, skipped: int, mahasiswa_created: int, kelas: string, classes: array<int, string>, format: string}
     */
    private function importMultiRowSheets(
        array $sheets,
        string $kodeMk,
        string $tahunAkademik,
        string $semester,
        string $requestedKelas,
        string $defaultKelas,
        ?User $dosen,
        string $dosenName,
        ?string $dosenNik,
        string $prodiName
    ): array {
        $summary = [
            'processed' => 0,
            'skipped' => 0,
            'mahasiswa_created' => 0,
            'kelas' => $defaultKelas,
            'classes' => [],
            'format' => 'multi_row_gradebook',
        ];
        $seenClasses = [];
        $multiSheet = count($sheets) > 1;

        DB::transaction(function () use (
            $sheets,
            $multiSheet,
            $kodeMk,
            $tahunAkademik,
            $semester,
            $requestedKelas,
            $defaultKelas,
            $dosen,
            $dosenName,
            $dosenNik,
            $prodiName,
            &$summary,
            &$seenClasses
        ): void {
            foreach ($sheets as $sheetData) {
                $sheetName = trim($sheetData['name']);
                $rows = $sheetData['rows'];
                $layout = $sheetData['layout'];

                $sheetKelas = $this->resolveSheetKelas($sheetName, $requestedKelas, $defaultKelas, $multiSheet);

                // Kumpulkan baris mahasiswa valid terlebih dahulu untuk menentukan jumlah pertemuan terlaksana
                $studentRows = [];
                for ($i = 3; $i < count($rows); $i++) {
                    $row = $rows[$i];
                    $nim = $this->cleanNim($row[$layout['nim_col']] ?? null);
                    if ($nim === '' || ! preg_match('/^\d{5,}$/', $nim)) {
                        $summary['skipped']++;

                        continue;
                    }
                    $studentRows[] = ['nim' => $nim, 'row' => $row];
                }

                // Tentukan pertemuan presensi yang terlaksana di sheet ini (kolom dengan >= 1 angka valid 0/1/2)
                $activePresensiCols = [];
                foreach ($layout['presensi_cols'] as $colIdx) {
                    foreach ($studentRows as $sr) {
                        $val = $sr['row'][$colIdx] ?? null;
                        if ($this->isNumericCell($val)) {
                            $activePresensiCols[] = $colIdx;
                            break;
                        }
                    }
                }

                foreach ($studentRows as $sr) {
                    $nim = $sr['nim'];
                    $row = $sr['row'];

                    $nama = $layout['nama_col'] !== null ? trim((string) ($row[$layout['nama_col']] ?? '')) : '';
                    $angkatan = $this->resolveAngkatan('', $nim);

                    // Kehadiran dari tab Presensi (poin 2 = hadir, 1 = izin/sakit, 0 = tidak hadir)
                    $kehadiran = $this->computePresensiPercentage($row, $activePresensiCols, $layout['presensi_total_col']);

                    // Komponen nilai mentah 0-100
                    $praktik = $this->extractGroupScore($row, $layout['praktik_groups']);
                    $kuiz = $this->extractGroupScore($row, $layout['kuiz_groups']);
                    $tugas = $this->extractGroupScore($row, $layout['tugas_groups']);
                    $uts = $layout['uts_col'] !== null ? $this->parseDecimal($row[$layout['uts_col']] ?? null) : 0.0;
                    $uas = $layout['uas_col'] !== null ? $this->parseDecimal($row[$layout['uas_col']] ?? null) : 0.0;
                    $nilaiMbkm = 0.0;

                    $rawNa = $layout['nilai_akhir_col'] !== null ? ($row[$layout['nilai_akhir_col']] ?? null) : null;
                    $nilaiAkhir = $this->isNumericCell($rawNa)
                        ? $this->parseDecimal($rawNa)
                        : $this->computeNilaiAkhir($kehadiran, $tugas, $kuiz, $praktik, $uts, $uas, $nilaiMbkm);

                    $rawHuruf = $layout['nilai_huruf_col'] !== null ? trim((string) ($row[$layout['nilai_huruf_col']] ?? '')) : '';
                    $rawHuruf = $this->isExcelError($rawHuruf) ? '' : $rawHuruf;
                    $nilaiHuruf = $rawHuruf !== '' ? strtoupper($rawHuruf) : $this->toNilaiHuruf($nilaiAkhir);

                    $created = $this->persistStudentRecord(
                        $nim,
                        $nama,
                        $angkatan,
                        $sheetKelas,
                        $kodeMk,
                        $tahunAkademik,
                        $semester,
                        $kehadiran,
                        $tugas,
                        $kuiz,
                        $praktik,
                        $uts,
                        $uas,
                        $nilaiMbkm,
                        $nilaiAkhir,
                        $nilaiHuruf,
                        $dosen,
                        $dosenName,
                        $dosenNik,
                        $prodiName
                    );

                    if ($created) {
                        $summary['mahasiswa_created']++;
                    }
                    $seenClasses[$sheetKelas] = true;
                    $summary['processed']++;
                }
            }
        });

        $summary['classes'] = array_keys($seenClasses);
        if (! empty($summary['classes'])) {
            $summary['kelas'] = $summary['classes'][0];
        }

        return $summary;
    }

    /**
     * Deteksi struktur kolom dinamis pada sheet rekap penilaian dosen bertingkat (Row 1–3).
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @return array<string, mixed>|null
     */
    private function detectMultiRowLayout(array $rows): ?array
    {
        if (count($rows) < 4) {
            return null;
        }

        $r1 = $rows[0];
        $r2 = $rows[1];
        $r3 = $rows[2];
        $maxCols = max(count($r1), count($r2), count($r3));
        if ($maxCols < 8) {
            return null;
        }

        $nimCol = null;
        $namaCol = null;
        $presensiCol = null;
        $sikapCol = null;
        $nilaiAkhirHeaderCol = null;

        for ($c = 0; $c < $maxCols; $c++) {
            $l1 = $this->normLabel($r1[$c] ?? null);
            if ($l1 === '') {
                continue;
            }
            if ($nimCol === null && in_array($l1, ['npm', 'nim'], true)) {
                $nimCol = $c;
            } elseif ($namaCol === null && (str_contains($l1, 'nama') || $l1 === 'mahasiswa')) {
                $namaCol = $c;
            } elseif ($presensiCol === null && (str_contains($l1, 'presensi') || str_contains($l1, 'kehadiran'))) {
                $presensiCol = $c;
            } elseif ($sikapCol === null && str_contains($l1, 'sikap')) {
                $sikapCol = $c;
            } elseif ($nilaiAkhirHeaderCol === null && str_contains($l1, 'nilai akhir')) {
                $nilaiAkhirHeaderCol = $c;
            }
        }

        if ($nimCol === null) {
            return null;
        }

        // Validasi ciri khas header bertingkat: ada pertemuan 1..n di Row 3 ATAU Angka/Huruf di Row 3 bawah Nilai Akhir
        $hasPresensiGrid = false;
        $presensiCols = [];
        $presensiTotalCol = null;
        if ($presensiCol !== null) {
            for ($c = $presensiCol; $c < $maxCols; $c++) {
                $l3 = $this->normLabel($r3[$c] ?? null);
                $l1 = $this->normLabel($r1[$c] ?? null);
                if ($c > $presensiCol && $l1 !== '') {
                    break;
                }
                if (preg_match('/^\d{1,2}$/', $l3)) {
                    $presensiCols[] = $c;
                    $hasPresensiGrid = true;
                } elseif (str_contains($l3, 'total') || str_contains($l3, 'jumlah')) {
                    $presensiTotalCol = $c;
                    break;
                }
            }
        }

        $nilaiAkhirCol = null;
        $nilaiHurufCol = null;
        if ($nilaiAkhirHeaderCol !== null) {
            for ($c = $nilaiAkhirHeaderCol; $c < min($maxCols, $nilaiAkhirHeaderCol + 4); $c++) {
                $l3 = $this->normLabel($r3[$c] ?? null);
                if ($nilaiAkhirCol === null && str_contains($l3, 'angka')) {
                    $nilaiAkhirCol = $c;
                } elseif ($nilaiHurufCol === null && str_contains($l3, 'huruf')) {
                    $nilaiHurufCol = $c;
                }
            }
        }

        if (! $hasPresensiGrid && ($nilaiAkhirCol === null || $nilaiHurufCol === null)) {
            return null;
        }

        // Batas blok pembobotan: kolom bobot desimal (0 < val < 1) pertama di Row 3 atau kolom Sikap (15%) di Row 1
        $weightBlockStart = $nilaiAkhirHeaderCol ?? $maxCols;
        for ($c = 0; $c < $maxCols; $c++) {
            $raw3 = $r3[$c] ?? null;
            if ($this->isNumericCell($raw3)) {
                $num = (float) str_replace(',', '.', (string) $raw3);
                if ($num > 0.0 && $num < 1.0) {
                    $weightBlockStart = min($weightBlockStart, $c);
                    break;
                }
            }
        }
        if ($sikapCol !== null && $sikapCol < $weightBlockStart) {
            $weightBlockStart = $sikapCol;
        }

        // Petakan komponen mentah di antara Presensi dan batas blok pembobotan
        $componentStart = $presensiTotalCol !== null
            ? $presensiTotalCol + 1
            : (! empty($presensiCols) ? (max($presensiCols) + 1) : (($namaCol ?? $nimCol) + 1));

        $praktikGroups = [];
        $kuizGroups = [];
        $tugasGroups = [];
        $utsCol = null;
        $uasCol = null;

        // 1. Blok Project/Psikomotor (di Row 2 biasanya angka 1..n diikuti Total)
        $cursor = $componentStart;
        $projSubCols = [];
        $projAggCol = null;
        $projStartLabel1 = $this->normLabel($r1[$cursor] ?? null);
        $projStartLabel2 = $this->normLabel($r2[$cursor] ?? null);
        if (
            str_contains($projStartLabel1, 'project')
            || str_contains($projStartLabel1, 'psikomotor')
            || str_contains($projStartLabel1, 'praktik')
            || preg_match('/^\d{1,2}$/', $projStartLabel2)
        ) {
            while ($cursor < $weightBlockStart) {
                $l2 = $this->normLabel($r2[$cursor] ?? null);
                $l3 = $this->normLabel($r3[$cursor] ?? null);
                if (preg_match('/^\d{1,2}$/', $l2)) {
                    $projSubCols[] = $cursor;
                    $cursor++;

                    continue;
                }
                if (str_contains($l2, 'total') || str_contains($l2, 'rata') || str_contains($l3, 'total') || str_contains($l3, 'rata')) {
                    $projAggCol = $cursor;
                    $cursor++;
                    break;
                }
                break;
            }
            if ($projAggCol !== null || ! empty($projSubCols)) {
                $praktikGroups[] = ['agg_col' => $projAggCol, 'sub_cols' => $projSubCols];
            }
        }

        // 2. Blok kognitif di Row 2 (Kuis/Keaktifan, Pre test, Tugas, Post test, UTS, UAS)
        $r2Anchors = [];
        for ($c = $cursor; $c < $weightBlockStart; $c++) {
            $l2 = $this->normLabel($r2[$c] ?? null);
            if ($l2 !== '' && ! preg_match('/^\d{1,2}$/', $l2)) {
                $r2Anchors[] = ['col' => $c, 'label' => $l2];
            }
        }

        for ($a = 0; $a < count($r2Anchors); $a++) {
            $startCol = $r2Anchors[$a]['col'];
            $endCol = isset($r2Anchors[$a + 1]) ? ($r2Anchors[$a + 1]['col'] - 1) : ($weightBlockStart - 1);
            $label = $r2Anchors[$a]['label'];

            if ($label === 'uts' || str_contains($label, 'tengah semester')) {
                $utsCol = $startCol;

                continue;
            }
            if ($label === 'uas' || str_contains($label, 'akhir semester')) {
                $uasCol = $startCol;

                continue;
            }

            $aggCol = null;
            $subCols = [];
            for ($c = $startCol; $c <= $endCol; $c++) {
                $l3 = $this->normLabel($r3[$c] ?? null);
                if (str_contains($l3, 'rata') || str_contains($l3, 'total') || str_contains($l3, 'avg')) {
                    $aggCol = $c;
                } else {
                    $subCols[] = $c;
                }
            }

            $group = ['agg_col' => $aggCol, 'sub_cols' => $subCols];
            if (
                str_contains($label, 'kuis')
                || str_contains($label, 'kuiz')
                || str_contains($label, 'quiz')
                || str_contains($label, 'pre test')
                || str_contains($label, 'pretest')
                || str_contains($label, 'keaktifan')
            ) {
                $kuizGroups[] = $group;
            } elseif (
                str_contains($label, 'tugas')
                || str_contains($label, 'post test')
                || str_contains($label, 'posttest')
                || str_contains($label, 'assignment')
            ) {
                $tugasGroups[] = $group;
            } elseif (str_contains($label, 'project') || str_contains($label, 'praktik') || str_contains($label, 'psiko')) {
                $praktikGroups[] = $group;
            }
        }

        return [
            'nim_col' => $nimCol,
            'nama_col' => $namaCol,
            'presensi_cols' => $presensiCols,
            'presensi_total_col' => $presensiTotalCol,
            'praktik_groups' => $praktikGroups,
            'kuiz_groups' => $kuizGroups,
            'tugas_groups' => $tugasGroups,
            'uts_col' => $utsCol,
            'uas_col' => $uasCol,
            'nilai_akhir_col' => $nilaiAkhirCol ?? $nilaiAkhirHeaderCol,
            'nilai_huruf_col' => $nilaiHurufCol ?? ($nilaiAkhirHeaderCol !== null ? $nilaiAkhirHeaderCol + 1 : null),
        ];
    }

    /**
     * Hitung persentase kehadiran dari kolom presensi (poin 2 = hadir, 1 = izin/sakit, 0 = tidak hadir).
     *
     * @param  array<int, mixed>  $row
     * @param  array<int, int>  $activePresensiCols
     */
    private function computePresensiPercentage(array $row, array $activePresensiCols, ?int $totalCol): float
    {
        if (! empty($activePresensiCols)) {
            $sum = 0.0;
            $hasAnyCell = false;
            foreach ($activePresensiCols as $colIdx) {
                $val = $row[$colIdx] ?? null;
                if ($this->isNumericCell($val)) {
                    $sum += $this->parseDecimal($val);
                    $hasAnyCell = true;
                }
            }

            if (! $hasAnyCell && $totalCol !== null && $this->isNumericCell($row[$totalCol] ?? null)) {
                $sum = $this->parseDecimal($row[$totalCol]);
            }

            $maxPoints = count($activePresensiCols) * 2.0;

            return min(100.0, round(($sum / $maxPoints) * 100.0, 2));
        }

        if ($totalCol !== null && $this->isNumericCell($row[$totalCol] ?? null)) {
            $total = $this->parseDecimal($row[$totalCol]);
            if ($total > 0.0) {
                return min(100.0, round(($total / 32.0) * 100.0, 2));
            }
        }

        return 0.0;
    }

    /**
     * Ambil skor agregat 0–100 dari satu atau lebih grup kolom (fallback rata-rata sub-kolom bila error/kosong).
     *
     * @param  array<int, mixed>  $row
     * @param  array<int, array{agg_col: ?int, sub_cols: array<int, int>}>  $groups
     */
    private function extractGroupScore(array $row, array $groups): float
    {
        if (empty($groups)) {
            return 0.0;
        }

        $scores = [];
        foreach ($groups as $g) {
            $aggCol = $g['agg_col'];
            if ($aggCol !== null && $this->isNumericCell($row[$aggCol] ?? null)) {
                $scores[] = $this->parseDecimal($row[$aggCol]);

                continue;
            }

            $subVals = [];
            foreach ($g['sub_cols'] as $sc) {
                if ($this->isNumericCell($row[$sc] ?? null)) {
                    $subVals[] = $this->parseDecimal($row[$sc]);
                }
            }
            if (! empty($subVals)) {
                $scores[] = round(array_sum($subVals) / count($subVals), 2);
            }
        }

        if (empty($scores)) {
            return 0.0;
        }

        return round(array_sum($scores) / count($scores), 2);
    }

    private function resolveSheetKelas(string $sheetName, string $requestedKelas, string $defaultKelas, bool $multiSheet): string
    {
        $isGenericSheet = preg_match('/^(sheet\s*\d+|csv|data|rekap)$/i', $sheetName) === 1;
        $looksLikeClass = ! $isGenericSheet && preg_match('/^[0-9]{0,2}[A-Za-z]{1,4}[0-9]{0,2}$/', $sheetName) === 1;

        if ($multiSheet && $looksLikeClass) {
            return strtoupper($sheetName);
        }

        if (($requestedKelas === '' || $requestedKelas === 'AUTO' || $requestedKelas === 'REG') && $looksLikeClass) {
            return strtoupper($sheetName);
        }

        return $defaultKelas;
    }

    private function persistStudentRecord(
        string $nim,
        string $nama,
        string $angkatan,
        string $kelas,
        string $kodeMk,
        string $tahunAkademik,
        string $semester,
        float $kehadiran,
        float $tugas,
        float $kuiz,
        float $praktik,
        float $uts,
        float $uas,
        float $nilaiMbkm,
        float $nilaiAkhir,
        string $nilaiHuruf,
        ?User $dosen,
        string $dosenName,
        ?string $dosenNik,
        string $prodiName
    ): bool {
        $created = false;
        $mahasiswa = Mahasiswa::where('nim', $nim)->first();
        if (! $mahasiswa) {
            $mahasiswa = Mahasiswa::create([
                'nim' => $nim,
                'nama' => $nama !== '' ? $nama : "Mahasiswa {$nim}",
                'prodi' => $prodiName,
                'angkatan' => $angkatan,
                'kelas' => $kelas,
            ]);
            $created = true;
        } else {
            $updates = [];
            if ($nama !== '' && $mahasiswa->nama !== $nama) {
                $updates['nama'] = $nama;
            }
            if ($kelas !== '' && empty($mahasiswa->kelas)) {
                $updates['kelas'] = $kelas;
            }
            if (! empty($updates)) {
                $mahasiswa->update($updates);
            }
        }

        Krs::updateOrCreate(
            [
                'mahasiswa_id' => $mahasiswa->nim,
                'kode_mk' => $kodeMk,
                'tahun_akademik' => $tahunAkademik,
                'semester' => $semester,
                'kelas' => $kelas,
            ],
            [
                'nilai_angka' => $nilaiAkhir,
                'nilai_huruf' => $nilaiHuruf,
            ]
        );

        PenilaianKomponen::updateOrCreate(
            [
                'nim' => $nim,
                'kode_mk' => $kodeMk,
                'tahun_akademik' => $tahunAkademik,
                'smt' => $semester,
                'kelas' => $kelas,
            ],
            [
                'user_id' => $dosen?->id,
                'kehadiran' => $kehadiran,
                'tugas' => $tugas,
                'kuiz' => $kuiz,
                'praktik' => $praktik,
                'uts' => $uts,
                'uas' => $uas,
                'nilai_mbkm' => $nilaiMbkm,
                'nilai_akhir' => $nilaiAkhir,
                'nilai_huruf' => $nilaiHuruf,
                'nik' => $dosenNik,
                'dosen1' => $dosenName,
                'prodi' => $prodiName,
            ]
        );

        return $created;
    }

    /**
     * Baca seluruh sheet beserta nilai terhitung (computed value) untuk setiap sel formula.
     *
     * @return array<int, array{name: string, rows: array<int, array<int, mixed>>}>
     */
    private function readAllSheets(string $path): array
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $reader = $ext === 'csv' ? new CsvReader : new XlsxReader;
        $reader->open($path);

        $sheets = [];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $rows = [];
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = $this->extractRowValues($row);
                }
                $sheets[] = [
                    'name' => $ext === 'csv' ? 'CSV' : (string) $sheet->getName(),
                    'rows' => $rows,
                ];
            }
        } finally {
            $reader->close();
        }

        return $sheets;
    }

    /**
     * @return array<int, mixed>
     */
    private function extractRowValues(Row $row): array
    {
        $values = [];
        foreach ($row->getCells() as $cell) {
            $val = $cell instanceof FormulaCell ? $cell->getComputedValue() : $cell->getValue();
            if ($this->isExcelError($val)) {
                $val = null;
            }
            $values[] = $val;
        }

        return $values;
    }

    private function isExcelError(mixed $val): bool
    {
        if (! is_string($val)) {
            return false;
        }

        return preg_match('/^#(DIV\/0!|VALUE!|REF!|NAME\?|N\/A|NUM!|NULL!)$/i', trim($val)) === 1;
    }

    private function isNumericCell(mixed $val): bool
    {
        if ($val === null || $val === '' || $this->isExcelError($val)) {
            return false;
        }
        if (is_int($val) || is_float($val)) {
            return true;
        }

        $str = str_replace(',', '.', trim((string) $val));

        return $str !== '' && is_numeric($str);
    }

    private function normLabel(mixed $val): string
    {
        if ($val === null) {
            return '';
        }
        $normalized = strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $val)));

        return ltrim($normalized, "\xEF\xBB\xBF");
    }

    /**
     * @param  array<int, mixed>  $headerRow
     * @return array<string, int>
     */
    private function mapHeaderRow(array $headerRow): array
    {
        $map = [];
        foreach ($headerRow as $index => $rawLabel) {
            $normalized = $this->normLabel($rawLabel);

            foreach (self::HEADER_ALIASES as $canonical => $aliases) {
                if (! isset($map[$canonical]) && in_array($normalized, $aliases, true)) {
                    $map[$canonical] = $index;
                    break;
                }
            }
        }

        return $map;
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $columnMap
     */
    private function cell(array $row, array $columnMap, string $key): mixed
    {
        if (! isset($columnMap[$key])) {
            return null;
        }

        return $row[$columnMap[$key]] ?? null;
    }

    private function cleanNim(mixed $raw): string
    {
        if ($raw === null) {
            return '';
        }

        $nim = trim((string) $raw);
        $nim = (string) preg_replace('/\.0+$/', '', $nim);

        return preg_replace('/\s+/', '', $nim) ?? '';
    }

    private function resolveAngkatan(string $rawAngkatan, string $nim): string
    {
        if (preg_match('/^(20\d{2})$/', $rawAngkatan, $m)) {
            return $m[1];
        }

        if (preg_match('/^(\d{2})/', $nim, $m)) {
            $yy = (int) $m[1];
            if ($yy >= 15 && $yy <= 39) {
                return (string) (2000 + $yy);
            }
        }

        return date('Y');
    }

    private function parseDecimal(mixed $val): float
    {
        if ($val === null || $val === '' || $this->isExcelError($val)) {
            return 0.0;
        }

        $str = trim((string) $val);
        $str = str_replace(',', '.', $str);
        $str = (string) preg_replace('/[^\d\.-]/', '', $str);

        return is_numeric($str) ? round((float) $str, 2) : 0.0;
    }

    private function computeNilaiAkhir(
        float $kehadiran,
        float $tugas,
        float $kuiz,
        float $praktik,
        float $uts,
        float $uas,
        float $mbkm
    ): float {
        if ($mbkm > 0 && ($kehadiran + $tugas + $kuiz + $praktik + $uts + $uas) == 0.0) {
            return round($mbkm, 2);
        }

        $weighted = ($kehadiran * 0.10)
            + ($tugas * 0.20)
            + ($kuiz * 0.10)
            + ($praktik * 0.10)
            + ($uts * 0.25)
            + ($uas * 0.25);

        return round($weighted, 2);
    }

    private function toNilaiHuruf(float $nilai): string
    {
        if ($nilai >= 85) {
            return 'A';
        }
        if ($nilai >= 75) {
            return 'B';
        }
        if ($nilai >= 60) {
            return 'C';
        }
        if ($nilai >= 45) {
            return 'D';
        }

        return 'E';
    }
}
