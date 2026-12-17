<?php

namespace App\Services;

use App\Models\MkPengampu;
use App\Models\PenilaianKomponen;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class MkPengampuImportService
{
    /**
     * Normalisasi nama dosen untuk pencocokan deterministik (abaikan gelar, tanda baca, spasi berlebih, dan kapitalisasi).
     */
    public function normalizeName(string $raw): string
    {
        $value = $this->stripEmbeddedIdentifiers($raw);
        $value = str_replace("\u{00A0}", ' ', $value);
        $value = trim($value);

        if ($value === '') {
            return '';
        }

        // Di konvensi nama akademik Indonesia, koma pertama memisahkan nama inti dan gelar belakang.
        $commaPos = strpos($value, ',');
        if ($commaPos !== false) {
            $value = substr($value, 0, $commaPos);
        }

        $value = trim($value, " \t\n\r\0\x0B-/|:;()[]");

        // Hapus gelar depan secara berulang.
        $frontPattern = '/^(?:assoc\.?\s+prof\.?|asst\.?\s+prof\.?|k\.?\s*h\.?|prof|drg|drs|dra|dr|ir|hj|h|ns|apt|bdn)\.?(?:\s+|$)/iu';
        do {
            $previous = $value;
            $value = (string) preg_replace($frontPattern, '', $value);
            $value = trim($value);
        } while ($value !== $previous && $value !== '');

        // Hapus gelar belakang yang ditulis tanpa koma secara berulang.
        $backPattern = '/(?:\s+)(?:asean\s+eng\.?|s\.tr\.[a-z]+\.?|m\.tr\.[a-z]+\.?|a\.md(?:\.[a-z]+)?\.?|s\.(?:kom|t|si|pd|e|h|sos|kep|farm|gz|km|ak|ip|psi|ag|hum|pt|p|pi|ked|stat|mat|ds|ti|s\.t|st)\.?|m\.(?:kom|t|ti|cs|sc|si|pd|m|b\.a|h|ak|kep|kes|farm|psi|hum|ag|stat|eng|phil|a|s|sn)\.?|sp\.[a-z]+\.?|ph\.?d\.?|d\.phil\.?|b\.sc\.?|b\.eng\.?|mba|skom|mkom|skm|sst|ipm|ipu|ipp|cpa|cisa|ceh|mta|mos)$/iu';
        do {
            $previous = $value;
            $value = (string) preg_replace($backPattern, '', $value);
            $value = trim($value);
        } while ($value !== $previous && $value !== '');

        // Ganti tanda baca tersisa menjadi spasi, rapikan spasi, lalu huruf kecil.
        $value = (string) preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $value);
        $value = (string) preg_replace('/\s+/u', ' ', trim($value));

        return mb_strtolower($value, 'UTF-8');
    }

    /**
     * Ekstrak kandidat NUPTK/NIDN/NIK (8-20 digit) yang tertanam dalam teks nama dosen.
     */
    public function extractEmbeddedIdentifier(string $raw): ?string
    {
        if (preg_match('/(?:\b(?:nuptk|nidn|nik)\s*[:=\-]?\s*)?(\d{8,20})\b/i', $raw, $matches) === 1) {
            return $this->normalizeIdentifier($matches[1]);
        }

        return null;
    }

    /**
     * Normalisasi string NUPTK/NIDN/NIK; kembalikan null jika kosong atau placeholder dummy.
     */
    public function normalizeIdentifier(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '' || in_array(strtolower($trimmed), ['-', '--', 'null', 'n/a'], true)) {
            return null;
        }

        if (preg_match('/^dosen_/i', $trimmed) === 1) {
            return null;
        }

        $compact = (string) preg_replace('/[\s\-\.]+/', '', $trimmed);

        return $compact !== '' ? strtolower($compact) : null;
    }

    /**
     * Impor pemetaan dosen1..3 dari penilaian_komponens ke mk_pengampu.
     *
     * @return array{
     *     dry_run: bool,
     *     mapped: int,
     *     created: int,
     *     updated: int,
     *     unchanged: int,
     *     unmatched_count: int,
     *     ambiguous_count: int,
     *     unmatched_names: array<int, string>,
     *     ambiguous_names: array<int, array{name: string, candidates: array<int, string>}>,
     *     unmatched_entries: array<int, array{kode_mk: string, tahun_akademik: string, semester: string, kelas: string, slot: string, name: string}>,
     *     ambiguous_entries: array<int, array{kode_mk: string, tahun_akademik: string, semester: string, kelas: string, slot: string, name: string, candidates: array<int, string>}>
     * }
     */
    public function import(bool $dryRun = false): array
    {
        [$usersById, $usersByName, $usersByIdentifier] = $this->buildUserIndexes();

        $hasKelas = Schema::hasColumn('penilaian_komponens', 'kelas');
        $hasNik = Schema::hasColumn('penilaian_komponens', 'nik');

        $selectColumns = ['kode_mk', 'tahun_akademik', 'smt', 'dosen1', 'dosen2', 'dosen3'];
        if ($hasKelas) {
            $selectColumns[] = 'kelas';
        }
        if ($hasNik) {
            $selectColumns[] = 'nik';
        }

        // Sengaja tidak memilih kolom nim agar data mahasiswa tidak pernah dibaca maupun dilaporkan.
        $rows = PenilaianKomponen::query()
            ->select($selectColumns)
            ->distinct()
            ->orderBy('kode_mk')
            ->orderBy('tahun_akademik')
            ->orderBy('smt')
            ->get();

        /** @var array<string, array{user_id: int, kode_mk: string, tahun_akademik: string, semester: string, kelas: string, is_koordinator: bool}> $resolvedAssignments */
        $resolvedAssignments = [];
        $unmatchedEntries = [];
        $ambiguousEntries = [];
        $seenUnmatchedKeys = [];
        $seenAmbiguousKeys = [];

        foreach ($rows as $row) {
            $kodeMk = trim((string) ($row->kode_mk ?? ''));
            $tahunAkademik = trim((string) ($row->tahun_akademik ?? ''));
            $semester = trim((string) ($row->smt ?? ''));
            $kelas = $hasKelas ? trim((string) ($row->kelas ?? '')) : '';
            $kelas = $kelas !== '' ? $kelas : 'REG';

            if ($kodeMk === '' || $tahunAkademik === '' || $semester === '') {
                continue;
            }

            $rowIdentifier = $hasNik ? $this->normalizeIdentifier($row->nik) : null;

            $slots = [
                'dosen1' => ['value' => $row->dosen1, 'is_koordinator' => true],
                'dosen2' => ['value' => $row->dosen2, 'is_koordinator' => false],
                'dosen3' => ['value' => $row->dosen3, 'is_koordinator' => false],
            ];

            foreach ($slots as $slotName => $slotData) {
                $rawName = $this->cleanRawDosenValue($slotData['value']);
                if ($rawName === null) {
                    continue;
                }

                $resolution = $this->resolveUser(
                    $rawName,
                    $slotName === 'dosen1' ? $rowIdentifier : null,
                    $usersByName,
                    $usersByIdentifier
                );

                if ($resolution['status'] === 'mapped') {
                    $userId = $resolution['user_id'];
                    $assignmentKey = implode('|', [$userId, $kodeMk, $tahunAkademik, $semester, $kelas]);

                    if (! isset($resolvedAssignments[$assignmentKey])) {
                        $resolvedAssignments[$assignmentKey] = [
                            'user_id' => $userId,
                            'kode_mk' => $kodeMk,
                            'tahun_akademik' => $tahunAkademik,
                            'semester' => $semester,
                            'kelas' => $kelas,
                            'is_koordinator' => $slotData['is_koordinator'],
                        ];
                    } elseif ($slotData['is_koordinator']) {
                        $resolvedAssignments[$assignmentKey]['is_koordinator'] = true;
                    }

                    continue;
                }

                $entryKey = implode('|', [$kodeMk, $tahunAkademik, $semester, $kelas, $slotName, mb_strtolower($rawName, 'UTF-8')]);

                if ($resolution['status'] === 'ambiguous') {
                    if (! isset($seenAmbiguousKeys[$entryKey])) {
                        $seenAmbiguousKeys[$entryKey] = true;
                        $candidateLabels = $this->formatCandidateLabels($resolution['candidate_ids'], $usersById);
                        $ambiguousEntries[] = [
                            'kode_mk' => $kodeMk,
                            'tahun_akademik' => $tahunAkademik,
                            'semester' => $semester,
                            'kelas' => $kelas,
                            'slot' => $slotName,
                            'name' => $rawName,
                            'candidates' => $candidateLabels,
                        ];
                    }

                    continue;
                }

                if (! isset($seenUnmatchedKeys[$entryKey])) {
                    $seenUnmatchedKeys[$entryKey] = true;
                    $unmatchedEntries[] = [
                        'kode_mk' => $kodeMk,
                        'tahun_akademik' => $tahunAkademik,
                        'semester' => $semester,
                        'kelas' => $kelas,
                        'slot' => $slotName,
                        'name' => $rawName,
                    ];
                }
            }
        }

        $created = 0;
        $updated = 0;
        $unchanged = 0;

        foreach ($resolvedAssignments as $assignment) {
            $existing = MkPengampu::query()
                ->where('user_id', $assignment['user_id'])
                ->where('kode_mk', $assignment['kode_mk'])
                ->where('tahun_akademik', $assignment['tahun_akademik'])
                ->where('semester', $assignment['semester'])
                ->where('kelas', $assignment['kelas'])
                ->first();

            if (! $existing) {
                $created++;
                if (! $dryRun) {
                    MkPengampu::create($assignment);
                }

                continue;
            }

            if ($assignment['is_koordinator'] && ! $existing->is_koordinator) {
                $updated++;
                if (! $dryRun) {
                    $existing->update(['is_koordinator' => true]);
                }

                continue;
            }

            $unchanged++;
        }

        $unmatchedNames = array_values(array_unique(array_map(
            static fn (array $entry): string => $entry['name'],
            $unmatchedEntries
        )));
        sort($unmatchedNames);

        $ambiguousByName = [];
        foreach ($ambiguousEntries as $entry) {
            if (! isset($ambiguousByName[$entry['name']])) {
                $ambiguousByName[$entry['name']] = [
                    'name' => $entry['name'],
                    'candidates' => $entry['candidates'],
                ];
            }
        }
        ksort($ambiguousByName);

        return [
            'dry_run' => $dryRun,
            'mapped' => count($resolvedAssignments),
            'created' => $created,
            'updated' => $updated,
            'unchanged' => $unchanged,
            'unmatched_count' => count($unmatchedEntries),
            'ambiguous_count' => count($ambiguousEntries),
            'unmatched_names' => $unmatchedNames,
            'ambiguous_names' => array_values($ambiguousByName),
            'unmatched_entries' => $unmatchedEntries,
            'ambiguous_entries' => $ambiguousEntries,
        ];
    }

    /**
     * @return array{
     *     0: array<int, User>,
     *     1: array<string, array<int, int>>,
     *     2: array<string, array<int, int>>
     * }
     */
    private function buildUserIndexes(): array
    {
        $hasNuptkColumn = Schema::hasTable('dosen_profils') && Schema::hasColumn('dosen_profils', 'nuptk');
        $users = User::query()->with('profil')->orderBy('id')->get();

        $usersById = [];
        $usersByName = [];
        $usersByIdentifier = [];

        foreach ($users as $user) {
            if ($this->isDummyDosenUser($user)) {
                continue;
            }

            $usersById[$user->id] = $user;

            $normalizedName = $this->normalizeName((string) $user->name);
            if ($normalizedName !== '') {
                $usersByName[$normalizedName][] = $user->id;
            }

            $profil = $user->profil;
            if (! $profil) {
                continue;
            }

            $rawIdentifiers = [
                $profil->nidn ?? null,
                $profil->nik ?? null,
            ];

            if ($hasNuptkColumn) {
                $rawIdentifiers[] = $profil->nuptk ?? null;
            }

            foreach ($rawIdentifiers as $rawId) {
                $normalizedId = $this->normalizeIdentifier($rawId !== null ? (string) $rawId : null);
                if ($normalizedId !== null) {
                    $usersByIdentifier[$normalizedId][] = $user->id;
                }
            }
        }

        foreach ($usersByName as $key => $ids) {
            $usersByName[$key] = array_values(array_unique($ids));
        }

        foreach ($usersByIdentifier as $key => $ids) {
            $usersByIdentifier[$key] = array_values(array_unique($ids));
        }

        return [$usersById, $usersByName, $usersByIdentifier];
    }

    private function isDummyDosenUser(User $user): bool
    {
        $profil = $user->profil;
        if (! $profil) {
            return false;
        }

        $nik = (string) ($profil->nik ?? '');
        $nidn = (string) ($profil->nidn ?? '');

        return preg_match('/^dosen_/i', $nik) === 1 || preg_match('/^dosen_/i', $nidn) === 1;
    }

    /**
     * @param  array<string, array<int, int>>  $usersByName
     * @param  array<string, array<int, int>>  $usersByIdentifier
     * @return array{status: 'mapped', user_id: int}|array{status: 'unmatched'}|array{status: 'ambiguous', candidate_ids: array<int, int>}
     */
    private function resolveUser(
        string $rawName,
        ?string $rowIdentifier,
        array $usersByName,
        array $usersByIdentifier
    ): array {
        $embeddedIdentifier = $this->extractEmbeddedIdentifier($rawName);
        $normalizedName = $this->normalizeName($rawName);
        $nameMatches = $normalizedName !== '' ? ($usersByName[$normalizedName] ?? []) : [];

        // 1. Jika teks dosen mengandung NUPTK/NIDN eksplisit, utamakan pencocokan pengenal tersebut.
        if ($embeddedIdentifier !== null) {
            $idMatches = $usersByIdentifier[$embeddedIdentifier] ?? [];

            if (count($idMatches) > 1) {
                return ['status' => 'ambiguous', 'candidate_ids' => $idMatches];
            }

            if (count($idMatches) === 1) {
                $matchedId = $idMatches[0];
                // Jika teks juga berisi nama yang jelas menunjuk user lain, tandai ambigu alih-alih menebak.
                if (count($nameMatches) > 0 && ! in_array($matchedId, $nameMatches, true)) {
                    return [
                        'status' => 'ambiguous',
                        'candidate_ids' => array_values(array_unique(array_merge($idMatches, $nameMatches))),
                    ];
                }

                return ['status' => 'mapped', 'user_id' => $matchedId];
            }
        }

        // 2. Pencocokan nama ternormalisasi.
        if (count($nameMatches) === 1) {
            return ['status' => 'mapped', 'user_id' => $nameMatches[0]];
        }

        if (count($nameMatches) > 1) {
            // Disambiguasi nama ganda hanya bila NUPTK/NIK baris cocok tepat ke satu kandidat nama.
            if ($rowIdentifier !== null) {
                $rowIdMatches = $usersByIdentifier[$rowIdentifier] ?? [];
                $intersection = array_values(array_intersect($nameMatches, $rowIdMatches));

                if (count($intersection) === 1) {
                    return ['status' => 'mapped', 'user_id' => $intersection[0]];
                }
            }

            return ['status' => 'ambiguous', 'candidate_ids' => $nameMatches];
        }

        return ['status' => 'unmatched'];
    }

    private function stripEmbeddedIdentifiers(string $raw): string
    {
        $cleaned = (string) preg_replace('/\b(?:nuptk|nidn|nik)\s*[:=\-]?\s*\d{8,20}\b/i', ' ', $raw);
        $cleaned = (string) preg_replace('/\b\d{8,20}\b/', ' ', $cleaned);
        $cleaned = (string) preg_replace('/[\(\[\{]\s*[\)\]\}]/', ' ', $cleaned);

        return $cleaned;
    }

    private function cleanRawDosenValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '' || in_array(strtolower($trimmed), ['-', '--', 'null', 'n/a', 'none'], true)) {
            return null;
        }

        return $trimmed;
    }

    /**
     * @param  array<int, int>  $candidateIds
     * @param  array<int, User>  $usersById
     * @return array<int, string>
     */
    private function formatCandidateLabels(array $candidateIds, array $usersById): array
    {
        $labels = [];
        foreach ($candidateIds as $id) {
            if (isset($usersById[$id])) {
                $labels[] = $usersById[$id]->name.' (ID '.$id.')';
            }
        }

        return $labels;
    }
}
