<?php

namespace App\Services;

use App\Models\BahanKajian;
use App\Models\BkMk;
use App\Models\Cpl;
use App\Models\CplBk;
use App\Models\CplBkMk;
use App\Models\CplMk;
use App\Models\CplPl;
use App\Models\Cpmk;
use App\Models\Kurikulum;
use App\Models\MataKuliah;
use App\Models\PemetaanMkCplCpmk;
use App\Models\Prodi;
use App\Models\ProfilLulusan;
use App\Models\RelasiCapaian;
use App\Models\SubCpmk;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use RuntimeException;

class KurikulumHtmlImporter
{
    /**
     * Parsing seluruh data OBE dari berkas HTML Kurikulum-OBE-SI-Step1-6_v3.html.
     *
     * @return array{
     *     pl: array<int, array{kode: string, deskripsi: string, profesi: string}>,
     *     cpl: array<int, array{kode: string, deskripsi: string}>,
     *     cpl_pl: array<int, array{kode_cpl: string, kode_pl: string}>,
     *     bk: array<int, array{kode: string, nama: string}>,
     *     cpl_bk: array<int, array{kode_bk: string, kode_cpl: string}>,
     *     data: array<string, mixed>
     * }
     */
    public function parseHtml(string $html): array
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $prevUseErrors = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        $xpath = new DOMXPath($dom);
        $tables = $xpath->query('//table');

        if (! $tables || $tables->length < 4) {
            throw new RuntimeException('Struktur tabel HTML kurikulum tidak lengkap (minimal 4 tabel statis PL/CPL/CPL-PL/BK-CPL).');
        }

        $plList = $this->parsePlTable($xpath, $tables->item(0));
        $cplList = $this->parseCplTable($xpath, $tables->item(1));
        $cplPlList = $this->parseCplPlTable($xpath, $tables->item(2));
        [$bkList, $cplBkList] = $this->parseBkCplTable($xpath, $tables->item(3));

        if (! preg_match('/const\s+DATA\s*=\s*(\{.*?\});/s', $html, $matches)) {
            throw new RuntimeException('Blok JSON "const DATA = {...};" tidak ditemukan di berkas HTML kurikulum.');
        }

        $decoded = json_decode($matches[1], true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Gagal mendekode JSON DATA dari berkas HTML kurikulum: '.json_last_error_msg());
        }

