<?php

namespace App\Services;

use App\Models\MataKuliah;
use App\Models\Rps;
use App\Models\RpsDetail;
use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

class RpsDocxImporter
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    /**
     * Ekstrak seluruh struktur metadata dan jadwal mingguan RPS dari berkas DOCX.
     *
     * @return array{
     *     kode_mk: string,
     *     nama_mk: string,
     *     deskripsi: string,
     *     bahan_kajian: array<int, string>,
     *     pustaka: array<int, array{text: string, is_penelitian: bool, is_pkm: bool}>,
     *     prasyarat_kode_mk: ?string,
     *     weekly: array<int, array<string, mixed>>
     * }
     */
    public function parseDocx(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException("Berkas RPS DOCX tidak ditemukan atau tidak dapat dibaca: {$path}");
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException("Gagal membuka berkas DOCX sebagai arsip ZIP: {$path}");
        }

        $xmlContent = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xmlContent === false || $xmlContent === '') {
            throw new RuntimeException('Berkas word/document.xml tidak ditemukan di dalam DOCX.');
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $dom->loadXML($xmlContent, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', self::W_NS);

        $tables = $xpath->query('//w:body/w:tbl');
        if (! $tables || $tables->length === 0) {
            $tables = $xpath->query('//w:tbl');
        }

        if (! $tables || $tables->length === 0) {
            throw new RuntimeException('Tidak ada tabel RPS yang ditemukan pada berkas DOCX.');
        }

        /** @var DOMElement $mainTable */
        $mainTable = $tables->item(0);
        $rows = $xpath->query('./w:tr', $mainTable);

        $kodeMk = '';
        $namaMk = '';
        $deskripsi = '';
        $bahanKajian = [];
        $pustaka = [];
        $prasyarat = null;
        $weekly = [];

        $expectIdentityRow = false;
        $inPustakaSection = false;
        $inWeeklySection = false;

        foreach ($rows as $tr) {
            $cells = $this->extractRowCells($xpath, $tr);
            $joined = array_map(fn (array $lines): string => trim(implode("\n", $lines)), $cells);
            $col0 = $joined[0] ?? '';
            $col1 = $joined[1] ?? '';

            if ($expectIdentityRow) {
                $expectIdentityRow = false;
                if ($col0 !== '' && $col1 !== '') {
                    $namaMk = $this->singleLine($col0);
                    $kodeMk = strtoupper($this->singleLine($col1));
                }

                continue;
            }

            if (stripos($col0, 'MATA KULIAH') !== false && stripos($col1, 'KODE') !== false) {
                $expectIdentityRow = true;

                continue;
            }

            if (stripos($col0, 'Deskripsi Singkat') !== false) {
                $inPustakaSection = false;
                $deskripsi = trim($col1);

                continue;
            }

            if (stripos($col0, 'Bahan Kajian') !== false) {
                $inPustakaSection = false;
                $bahanKajian = $this->extractBulletLines($cells[1] ?? [], ['bahan kajian:', 'materi pembelajaran:']);

                continue;
            }

            if (stripos($col0, 'Pustaka') !== false && count($cells) <= 3) {
                $inPustakaSection = true;
                $pustaka = array_merge($pustaka, $this->extractPustakaItems($cells[1] ?? []));

                continue;
            }

            if ($inPustakaSection && $col0 === '' && $col1 !== '') {
                $pustaka = array_merge($pustaka, $this->extractPustakaItems($cells[1] ?? []));

                continue;
            }

            if (stripos($col0, 'Dosen Pengampu') !== false) {
                $inPustakaSection = false;

                continue;
            }

            if (stripos($col0, 'Matakuliah Syarat') !== false || stripos($col0, 'Mata Kuliah Syarat') !== false) {
                $inPustakaSection = false;
                $rawSyarat = $this->singleLine($col1);
                if ($rawSyarat !== '' && $rawSyarat !== '-' && $rawSyarat !== '—') {
                    $prasyarat = preg_match('/([A-Z]{2,5}\d{2}[A-Z0-9]+)/', strtoupper($rawSyarat), $m)
                        ? $m[1]
                        : $rawSyarat;
                }

                continue;
            }

            if ($col0 === '(1)' && ($joined[1] ?? '') === '(2)') {
                $inWeeklySection = true;

                continue;
            }

            if ($inWeeklySection) {
                if (stripos($col0, 'Total Bobot') !== false) {
                    $inWeeklySection = false;

                    continue;
                }

                if (preg_match('/^(\d{1,2})/', $col0, $wm)) {
                    $minggu = (int) $wm[1];
                    if ($minggu < 1 || $minggu > 18) {
                        continue;
                    }

                    $colCount = count($joined);
                    if ($colCount >= 8) {
                        $luring = trim($joined[4]);
                        $daring = trim($joined[5]);
                        $waktu = $this->extractWaktuFormula($luring) ?: ($luring !== '' ? '150 menit' : '');
                        $metodeGabung = trim(implode("\n", array_filter([
                            $luring !== '' ? "Luring: {$luring}" : null,
                            $daring !== '' ? "Daring: {$daring}" : null,
                        ])));

                        $weekly[] = [
                            'minggu' => $minggu,
                            'pertemuan' => $minggu,
                            'sub_cpmk' => $this->singleLine($joined[1]),
                            'indikator' => trim($joined[2]),
                            'metode_penilaian' => trim($joined[3]),
                            'metode_pembelajaran' => $metodeGabung,
                            'pengalaman_belajar' => $daring !== '' ? $daring : $luring,
                            'pustaka' => trim($joined[6]),
                            'waktu' => $waktu,
                            'bobot' => $this->parseBobot($joined[7]),
                        ];
                    } else {
                        // Baris ujian (UTS minggu 8 / UAS minggu 16)
                        $labelUjian = trim($joined[1] ?? "Evaluasi Minggu {$minggu}");
                        $weekly[] = [
                            'minggu' => $minggu,
                            'pertemuan' => $minggu,
                            'sub_cpmk' => $labelUjian,
                            'indikator' => $labelUjian,
                            'metode_penilaian' => 'Ujian Tertulis / Evaluasi Portofolio',
                            'metode_pembelajaran' => $labelUjian,
                            'pengalaman_belajar' => $labelUjian,
                            'pustaka' => '-',
                            'waktu' => '150 menit',
                            'bobot' => $this->parseBobot($joined[2] ?? '0'),
                        ];
                    }
                }
            }
        }

        if ($kodeMk === '' && preg_match('/RPS_([A-Z0-9]+)_/i', basename($path), $fm)) {
            $kodeMk = strtoupper($fm[1]);
        }

        return [
            'kode_mk' => $kodeMk,
            'nama_mk' => $namaMk,
            'deskripsi' => $deskripsi,
            'bahan_kajian' => $bahanKajian,
            'pustaka' => $pustaka,
            'prasyarat_kode_mk' => $prasyarat,
            'weekly' => $weekly,
        ];
    }

    /**
     * Impor berkas DOCX RPS ke tabel `rps` + `rps_details` sekaligus menyimpan file `.docx` aslinya.
     */
    public function importFromFile(
        string $path,
        ?string $kodeMkOverride = null,
        string $tahunAjaran = '2026/2027',
        ?User $owner = null,
        ?string $originalFilename = null
    ): Rps {
        $parsed = $this->parseDocx($path);
        $kodeMk = strtoupper(trim((string) ($kodeMkOverride ?: $parsed['kode_mk'])));

        if ($kodeMk === '') {
            throw new InvalidArgumentException('Kode MK tidak terdeteksi dari DOCX; silakan pilih Mata Kuliah terlebih dahulu.');
        }

        $mk = MataKuliah::where('kode_mk', $kodeMk)->first();
        if (! $mk) {
            throw new InvalidArgumentException("Mata kuliah '{$kodeMk}' belum terdaftar di database. Impor kurikulum atau tambahkan MK tersebut dulu.");
        }

        $owner = $owner ?? User::where('level', 1)->first() ?? User::first();
        if (! $owner) {
            throw new RuntimeException('Akun dosen/pemilik belum tersedia. Jalankan SiUndaPersonalSeeder terlebih dahulu.');
        }

        $displayFilename = $originalFilename ?: basename($path);
        if (! str_ends_with(strtolower($displayFilename), '.docx')) {
            $displayFilename = "RPS_{$kodeMk}.docx";
        }

        $safeTa = preg_replace('/[^A-Za-z0-9\-]/', '-', $tahunAjaran);
        $storagePath = 'rps_docx/'.$kodeMk.'_'.$safeTa.'_'.now()->format('Ymd_His').'.docx';
        $rawBytes = file_get_contents($path);
        if ($rawBytes === false) {
            throw new RuntimeException("Gagal membaca isi berkas DOCX: {$path}");
        }

        Storage::disk('local')->put($storagePath, $rawBytes);

        return DB::transaction(function () use ($parsed, $kodeMk, $tahunAjaran, $owner, $storagePath, $displayFilename): Rps {
            $existing = Rps::where('kode_mk', $kodeMk)
                ->where('tahun_ajaran', $tahunAjaran)
                ->first();

            $oldDocxPath = $existing?->docx_path;

            $rps = Rps::updateOrCreate(
                [
                    'kode_mk' => $kodeMk,
                    'tahun_ajaran' => $tahunAjaran,
                ],
                [
                    'koordinator_id' => $owner->id,
                    'user_id' => $owner->id,
                    'deskripsi' => $parsed['deskripsi'] !== '' ? $parsed['deskripsi'] : ($existing?->deskripsi ?? ''),
                    'bahan_kajian' => ! empty($parsed['bahan_kajian']) ? $parsed['bahan_kajian'] : ($existing?->bahan_kajian ?? []),
                    'pustaka' => ! empty($parsed['pustaka']) ? $parsed['pustaka'] : ($existing?->pustaka ?? []),
                    'prasyarat_kode_mk' => $parsed['prasyarat_kode_mk'] ?? $existing?->prasyarat_kode_mk,
                    'docx_path' => $storagePath,
                    'docx_original_name' => $displayFilename,
                ]
            );

            $rps->pengampu()->syncWithoutDetaching([$owner->id]);

            if (! empty($parsed['weekly'])) {
                $rps->details()->delete();

                foreach ($parsed['weekly'] as $w) {
                    RpsDetail::create([
                        'rps_id' => $rps->id,
                        'minggu' => $w['minggu'],
                        'pertemuan' => $w['pertemuan'],
                        'waktu' => $w['waktu'] !== '' ? $w['waktu'] : '150 menit',
                        'sub_cpmk' => $w['sub_cpmk'],
                        'indikator' => $w['indikator'],
                        'metode_penilaian' => $w['metode_penilaian'],
                        'metode_pembelajaran' => $w['metode_pembelajaran'],
                        'pengalaman_belajar' => $w['pengalaman_belajar'],
                        'pustaka' => $w['pustaka'],
                        'bobot' => $w['bobot'],
                        'pengampu_id' => $owner->id,
                    ]);
                }
            }

            if ($oldDocxPath && $oldDocxPath !== $storagePath && Storage::disk('local')->exists($oldDocxPath)) {
                Storage::disk('local')->delete($oldDocxPath);
            }

            return $rps->fresh(['details']);
        });
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function extractRowCells(DOMXPath $xpath, DOMElement $tr): array
    {
        $cells = [];
        foreach ($xpath->query('./w:tc', $tr) as $tc) {
            $lines = [];
            foreach ($xpath->query('./w:p', $tc) as $p) {
                $text = $this->singleLine($p->textContent);
                if ($text !== '') {
                    $lines[] = $text;
                }
            }
            $cells[] = $lines;
        }

        return $cells;
    }

    /**
     * @param  array<int, string>  $lines
     * @param  array<int, string>  $skipPrefixes
     * @return array<int, string>
     */
    private function extractBulletLines(array $lines, array $skipPrefixes = []): array
    {
        $result = [];
        foreach ($lines as $line) {
            $clean = trim($line);
            $lower = strtolower($clean);
            if ($clean === '' || in_array($lower, $skipPrefixes, true)) {
                continue;
            }
            $clean = (string) preg_replace('/^(?:Bahan Kajian:|Materi Pembelajaran:)\s*/i', '', $clean);
            $clean = (string) preg_replace('/^\d+\.\s*/', '', trim($clean));
            if ($clean !== '') {
                $result[] = $clean;
            }
        }

        return $result;
    }

    /**
     * @param  array<int, string>  $lines
     * @return array<int, array{text: string, is_penelitian: bool, is_pkm: bool}>
     */
    private function extractPustakaItems(array $lines): array
    {
        $items = [];
        foreach ($lines as $line) {
            $clean = trim($line);
            $lower = strtolower($clean);
            if ($clean === '' || in_array($lower, ['utama:', 'pendukung:', 'utama', 'pendukung'], true)) {
                continue;
            }
            $clean = (string) preg_replace('/^(?:Utama:|Pendukung:)\s*/i', '', $clean);
            $clean = (string) preg_replace('/^\d+\.\s*/', '', trim($clean));
            if ($clean !== '') {
                $items[] = [
                    'text' => $clean,
                    'is_penelitian' => false,
                    'is_pkm' => false,
                ];
            }
        }

        return $items;
    }

    private function extractWaktuFormula(string $text): ?string
    {
        if (preg_match('/(\((?:PB|Praktik Lapangan)[^)]*(?:\([^)]*\)[^)]*)*\))/i', $text, $m)) {
            return trim($m[1]);
        }

        return null;
    }

    private function parseBobot(string $raw): float
    {
        $clean = str_replace([',', '%', ' '], ['.', '', ''], trim($raw));

        return is_numeric($clean) ? round((float) $clean, 2) : 0.0;
    }

    private function singleLine(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
