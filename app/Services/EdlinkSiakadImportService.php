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
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

class EdlinkSiakadImportService
{
    /**
     * Peta sinonim header CSV/XLSX dari SIAKAD & Edlink ke kunci standar internal.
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
     * Impor daftar mahasiswa, KRS, dan nilai komponen dari berkas XLSX atau CSV.
     *
     * @return array{processed: int, skipped: int, mahasiswa_created: int, kelas: string}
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

        $rows = $this->readSpreadsheetRows($path);
        if (count($rows) < 2) {
            return ['processed' => 0, 'skipped' => 0, 'mahasiswa_created' => 0, 'kelas' => $kelas];
        }

        $columnMap = $this->mapHeaderRow($rows[0]);
        if (! isset($columnMap['nim'])) {
            throw new InvalidArgumentException('Kolom NIM tidak ditemukan pada baris header berkas.');
        }

        $dosen = $dosen ?? User::where('level', 1)->first() ?? User::first();
        $dosenName = $dosen?->name ?? (string) config('simpobe.owner.name', 'Dosen Pengampu');
        $dosenNik = $dosen?->profil?->nik ?? $dosen?->profil?->nidn;
        $prodiName = Prodi::currentName();
        $defaultKelas = strtoupper(trim($kelas)) ?: 'REG';

        $summary = [
            'processed' => 0,
            'skipped' => 0,
            'mahasiswa_created' => 0,
            'kelas' => $defaultKelas,
        ];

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
            &$summary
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

                $mahasiswa = Mahasiswa::where('nim', $nim)->first();
                if (! $mahasiswa) {
                    $mahasiswa = Mahasiswa::create([
                        'nim' => $nim,
                        'nama' => $nama !== '' ? $nama : "Mahasiswa {$nim}",
                        'prodi' => $prodiName,
                        'angkatan' => $angkatan,
                    ]);
                    $summary['mahasiswa_created']++;
                } elseif ($nama !== '' && $mahasiswa->nama !== $nama) {
                    $mahasiswa->update(['nama' => $nama]);
                }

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

                Krs::updateOrCreate(
                    [
                        'mahasiswa_id' => $mahasiswa->id,
                        'kode_mk' => $kodeMk,
                        'tahun_akademik' => $tahunAkademik,
                        'semester' => $semester,
                        'kelas' => $rowKelas,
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
                        'kelas' => $rowKelas,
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

                $summary['processed']++;
            }
        });

        return $summary;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function readSpreadsheetRows(string $path): array
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $reader = $ext === 'csv' ? new CsvReader : new XlsxReader;
        $reader->open($path);

        $rows = [];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = $row->toArray();
                }
                break;
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    /**
     * @param  array<int, mixed>  $headerRow
     * @return array<string, int>
     */
    private function mapHeaderRow(array $headerRow): array
    {
        $map = [];
        foreach ($headerRow as $index => $rawLabel) {
            $normalized = strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $rawLabel)));
            $normalized = ltrim($normalized, "\xEF\xBB\xBF");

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
        if ($val === null || $val === '') {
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