        return [
            'pl' => $plList,
            'cpl' => $cplList,
            'cpl_pl' => $cplPlList,
            'bk' => $bkList,
            'cpl_bk' => $cplBkList,
            'data' => $decoded,
        ];
    }

    /**
     * Impor kurikulum dari path berkas HTML.
     *
     * @param  array<int, string>  $onlyKodeMk
     * @param  array<string, int>  $sksOverrides
     * @return array<string, int>
     */
    public function importFromFile(
        string $path,
        ?Kurikulum $kurikulum = null,
        array $onlyKodeMk = [],
        array $sksOverrides = []
    ): array {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException("Berkas HTML kurikulum tidak ditemukan atau tidak dapat dibaca: {$path}");
        }

        $html = file_get_contents($path);
        if ($html === false) {
            throw new RuntimeException("Gagal membaca berkas: {$path}");
        }

        return $this->importFromHtml($html, $kurikulum, $onlyKodeMk, $sksOverrides);
    }

    /**
     * Impor kurikulum dari string HTML secara idempoten ke tabel OBE SimpOBE.
     *
     * @param  array<int, string>  $onlyKodeMk
     * @param  array<string, int>  $sksOverrides
     * @return array<string, int>
     */
    public function importFromHtml(
        string $html,
        ?Kurikulum $kurikulum = null,
        array $onlyKodeMk = [],
        array $sksOverrides = []
    ): array {
        $parsed = $this->parseHtml($html);
        $kurikulum = $kurikulum
            ?? Kurikulum::where('is_aktif', true)->first()
            ?? Kurikulum::first()
            ?? Kurikulum::create([
                'nama_kurikulum' => 'Kurikulum OBE S1 Sistem Informasi UNDA',
                'tahun' => 2025,
                'is_aktif' => true,
            ]);

        $prodiName = Prodi::currentName();
        $filterCodes = array_values(array_filter(array_map(
            fn (string $code): string => strtoupper(trim($code)),
            $onlyKodeMk
        )));

        $counts = [
            'pl' => 0,
            'cpl' => 0,
            'cpl_pl' => 0,
            'bk' => 0,
            'cpl_bk' => 0,
            'mk' => 0,
            'bk_mk' => 0,
            'cpl_mk' => 0,
            'cpl_bk_mk' => 0,
            'cpmk' => 0,
            'sub_cpmk' => 0,
            'relasi' => 0,
        ];

        $hasCol = function (string $table, string $column): bool {
            static $cache = [];
            $key = "{$table}.{$column}";
            if (! array_key_exists($key, $cache)) {
                $cache[$key] = Schema::hasColumn($table, $column);
            }

            return $cache[$key];
        };

        $scopeAttrs = function (string $table, array $attrs) use ($hasCol, $kurikulum, $prodiName): array {
            if ($hasCol($table, 'kurikulum_id')) {
                $attrs['kurikulum_id'] = $kurikulum->id;
            }
            if ($hasCol($table, 'prodi')) {
                $attrs['prodi'] = $prodiName;
            }

            return $attrs;
        };

        DB::transaction(function () use ($parsed, $kurikulum, $filterCodes, $sksOverrides, $hasCol, $scopeAttrs, &$counts): void {
            foreach ($parsed['pl'] as $pl) {
                ProfilLulusan::updateOrCreate(
                    $hasCol('profil_lulusan', 'kurikulum_id')
                        ? ['kurikulum_id' => $kurikulum->id, 'kode_pl' => $pl['kode']]
                        : ['kode_pl' => $pl['kode']],
                    $scopeAttrs('profil_lulusan', [
                        'deskripsi_pl' => $pl['deskripsi'],
                        'profesi' => $pl['profesi'],
                    ])
                );
                $counts['pl']++;
            }

            foreach ($parsed['cpl'] as $cpl) {
                Cpl::updateOrCreate(
                    $hasCol('cpl_prodi', 'kurikulum_id')
                        ? ['kurikulum_id' => $kurikulum->id, 'kode_cpl' => $cpl['kode']]
                        : ['kode_cpl' => $cpl['kode']],
                    $scopeAttrs('cpl_prodi', [
                        'deskripsi_cpl' => $cpl['deskripsi'],
                    ])
                );
                $counts['cpl']++;
            }

            foreach ($parsed['cpl_pl'] as $pair) {
                CplPl::firstOrCreate($scopeAttrs('cpl_pl', [
                    'kode_cpl' => $pair['kode_cpl'],
                    'kode_pl' => $pair['kode_pl'],
                ]));
                $counts['cpl_pl']++;
            }

            foreach ($parsed['bk'] as $bk) {
                BahanKajian::updateOrCreate(
                    $hasCol('bahan_kajian', 'kurikulum_id')
                        ? ['kurikulum_id' => $kurikulum->id, 'kode_bk' => $bk['kode']]
                        : ['kode_bk' => $bk['kode']],
                    $scopeAttrs('bahan_kajian', [
                        'bahan_kajian' => $bk['nama'],
                        'deskripsi' => $bk['nama'],
                        'knowledge_area' => 'Sistem Informasi',
                    ])
                );
                $counts['bk']++;
            }

            foreach ($parsed['cpl_bk'] as $pair) {
                CplBk::firstOrCreate($scopeAttrs('cpl_bk', [
                    'kode_bk' => $pair['kode_bk'],
                    'kode_cpl' => $pair['kode_cpl'],
                ]));
                $counts['cpl_bk']++;
            }

            $step1ByKode = $this->indexByKode($parsed['data']['step1'] ?? []);
            $step2ByKode = $this->indexByKode($parsed['data']['step2'] ?? []);
            $step5ByKode = $this->indexByKode($parsed['data']['step5'] ?? []);
            $step6ByKode = $this->indexByKode($parsed['data']['step6'] ?? []);

            $allKodes = array_keys($step1ByKode);
            $selectedKodes = empty($filterCodes)
                ? $allKodes
                : array_values(array_filter($allKodes, fn (string $k): bool => in_array(strtoupper($k), $filterCodes, true)));

            foreach ($selectedKodes as $kodeMk) {
                $s1 = $step1ByKode[$kodeMk];
                $s2 = $step2ByKode[$kodeMk] ?? [];
                $s5 = $step5ByKode[$kodeMk] ?? [];
                $s6 = $step6ByKode[$kodeMk] ?? [];

                $sks = $sksOverrides[$kodeMk] ?? $this->inferDefaultSks($kodeMk);
                $smt = max(1, (int) ($s1['smt'] ?? 1));
                $isMbkm = str_starts_with(strtoupper($kodeMk), 'SIM36G');

                $mkAttrs = [
                    'nama_mk' => trim((string) ($s1['nama'] ?? $kodeMk)),
                    'sks' => $sks,
                    'smt' => $smt,
                    'sks_teori' => $isMbkm ? 0 : $sks,
                    'sks_praktik' => $isMbkm ? $sks : 0,
                    'is_pilihan' => str_starts_with(strtoupper($kodeMk), 'SIM'),
                ];
                if ($hasCol('mata_kuliah', 'kategori_pembelajaran')) {
                    $mkAttrs['kategori_pembelajaran'] = $isMbkm ? 'mbkm_magang' : 'reguler';
                }

                MataKuliah::updateOrCreate(
                    $hasCol('mata_kuliah', 'kurikulum_id')
                        ? ['kurikulum_id' => $kurikulum->id, 'kode_mk' => $kodeMk]
                        : ['kode_mk' => $kodeMk],
                    $scopeAttrs('mata_kuliah', $mkAttrs)
                );
                $counts['mk']++;

                $bks = array_values(array_filter([
                    trim((string) ($s1['bk1'] ?? '')),
                    trim((string) ($s1['bk2'] ?? '')),
                ]));

                foreach ($bks as $kodeBk) {
                    BkMk::firstOrCreate($scopeAttrs('bk_mk', [
                        'kode_mk' => $kodeMk,
                        'kode_bk' => $kodeBk,
                    ]));
                    $counts['bk_mk']++;
                }

                $cpls = array_values(array_filter([
                    trim((string) ($s2['c1'] ?? '')),
                    trim((string) ($s2['c2'] ?? '')),
                    trim((string) ($s2['c3'] ?? '')),
                ]));

                foreach ($cpls as $kodeCpl) {
                    CplMk::firstOrCreate($scopeAttrs('cpl_mk', [
                        'kode_cpl' => $kodeCpl,
                        'kode_mk' => $kodeMk,
                    ]));
                    $counts['cpl_mk']++;

                    foreach ($bks as $kodeBk) {
                        CplBkMk::firstOrCreate($scopeAttrs('cpl_bk_mk', [
                            'kode_bk' => $kodeBk,
                            'kode_cpl' => $kodeCpl,
                            'kode_mk' => $kodeMk,
                        ]));
                        $counts['cpl_bk_mk']++;
                    }
                }

                $cpmkToCpl = [];
                foreach ($s5['cpmk'] ?? [] as $cpmkItem) {
                    $kodeCpmk = trim((string) ($cpmkItem['code'] ?? ''));
                    $kodeCpl = trim((string) ($cpmkItem['cpl'] ?? ''));
                    $teksCpmk = trim((string) ($cpmkItem['text'] ?? ''));

                    if ($kodeCpmk === '' || $teksCpmk === '') {
                        continue;
                    }

                    Cpmk::updateOrCreate(
                        $hasCol('cpmk', 'kurikulum_id')
                            ? ['kurikulum_id' => $kurikulum->id, 'kode_cpmk' => $kodeCpmk]
                            : ['kode_cpmk' => $kodeCpmk],
                        $scopeAttrs('cpmk', [
                            'deskripsi_cpmk' => $teksCpmk,
                        ])
                    );
                    $counts['cpmk']++;

                    if ($kodeCpl !== '') {
                        $cpmkToCpl[$kodeCpmk] = $kodeCpl;

                        PemetaanMkCplCpmk::firstOrCreate($scopeAttrs('pemetaan_mk_cpl_cpmk', [
                            'kode_mk' => $kodeMk,
                            'kode_cpl' => $kodeCpl,
                            'kode_cpmk' => $kodeCpmk,
                        ]));

                        if (Schema::hasTable('cpl_cpmk')) {
                            $exists = DB::table('cpl_cpmk')
                                ->where('kode_mk', $kodeMk)
                                ->where('kode_cpl', $kodeCpl)
                                ->where('kode_cpmk', $kodeCpmk)
                                ->exists();

                            if (! $exists) {
                                $row = $scopeAttrs('cpl_cpmk', [
                                    'kode_mk' => $kodeMk,
                                    'kode_cpl' => $kodeCpl,
                                    'kode_cpmk' => $kodeCpmk,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                                DB::table('cpl_cpmk')->insert($row);
                            }
                        }
                    }
                }

                foreach ($s6['sub'] ?? [] as $subItem) {
                    $kodeSub = trim((string) ($subItem['code'] ?? ''));
                    $teksSub = trim((string) ($subItem['text'] ?? ''));

                    if ($kodeSub === '' || $teksSub === '') {
                        continue;
                    }

                    SubCpmk::updateOrCreate(
                        $hasCol('sub_cpmk', 'kurikulum_id')
                            ? ['kurikulum_id' => $kurikulum->id, 'kode_sub_cpmk' => $kodeSub]
                            : ['kode_sub_cpmk' => $kodeSub],
                        $scopeAttrs('sub_cpmk', [
                            'uraian_sub_cpmk' => $teksSub,
                            'materi_pembelajaran' => '',
                        ])
                    );
                    $counts['sub_cpmk']++;

                    $parentCpmk = $this->extractParentCpmkCode($kodeSub, array_keys($cpmkToCpl));
                    $parentCpl = $parentCpmk ? ($cpmkToCpl[$parentCpmk] ?? ($cpls[0] ?? null)) : ($cpls[0] ?? null);

                    if ($parentCpmk && $parentCpl) {
                        RelasiCapaian::firstOrCreate($scopeAttrs('relasi_capaian', [
                            'kode_mk' => $kodeMk,
                            'kode_cpl' => $parentCpl,
                            'kode_cpmk' => $parentCpmk,
                            'kode_sub_cpmk' => $kodeSub,
                        ]));
                        $counts['relasi']++;
                    }
                }
            }
        });

        return $counts;
    }

    /**
     * @return array<int, array{kode: string, deskripsi: string, profesi: string}>
     */
    private function parsePlTable(DOMXPath $xpath, DOMElement $table): array
    {
        $rows = [];
        foreach ($xpath->query('.//tr', $table) as $index => $tr) {
            if ($index === 0) {
                continue;
            }
            $tds = $xpath->query('./td', $tr);
            if (! $tds || $tds->length < 4) {
                continue;
            }
            $kode = $this->cleanText($tds->item(1)->textContent);
            if ($kode === '') {
                continue;
            }
            $rows[] = [
                'kode' => $kode,
                'deskripsi' => $this->cleanText($tds->item(2)->textContent),
                'profesi' => $this->cleanText($tds->item(3)->textContent),
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array{kode: string, deskripsi: string}>
     */
    private function parseCplTable(DOMXPath $xpath, DOMElement $table): array
    {
        $rows = [];
        foreach ($xpath->query('.//tr', $table) as $index => $tr) {
            if ($index === 0) {
                continue;
            }
            $tds = $xpath->query('./td', $tr);
            if (! $tds || $tds->length < 3) {
                continue;
            }
            $kode = $this->cleanText($tds->item(1)->textContent);
            if ($kode === '') {
                continue;
            }

            /** @var DOMElement $descCell */
            $descCell = $tds->item(2)->cloneNode(true);
            $badgeNodes = [];
            foreach ($xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " lvtag ")]', $descCell) as $badge) {
                $badgeNodes[] = $badge;
            }
            foreach ($badgeNodes as $badge) {
                $badge->parentNode?->removeChild($badge);
            }

            $rows[] = [
                'kode' => $kode,
                'deskripsi' => $this->cleanText($descCell->textContent),
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array{kode_cpl: string, kode_pl: string}>
     */
    private function parseCplPlTable(DOMXPath $xpath, DOMElement $table): array
    {
        $headers = [];
        $rows = $xpath->query('.//tr', $table);
        if (! $rows || $rows->length === 0) {
            return [];
        }

        foreach ($xpath->query('./th', $rows->item(0)) as $colIdx => $th) {
            if ($colIdx >= 2) {
                $headers[$colIdx] = $this->cleanText($th->textContent);
            }
        }

        $pairs = [];
        for ($i = 1; $i < $rows->length; $i++) {
            $tds = $xpath->query('./td', $rows->item($i));
            if (! $tds || $tds->length < 3) {
                continue;
            }
            $kodeCpl = $this->cleanText($tds->item(0)->textContent);
            foreach ($headers as $colIdx => $kodePl) {
                if ($colIdx < $tds->length && str_contains($tds->item($colIdx)->textContent, '✔')) {
                    $pairs[] = ['kode_cpl' => $kodeCpl, 'kode_pl' => $kodePl];
                }
            }
        }

        return $pairs;
    }

    /**
     * @return array{0: array<int, array{kode: string, nama: string}>, 1: array<int, array{kode_bk: string, kode_cpl: string}>}
     */
    private function parseBkCplTable(DOMXPath $xpath, DOMElement $table): array
    {
        $headers = [];
        $rows = $xpath->query('.//tr', $table);
        if (! $rows || $rows->length === 0) {
            return [[], []];
        }

        foreach ($xpath->query('./th', $rows->item(0)) as $colIdx => $th) {
            if ($colIdx >= 1) {
                $headers[$colIdx] = $this->cleanText($th->textContent);
            }
        }

        $bks = [];
        $pairs = [];

        for ($i = 1; $i < $rows->length; $i++) {
            $tds = $xpath->query('./td', $rows->item($i));
            if (! $tds || $tds->length < 2) {
                continue;
            }
            $rawBk = $this->cleanText($tds->item(0)->textContent);
            if (! preg_match('/^(BK\d+)\s*(.+)$/i', $rawBk, $m)) {
                continue;
            }
            $kodeBk = strtoupper($m[1]);
            $namaBk = trim($m[2]);

            $bks[] = ['kode' => $kodeBk, 'nama' => $namaBk];

            foreach ($headers as $colIdx => $kodeCpl) {
                if ($colIdx < $tds->length && str_contains($tds->item($colIdx)->textContent, '✔')) {
                    $pairs[] = ['kode_bk' => $kodeBk, 'kode_cpl' => $kodeCpl];
                }
            }
        }

        return [$bks, $pairs];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, array<string, mixed>>
     */
    private function indexByKode(array $items): array
    {
        $indexed = [];
        foreach ($items as $item) {
            $kode = trim((string) ($item['kode'] ?? ''));
            if ($kode !== '') {
                $indexed[$kode] = $item;
            }
        }

        return $indexed;
    }

    /**
     * @param  array<int, string>  $knownCpmks
     */
    private function extractParentCpmkCode(string $subCode, array $knownCpmks): ?string
    {
        foreach ($knownCpmks as $cpmkCode) {
            if (str_contains($subCode, $cpmkCode)) {
                return $cpmkCode;
            }
        }

        if (preg_match('/(CPMK\d+-[A-Z0-9]+)/i', $subCode, $m)) {
            return $m[1];
        }

        return $knownCpmks[0] ?? null;
    }

    private function inferDefaultSks(string $kodeMk): int
    {
        return str_starts_with(strtoupper($kodeMk), 'SIM36G') ? 4 : 3;
    }

    private function cleanText(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
