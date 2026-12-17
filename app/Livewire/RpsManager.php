<?php

namespace App\Livewire;

use App\Models\BahanKajian;
use App\Models\BkMk;
use App\Models\DosenProfil;
use App\Models\Fakultas;
use App\Models\Kurikulum;
use App\Models\MataKuliah;
use App\Models\MetodePenilaian;
use App\Models\Prodi;
use App\Models\RelasiCapaian;
use App\Models\Rps;
use App\Models\RpsDetail;
use App\Models\RpsTugas;
use App\Models\RpsUjian;
use App\Models\SubCpmk;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class RpsManager extends Component
{
    use AuthorizesRequests, WithFileUploads;

    public ?int $rpsId = null;

    // Excel & AI Prompt Properties
    public $file_import_rps;

    public $showPromptModal = false;

    public $showGuideModal = false;

    public $generatedPrompt = '';

    // Basic Info
    public $kode_mk;

    public $koordinator_id;

    public $deskripsi;

    public $bahan_kajian = [];

    public $pustaka = [
        ['text' => '', 'is_penelitian' => false, 'is_pkm' => false],
    ];

    public $integrasi_penelitian = false;

    public $integrasi_pkm = false;

    public $subCpmkMaterialsMap = [];

    public $is_manual_bahan_kajian = false;

    public $manual_bahan_kajian = '';

    public $pengampu_ids = [];

    public $prasyarat_kode_mk;

    public $user_id;

    public $tahun_ajaran = '2025/2026';

    // Search properties for Live Search
    public $searchMk = '';

    public $searchKoordinator = '';

    public $searchPrasyarat = '';

    public $searchDosen = []; // For weekly plans indexed search

    public $searchDosenPengampu = ''; // For main pengampu selection

    public $searchUtsPembuat = [];

    public $searchUasPembuat = [];

    // Rencana Program Pembelajaran
    public $startDate;

    public $classCount = 1;

    public $classSchedules = [
        ['name' => 'A', 'day_offset' => 0, 'start_time' => '08:00', 'end_time' => '09:40', 'ruang' => ''],
        ['name' => 'B', 'day_offset' => 1, 'start_time' => '08:00', 'end_time' => '09:40', 'ruang' => ''],
        ['name' => 'C', 'day_offset' => 2, 'start_time' => '08:00', 'end_time' => '09:40', 'ruang' => ''],
        ['name' => 'D', 'day_offset' => 3, 'start_time' => '08:00', 'end_time' => '09:40', 'ruang' => ''],
        ['name' => 'E', 'day_offset' => 4, 'start_time' => '08:00', 'end_time' => '09:40', 'ruang' => ''],
    ];

    public $weeklyPlans = [];

    public $isiDummy = false;

    public $metodePenilaianMappings = [];

    // Rencana Tugas
    public $tasks = [];

    // Rencana Praktik (keyed by pertemuan)
    public $praktikPlans = [];

    // Rencana sederhana: Quiz, MBKM, Partisipasi (keyed by pertemuan, value = deskripsi string)
    public $quizPlans = [];

    public $mbkmPlans = [];

    public $partisipasiPlans = [];

    // Rancangan Soal Ujian (single object per tipe)
    public $utsData = ['tujuan' => '', 'ruang_lingkup' => '', 'soal' => []];

    public $uasData = ['tujuan' => '', 'ruang_lingkup' => '', 'soal' => []];

    public function mount(?int $id = null)
    {
        if ($id) {
            $rps = Rps::with(['pengampu', 'details', 'tugas', 'ujian', 'mataKuliah', 'koordinator'])->findOrFail($id);
            $this->authorize('update', $rps);
            $this->rpsId = $rps->id;
            $this->kode_mk = $rps->kode_mk;
            $this->koordinator_id = $rps->koordinator_id;
            $this->deskripsi = $rps->deskripsi;
            if (! $this->deskripsi && $rps->mataKuliah) {
                $this->deskripsi = $rps->mataKuliah->deskripsi;
            }

            $subCpmkMaterials = $this->getSubCpmkMaterials();
            $savedBahanKajian = $rps->bahan_kajian ?? [];

            $matchesSubCpmk = true;
            if (count($savedBahanKajian) !== count($subCpmkMaterials)) {
                $matchesSubCpmk = false;
            } else {
                foreach ($savedBahanKajian as $idx => $val) {
                    if (! isset($subCpmkMaterials[$idx]) || $val !== $subCpmkMaterials[$idx]) {
                        $matchesSubCpmk = false;
                        break;
                    }
                }
            }

            if (! $matchesSubCpmk && count($savedBahanKajian) === 1 && (str_contains($savedBahanKajian[0] ?? '', '<') || ! in_array($savedBahanKajian[0] ?? '', $subCpmkMaterials))) {
                $this->is_manual_bahan_kajian = true;
                $this->manual_bahan_kajian = $savedBahanKajian[0] ?? '';
                $this->bahan_kajian = [];
            } else {
                $this->is_manual_bahan_kajian = false;
                $cleanList = [];
                foreach ($savedBahanKajian as $val) {
                    $normalized = preg_replace('/<\/(p|li|div)>/i', '|||', $val);
                    $normalized = preg_replace('/<(br\s*\/?)>/i', '|||', $normalized);
                    $clean = strip_tags($normalized);
                    $clean = html_entity_decode($clean);
                    $clean = str_replace("\xc2\xa0", ' ', $clean);
                    $clean = str_replace('&nbsp;', ' ', $clean);
                    $parts = explode('|||', $clean);
                    foreach ($parts as $p) {
                        $p = trim($p);
                        if ($p !== '' && $p !== '-') {
                            $cleanList[] = $p;
                        }
                    }
                }
                $this->bahan_kajian = array_values(array_unique($cleanList));
            }
            $rawPustaka = $rps->pustaka ?? [];
            if (is_string($rawPustaka)) {
                $decoded = json_decode($rawPustaka, true);
                $rawPustaka = is_array($decoded) ? $decoded : [$rawPustaka];
            }
            if (! is_array($rawPustaka)) {
                $rawPustaka = [];
            }
            $this->pustaka = [];
            foreach ($rawPustaka as $item) {
                if (is_array($item)) {
                    $txt = $item['text'] ?? $item['judul'] ?? '';
                    $isPen = ! empty($item['is_penelitian']) || str_contains($txt, 'Hasil Penelitian');
                    $isPkm = ! empty($item['is_pkm']) || str_contains($txt, 'Hasil PkM');
                    $cleanText = trim(str_replace(['[Hasil Penelitian]', '(Hasil Penelitian)', '[Hasil PkM]', '(Hasil PkM)', '[Hasil Penelitian, Hasil PkM]'], '', $txt));
                    $this->pustaka[] = [
                        'text' => $cleanText,
                        'is_penelitian' => $isPen,
                        'is_pkm' => $isPkm,
                    ];
                } else {
                    $txt = (string) $item;
                    $isPen = str_contains($txt, 'Hasil Penelitian');
                    $isPkm = str_contains($txt, 'Hasil PkM');
                    $cleanText = trim(str_replace(['[Hasil Penelitian]', '(Hasil Penelitian)', '[Hasil PkM]', '(Hasil PkM)', '[Hasil Penelitian, Hasil PkM]'], '', $txt));
                    $this->pustaka[] = [
                        'text' => $cleanText,
                        'is_penelitian' => $isPen,
                        'is_pkm' => $isPkm,
                    ];
                }
            }
            if ($rps->integrasi_penelitian && ! empty($this->pustaka) && ! collect($this->pustaka)->contains('is_penelitian', true)) {
                $this->pustaka[0]['is_penelitian'] = true;
            }
            if ($rps->integrasi_pkm && ! empty($this->pustaka) && ! collect($this->pustaka)->contains('is_pkm', true)) {
                $this->pustaka[0]['is_pkm'] = true;
            }
            if (empty($this->pustaka)) {
                $this->pustaka = [
                    ['text' => '', 'is_penelitian' => false, 'is_pkm' => false],
                ];
            }
            $this->integrasi_penelitian = (bool) $rps->integrasi_penelitian;
            $this->integrasi_pkm = (bool) $rps->integrasi_pkm;
            $this->prasyarat_kode_mk = $rps->prasyarat_kode_mk;
            $this->tahun_ajaran = $rps->tahun_ajaran;
            $headerPengampu = $rps->pengampu->pluck('id')->toArray();
            $existingUserNames = User::whereIn('id', $headerPengampu)->pluck('name')->map(fn ($n) => strtolower(trim($n)))->toArray();

            foreach ($rps->details as $detail) {
                if ($detail->pengampu_ids && is_string($detail->pengampu_ids)) {
                    $decodedPIds = json_decode($detail->pengampu_ids, true);
                    if (is_array($decodedPIds)) {
                        foreach ($decodedPIds as $p) {
                            if (is_numeric($p) && (int) $p > 0) {
                                $u = User::find((int) $p);
                                if ($u && ! in_array($u->id, $headerPengampu, true)) {
                                    $headerPengampu[] = $u->id;
                                    $existingUserNames[] = strtolower(trim($u->name));
                                }
                            } elseif (is_string($p) && trim($p) !== '') {
                                $cleanP = trim($p);
                                $u = User::where('name', $cleanP)->first();
                                if ($u) {
                                    if (! in_array($u->id, $headerPengampu, true)) {
                                        $headerPengampu[] = $u->id;
                                        $existingUserNames[] = strtolower($cleanP);
                                    }
                                } else {
                                    if (! in_array(strtolower($cleanP), $existingUserNames, true) && ! in_array($cleanP, $headerPengampu, true)) {
                                        $headerPengampu[] = $cleanP;
                                    }
                                }
                            }
                        }
                    }
                }
            }
            $this->pengampu_ids = array_values(array_unique($headerPengampu));

            // Setup searches so dropdowns display correct loaded names
            if ($rps->mataKuliah) {
                $this->searchMk = $rps->kode_mk.' - '.$rps->mataKuliah->nama_mk;
            }
            if ($rps->koordinator) {
                $this->searchKoordinator = $rps->koordinator->name;
            }
            if ($rps->prasyarat_kode_mk) {
                $prasyaratMk = MataKuliah::where('kode_mk', $rps->prasyarat_kode_mk)->first();
                $this->searchPrasyarat = $prasyaratMk ? ($prasyaratMk->kode_mk.' - '.$prasyaratMk->nama_mk) : '';
            }

            // Restore schedule settings from rps table or parse from details
            if (! empty($rps->jadwal_settings) && is_array($rps->jadwal_settings)) {
                $jSettings = $rps->jadwal_settings;
                if (! empty($jSettings['start_date'])) {
                    $this->startDate = $jSettings['start_date'];
                }
                if (isset($jSettings['class_count']) && (int) $jSettings['class_count'] > 0) {
                    $this->classCount = (int) $jSettings['class_count'];
                }
                if (! empty($jSettings['class_schedules']) && is_array($jSettings['class_schedules'])) {
                    $this->classSchedules = $jSettings['class_schedules'];
                }
            } else {
                $detailWithWaktu = $rps->details ? $rps->details->first(fn ($d) => ! empty(trim((string) $d->waktu))) : null;
                if ($detailWithWaktu && ! empty(trim((string) $detailWithWaktu->waktu))) {
                    $waktuText = trim((string) $detailWithWaktu->waktu);
                    $lines = array_filter(array_map('trim', preg_split('/\r?\n|;\s*/', $waktuText)));

                    $parsedSchedules = [];
                    $parsedStartDate = null;
                    $firstClassDateObj = null;

                    $monthReplacements = [
                        'januari' => 'January', 'jan' => 'Jan',
                        'februari' => 'February', 'feb' => 'Feb',
                        'maret' => 'March', 'mar' => 'Mar',
                        'april' => 'April', 'apr' => 'Apr',
                        'mei' => 'May', 'may' => 'May',
                        'juni' => 'June', 'jun' => 'Jun',
                        'juli' => 'July', 'jul' => 'Jul',
                        'agustus' => 'August', 'agu' => 'Aug', 'agt' => 'Aug', 'aug' => 'Aug',
                        'september' => 'September', 'sep' => 'Sep',
                        'oktober' => 'October', 'okt' => 'Oct', 'oct' => 'Oct',
                        'november' => 'November', 'nop' => 'Nov', 'nov' => 'Nov',
                        'desember' => 'December', 'des' => 'Dec', 'dec' => 'Dec',
                    ];

                    $datePatterns = [
                        '/\b(\d{1,2}[-\/\s][A-Za-z]{3,}[-\/\s]\d{2,4})\b/i',
                        '/\b(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})\b/',
                        '/\b(\d{1,2}[-\/]\d{1,2}[-\/]\d{2,4})\b/',
                    ];

                    foreach ($lines as $cIdx => $line) {
                        if (empty($line)) {
                            continue;
                        }

                        $className = chr(65 + count($parsedSchedules));
                        if (preg_match('/Kelas\s+([A-Z0-9]+)\s*:/i', $line, $mName)) {
                            $className = strtoupper($mName[1]);
                        }

                        $startTime = '08:00';
                        $endTime = '09:40';
                        if (preg_match('/\(?\b(\d{1,2}[:.]\d{2})\s*[-–]\s*(\d{1,2}[:.]\d{2})\b\)?/', $line, $mTime)) {
                            $startTime = sprintf('%02d:%02d', ...explode(':', str_replace('.', ':', $mTime[1])));
                            $endTime = sprintf('%02d:%02d', ...explode(':', str_replace('.', ':', $mTime[2])));
                        }

                        $ruang = '';
                        if (preg_match('/\)\s*[-–]\s*(.+)$/i', $line, $mRuang)) {
                            $ruang = trim($mRuang[1]);
                        } elseif (preg_match('/\(Ruang:\s*([^)]+)\)/i', $line, $mRuang2)) {
                            $ruang = trim($mRuang2[1]);
                        }
                        $ruang = preg_replace('/^ruang:\s*/i', '', $ruang);

                        $lineDateObj = null;
                        foreach ($datePatterns as $pattern) {
                            if (preg_match($pattern, $line, $mDate)) {
                                try {
                                    $rawDate = $mDate[1];
                                    $dateForCarbon = $rawDate;
                                    foreach ($monthReplacements as $idMonth => $enMonth) {
                                        $dateForCarbon = preg_replace('/\b'.$idMonth.'\b/i', $enMonth, $dateForCarbon);
                                    }
                                    $lineDateObj = Carbon::parse($dateForCarbon);
                                    break;
                                } catch (\Throwable $e) {
                                }
                            }
                        }

                        if (! $firstClassDateObj && $lineDateObj) {
                            $firstClassDateObj = $lineDateObj;
                            $parsedStartDate = $firstClassDateObj->format('Y-m-d');
                        }

                        $dayOffset = count($parsedSchedules);
                        if ($firstClassDateObj && $lineDateObj) {
                            $dayOffset = max(0, (int) $firstClassDateObj->diffInDays($lineDateObj, false));
                        }

                        $parsedSchedules[] = [
                            'name' => $className,
                            'day_offset' => $dayOffset,
                            'start_time' => $startTime,
                            'end_time' => $endTime,
                            'ruang' => $ruang,
                        ];
                    }

                    if (! empty($parsedSchedules)) {
                        $this->classSchedules = $parsedSchedules;
                        $this->classCount = count($parsedSchedules);
                        if ($parsedStartDate) {
                            $this->startDate = $parsedStartDate;
                        }
                    }
                }
            }

            // Populate weeklyPlans
            $this->weeklyPlans = [];
            $this->searchDosen = [];
            foreach ($rps->details as $index => $detail) {
                $rawMp = is_array($detail->metode_penilaian) ? $detail->metode_penilaian : (is_string($detail->metode_penilaian) ? json_decode($detail->metode_penilaian, true) ?: [$detail->metode_penilaian] : []);

                $mpMap = [];
                foreach ($this->getMetodePenilaianLabels() as $lbl) {
                    $mpMap[$lbl] = ['checked' => false, 'bobot' => 0, 'custom' => ''];
                }

                // Build dynamic Lainnya_N keys for each unrecognized item
                $lainnyaCounter = 0;

                foreach ($rawMp as $item) {
                    if (is_array($item)) {
                        $label = $item['label'] ?? '';
                        if ($label === 'MBKM') {
                            $label = 'Kampus Berdampak';
                        }
                        if ($label === 'UTS' && ! isset($mpMap['UTS'])) {
                            if (isset($mpMap['Evaluasi 1'])) {
                                $label = 'Evaluasi 1';
                            }
                        }
                        if ($label === 'UAS' && ! isset($mpMap['UAS'])) {
                            if (isset($mpMap['Evaluasi 2'])) {
                                $label = 'Evaluasi 2';
                            }
                        }
                        if ($label === 'Praktik' && ! isset($mpMap['Praktik'])) {
                            if (isset($mpMap['Praktik/ Unjuk Kerja'])) {
                                $label = 'Praktik/ Unjuk Kerja';
                            }
                        }
                        if (isset($mpMap[$label])) {
                            $mpMap[$label]['checked'] = true;
                            $mpMap[$label]['bobot'] = $item['bobot'] ?? 0;
                            $mpMap[$label]['custom'] = $item['custom'] ?? '';
                        } elseif ($label === 'Lainnya') {
                            // Old single Lainnya entry — migrate to Lainnya_N
                            $key = 'Lainnya_'.$lainnyaCounter++;
                            $mpMap[$key] = ['checked' => true, 'bobot' => $item['bobot'] ?? 0, 'custom' => $item['custom'] ?? ''];
                        } elseif (str_starts_with($label, 'Lainnya_')) {
                            // Already a dynamic key
                            $mpMap[$label] = ['checked' => true, 'bobot' => $item['bobot'] ?? 0, 'custom' => $item['custom'] ?? ''];
                            $lainnyaCounter++;
                        } else {
                            // Unknown label — store as Lainnya_N with the label as the custom name
                            $key = 'Lainnya_'.$lainnyaCounter++;
                            $mpMap[$key] = ['checked' => true, 'bobot' => $item['bobot'] ?? 0, 'custom' => $label];
                        }
                    } else {
                        if (isset($mpMap[$item])) {
                            $mpMap[$item]['checked'] = true;
                            $mpMap[$item]['bobot'] = $detail->bobot;
                        } else {
                            $key = 'Lainnya_'.$lainnyaCounter++;
                            $mpMap[$key] = ['checked' => true, 'bobot' => $detail->bobot, 'custom' => $item];
                        }
                    }
                }

                $metodePem = $detail->metode_pembelajaran;
                if (is_string($metodePem)) {
                    $decoded = json_decode($metodePem, true);
                    if (is_array($decoded)) {
                        $metodePem = $decoded;
                    } else {
                        $metodePem = [
                            'daring' => false,
                            'luring' => true,
                            'teknik' => 'Diskusi',
                            'metode' => $detail->metode_pembelajaran ?? '',
                        ];
                    }
                }
                if (! is_array($metodePem)) {
                    $metodePem = [
                        'daring' => false,
                        'luring' => true,
                        'teknik' => '',
                        'metode' => '',
                    ];
                }

                $rawPustaka = $detail->pustaka;
                if (is_string($rawPustaka)) {
                    $decodedPustaka = json_decode($rawPustaka, true);
                    $rawPustaka = is_array($decodedPustaka) ? $decodedPustaka : ['materi' => $rawPustaka, 'referensi_indices' => []];
                }
                if (! is_array($rawPustaka) || ! isset($rawPustaka['materi'])) {
                    $rawPustaka = ['materi' => '', 'referensi_indices' => []];
                }
                if (! isset($rawPustaka['referensi_indices']) || ! is_array($rawPustaka['referensi_indices'])) {
                    $rawPustaka['referensi_indices'] = [];
                }

                // Decode sub_cpmk — supports both legacy string and new JSON array
                $rawSubCpmk = $detail->sub_cpmk;
                if (is_string($rawSubCpmk) && str_starts_with(trim($rawSubCpmk), '[')) {
                    $decodedSubCpmk = json_decode($rawSubCpmk, true);
                    $subCpmkArr = is_array($decodedSubCpmk) ? $decodedSubCpmk : [$rawSubCpmk];
                } else {
                    $subCpmkArr = $rawSubCpmk ? [$rawSubCpmk] : [''];
                }

                // Decode pengampu_ids — new JSON array column; fallback to pengampu_id
                $rawPengampuIds = $detail->pengampu_ids;
                if ($rawPengampuIds && is_string($rawPengampuIds)) {
                    $decodedPIds = json_decode($rawPengampuIds, true);
                    $pengampuIdsArr = is_array($decodedPIds) ? $decodedPIds : ($detail->pengampu_id ? [$detail->pengampu_id] : []);
                } else {
                    $pengampuIdsArr = $detail->pengampu_id ? [$detail->pengampu_id] : [];
                }

                $cleanPengampuIdsArr = [];
                foreach ($pengampuIdsArr as $pVal) {
                    if (is_numeric($pVal) && (int) $pVal > 0) {
                        $cleanPengampuIdsArr[] = (int) $pVal;
                    } elseif (is_string($pVal) && trim($pVal) !== '') {
                        $u = User::where('name', trim($pVal))->first();
                        if ($u) {
                            $cleanPengampuIdsArr[] = $u->id;
                        } else {
                            $cleanPengampuIdsArr[] = trim($pVal);
                        }
                    }
                }
                $cleanPengampuIdsArr = array_values(array_unique($cleanPengampuIdsArr));

                $this->weeklyPlans[] = [
                    'minggu' => $detail->minggu,
                    'pertemuan' => $detail->pertemuan,
                    'waktu' => $detail->waktu,
                    'sub_cpmk' => $subCpmkArr,
                    'indikator' => $detail->indikator,
                    'metode_penilaian' => $mpMap,
                    'metode_pembelajaran' => $metodePem,
                    'pengalaman_belajar' => $detail->pengalaman_belajar ?? '',
                    'pustaka' => $rawPustaka,
                    'bobot' => $detail->bobot,
                    'pengampu_ids' => $cleanPengampuIdsArr,
                ];
                $this->searchDosen[$index] = '';
            }

            if (empty($this->weeklyPlans)) {
                $this->generateWeeklyPlans();
            }

            // Populate tasks (keyed by pertemuan number)
            $this->tasks = [];
            foreach ($rps->tugas as $task) {
                $tipe = $task->tipe ?? 'Tugas';
                if ($tipe !== 'Tugas') {
                    continue;
                }
                $pertemuans = (array) ($task->pertemuan ?? []);
                $firstPertemuan = ! empty($pertemuans) ? (int) reset($pertemuans) : null;
                if ($firstPertemuan !== null) {
                    $rawKrit = $task->kriteria;
                    $kriteriaHtml = '';
                    if (is_array($rawKrit)) {
                        if (isset($rawKrit['type']) && $rawKrit['type'] === 'html') {
                            $kriteriaHtml = $rawKrit['content'] ?? '';
                        } else {
                            // Old structured rubrik format: convert it to an HTML table
                            $kriteriaHtml = '<table border="1" cellpadding="5" style="border-collapse: collapse; width: 100%; border: 1px solid #ccc;">';
                            $kriteriaHtml .= '<tr style="background-color: #f3f4f6;"><th>Dimensi</th><th>Bobot</th><th>Sangat Baik</th><th>Baik</th><th>Cukup</th><th>Kurang</th><th>Sangat Kurang</th></tr>';
                            foreach ($rawKrit as $kItem) {
                                if (is_array($kItem)) {
                                    $kriteriaHtml .= '<tr>';
                                    $kriteriaHtml .= '<td><strong>'.e($kItem['dimensi'] ?? '-').'</strong></td>';
                                    $kriteriaHtml .= '<td style="text-align: center;">'.e($kItem['bobot'] ?? 0).'%</td>';
                                    $kriteriaHtml .= '<td>'.e($kItem['sb'] ?? '-').'</td>';
                                    $kriteriaHtml .= '<td>'.e($kItem['b'] ?? '-').'</td>';
                                    $kriteriaHtml .= '<td>'.e($kItem['c'] ?? '-').'</td>';
                                    $kriteriaHtml .= '<td>'.e($kItem['k'] ?? '-').'</td>';
                                    $kriteriaHtml .= '<td>'.e($kItem['sk'] ?? '-').'</td>';
                                    $kriteriaHtml .= '</tr>';
                                }
                            }
                            $kriteriaHtml .= '</table>';
                        }
                    } else {
                        $kriteriaHtml = (string) $rawKrit;
                    }

                    $this->tasks[$firstPertemuan] = [
                        'tujuan' => $task->tujuan,
                        'uraian' => $task->uraian,
                        'kriteria' => $kriteriaHtml,
                    ];
                }
            }

            // Populate Praktik (keyed by pertemuan)
            $this->praktikPlans = [];
            $this->quizPlans = [];
            $this->mbkmPlans = [];
            $this->partisipasiPlans = [];
            foreach ($rps->tugas as $task) {
                $tipe = $task->tipe ?? null;
                $pertemuans = (array) ($task->pertemuan ?? []);
                $firstPertemuan = ! empty($pertemuans) ? (int) reset($pertemuans) : null;
                if ($firstPertemuan === null) {
                    continue;
                }
                if ($tipe === 'Praktik') {
                    $rawKrit = $task->kriteria;
                    $kriteriaHtml = '';
                    if (is_array($rawKrit)) {
                        $kriteriaHtml = isset($rawKrit['type']) && $rawKrit['type'] === 'html'
                            ? ($rawKrit['content'] ?? '')
                            : '';
                    } else {
                        $kriteriaHtml = (string) $rawKrit;
                    }
                    $this->praktikPlans[$firstPertemuan] = [
                        'tujuan' => $task->tujuan,
                        'uraian' => $task->uraian,
                        'kriteria' => $kriteriaHtml,
                    ];
                } elseif ($tipe === 'Quiz') {
                    $this->quizPlans[$firstPertemuan] = $task->uraian ?? '';
                } elseif ($tipe === 'MBKM') {
                    $this->mbkmPlans[$firstPertemuan] = $task->uraian ?? '';
                } elseif (in_array($tipe, ['Keaktifan', 'Kehadiran', 'Partisipasi', 'Partisipasi - Analisis']) || ! in_array($tipe, ['Tugas', 'Praktik', 'Quiz', 'MBKM', 'UTS', 'UAS'])) {
                    $this->partisipasiPlans[$firstPertemuan] = $task->uraian ?? '';
                }
            }

            // Populate UTS/UAS data
            $this->utsData = ['tujuan' => '', 'ruang_lingkup' => '', 'soal' => []];
            $this->uasData = ['tujuan' => '', 'ruang_lingkup' => '', 'soal' => []];
            foreach ($rps->ujian as $ujian) {
                $materi = $ujian->materi ?? [];
                $data = [
                    'tujuan' => $materi['tujuan'] ?? '',
                    'ruang_lingkup' => $materi['ruang_lingkup'] ?? '',
                    'soal' => $materi['soal'] ?? [],
                ];
                if ($ujian->tipe === 'UTS') {
                    $this->utsData = $data;
                } else {
                    $this->uasData = $data;
                }
            }
        } else {
            $this->addBlankTask();
        }

        for ($i = 1; $i <= 16; $i++) {
            $this->partisipasiPlans[$i] = $this->partisipasiPlans[$i] ?? '';
            $this->quizPlans[$i] = $this->quizPlans[$i] ?? '';
            $this->praktikPlans[$i] = $this->praktikPlans[$i] ?? ['tujuan' => '', 'uraian' => '', 'kriteria' => ''];
            $this->tasks[$i] = $this->tasks[$i] ?? ['tujuan' => '', 'uraian' => '', 'kriteria' => ''];
        }
    }

    public function addBahanKajian()
    {
        $this->bahan_kajian[] = '';
    }

    public function removeBahanKajian($index)
    {
        unset($this->bahan_kajian[$index]);
        $this->bahan_kajian = array_values($this->bahan_kajian);
    }

    public function addPustaka()
    {
        $this->pustaka[] = ['text' => '', 'is_penelitian' => false, 'is_pkm' => false];
    }

    public function removePustaka($index)
    {
        unset($this->pustaka[$index]);
        $this->pustaka = array_values($this->pustaka);
        if (empty($this->pustaka)) {
            $this->pustaka = [['text' => '', 'is_penelitian' => false, 'is_pkm' => false]];
        }
    }

    public function generateWeeklyPlans()
    {
        if (! $this->startDate) {
            $this->startDate = date('Y-m-d');
        }

        if (empty($this->classSchedules)) {
            $this->classCount = 1;
            $this->classSchedules = [
                0 => ['name' => 'A', 'day_offset' => 0, 'start_time' => '08:00', 'end_time' => '09:40', 'ruang' => ''],
            ];
        }

        $this->weeklyPlans = [];
        $this->searchDosen = [];

        $coordinator = User::find($this->koordinator_id);
        $baseDate = Carbon::parse($this->startDate);

        $days = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];

        for ($i = 1; $i <= 16; $i++) {
            $waktuLines = [];
            for ($j = 0; $j < $this->classCount; $j++) {
                $sched = $this->classSchedules[$j];
                $className = $sched['name'] ?: chr(65 + $j);
                $dayOffset = (int) $sched['day_offset'];
                $startTime = $sched['start_time'] ?: '08:00';
                $endTime = $sched['end_time'] ?: '09:40';
                $ruang = isset($sched['ruang']) && trim($sched['ruang']) !== '' ? trim($sched['ruang']) : '';

                $classDate = $baseDate->copy()->addWeeks($i - 1)->addDays($dayOffset);
                $dayNameEn = $classDate->format('l');
                $dayNameId = $days[$dayNameEn] ?? $dayNameEn;
                $dateFormatted = $classDate->format('d-M-Y');

                $ruangText = '';
                if ($ruang !== '') {
                    $ruangFormatted = preg_match('/^(ruang|r\.)/i', $ruang) ? $ruang : "Ruang: {$ruang}";
                    $ruangText = " - {$ruangFormatted}";
                }

                $waktuLines[] = "Kelas {$className}: {$dayNameId}, {$dateFormatted} ({$startTime}-{$endTime}){$ruangText}";
            }

            $waktuString = implode("\n", $waktuLines);

            $this->weeklyPlans[] = [
                'minggu' => $i,
                'pertemuan' => $i,
                'waktu' => $waktuString,
                'sub_cpmk' => [''],
                'indikator' => '',
                'metode_penilaian' => $this->emptyMetodePenilaianMap(),
                'metode_pembelajaran' => ['daring' => false, 'luring' => true, 'teknik' => '', 'metode' => ''],
                'pengalaman_belajar' => '',
                'pustaka' => ['materi' => '', 'referensi_indices' => []],
                'bobot' => 0,
                'pengampu_ids' => $this->koordinator_id ? [$this->koordinator_id] : [],
            ];
            $this->searchDosen[$i - 1] = '';
        }

        if ($this->isiDummy) {
            $this->fillDummyData();
        }
    }

    public function updateWeeklySchedulesFromSettings(): void
    {
        if (! $this->startDate || empty($this->weeklyPlans)) {
            return;
        }

        try {
            $baseDate = Carbon::parse($this->startDate);
        } catch (\Throwable $e) {
            return;
        }

        $days = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];

        $count = max(1, (int) $this->classCount);

        foreach ($this->weeklyPlans as $index => &$plan) {
            $i = (int) ($plan['minggu'] ?? ($index + 1));
            $waktuLines = [];
            for ($j = 0; $j < $count; $j++) {
                $sched = $this->classSchedules[$j] ?? [
                    'name' => chr(65 + $j),
                    'day_offset' => $j,
                    'start_time' => '08:00',
                    'end_time' => '09:40',
                    'ruang' => '',
                ];

                $className = ! empty($sched['name']) ? $sched['name'] : chr(65 + $j);
                $dayOffset = (int) ($sched['day_offset'] ?? $j);
                $startTime = ! empty($sched['start_time']) ? $sched['start_time'] : '08:00';
                $endTime = ! empty($sched['end_time']) ? $sched['end_time'] : '09:40';
                $ruang = isset($sched['ruang']) && trim($sched['ruang']) !== '' ? trim($sched['ruang']) : '';

                $classDate = $baseDate->copy()->addWeeks($i - 1)->addDays($dayOffset);
                $dayNameEn = $classDate->format('l');
                $dayNameId = $days[$dayNameEn] ?? $dayNameEn;
                $dateFormatted = $classDate->format('d-M-Y');

                $ruangText = '';
                if ($ruang !== '') {
                    $ruangFormatted = preg_match('/^(ruang|r\.)/i', $ruang) ? $ruang : "Ruang: {$ruang}";
                    $ruangText = " - {$ruangFormatted}";
                }

                $waktuLines[] = "Kelas {$className}: {$dayNameId}, {$dateFormatted} ({$startTime}-{$endTime}){$ruangText}";
            }

            $plan['waktu'] = implode("\n", $waktuLines);
        }
        unset($plan);
    }

    public function updatedStartDate(): void
    {
        $this->updateWeeklySchedulesFromSettings();
    }

    public function updatedClassCount($value): void
    {
        $count = max(1, (int) $value);
        for ($i = 0; $i < $count; $i++) {
            if (! isset($this->classSchedules[$i])) {
                $this->classSchedules[$i] = [
                    'name' => chr(65 + $i),
                    'day_offset' => $i,
                    'start_time' => '08:00',
                    'end_time' => '09:40',
                    'ruang' => '',
                ];
            }
        }
        $this->updateWeeklySchedulesFromSettings();
    }

    public function updatedClassSchedules(): void
    {
        $this->updateWeeklySchedulesFromSettings();
    }

    public function generateManual(): void
    {
        $this->isiDummy = false;
        $this->generateWeeklyPlans();
        session()->flash('message', 'Jadwal 16 minggu perkuliahan berhasil digenerate secara manual.');
    }

    public function generateOtomatis(): void
    {
        $this->isiDummy = true;
        $this->generateWeeklyPlans();
        $this->fillDummyData();
        session()->flash('message', 'Jadwal 16 minggu perkuliahan & rincian otomatis berhasil digenerate.');
    }

    public function updatedIsiDummy(bool $value): void
    {
        if ($value) {
            $this->fillDummyData();
        } else {
            $this->clearDummyData();
        }
    }

    public function fillDummyData(): void
    {
        if (! $this->startDate) {
            $this->startDate = date('Y-m-d');
        }

        if (! $this->koordinator_id) {
            $coordinator = User::validDosen()->first() ?? auth()->user();
            if ($coordinator) {
                $this->koordinator_id = $coordinator->id;
                $this->searchKoordinator = $coordinator->name;
            }
        }

        if (empty($this->weeklyPlans)) {
            $this->generateWeeklyPlans();
        }

        // Fetch all unique Sub-CPMKs for the selected course and active curriculum
        $subCpmks = $this->loadListSubCpmk()->values();

        // Resolve the active kurikulum_id for S1 Informatika
        $kurikulum = Kurikulum::where('is_aktif', true)
            ->orderBy('tahun', 'desc')
            ->first()
            ?? Kurikulum::orderBy('tahun', 'desc')->first();
        $kurikulumId = $kurikulum?->id;

        // Fetch all MetodePenilaian for the course and active curriculum
        $metodePenilaians = MetodePenilaian::where('kode_mk', $this->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->get()
            ->keyBy('kode_sub_cpmk');

        $subCpmkDataList = [];
        foreach ($subCpmks as $sub) {
            $mp = $metodePenilaians->get($sub->kode_sub_cpmk);

            // Total weight of the Sub-CPMK
            $weight = 0;
            $hasUts = false;
            $hasUas = false;
            if ($mp) {
                $weight = (float) $mp->mbkm + (float) $mp->kehadiran + (float) $mp->tugas + (float) $mp->quiz + (float) $mp->uts + (float) $mp->uas + (float) $mp->praktik;
                $hasUts = (float) $mp->uts > 0;
                $hasUas = (float) $mp->uas > 0;
            }

            $subCpmkDataList[] = [
                'kode_sub_cpmk' => $sub->kode_sub_cpmk,
                'materi_pembelajaran' => $sub->materi_pembelajaran, // raw HTML string
                'weight' => $weight,
                'hasUts' => $hasUts,
                'hasUas' => $hasUas,
                'uts_weight' => $mp ? (float) $mp->uts : 0,
                'uas_weight' => $mp ? (float) $mp->uas : 0,
                'metode_penilaian_model' => $mp,
            ];
        }

        // 1. Pre-UTS (meetings 1-7): Sub-CPMKs with no UAS
        $preUtsCandidates = array_filter($subCpmkDataList, fn ($s) => ! $s['hasUas']);
        if (empty($preUtsCandidates)) {
            $preUtsCandidates = $subCpmkDataList;
        }
        // Sort by weight DESC
        usort($preUtsCandidates, fn ($a, $b) => $b['weight'] <=> $a['weight']);

        $allocatedPreUts = [];
        if (count($preUtsCandidates) > 0) {
            $subCpmkAllocation = [];
            foreach ($preUtsCandidates as $item) {
                $subCpmkAllocation[$item['kode_sub_cpmk']] = 1; // minimum 1
            }
            $remainingSlots = 7 - count($preUtsCandidates);
            if ($remainingSlots > 0) {
                while ($remainingSlots > 0) {
                    foreach ($preUtsCandidates as $item) {
                        if ($remainingSlots <= 0) {
                            break;
                        }
                        $subCpmkAllocation[$item['kode_sub_cpmk']]++;
                        $remainingSlots--;
                    }
                }
            }
            foreach ($preUtsCandidates as $item) {
                $count = $subCpmkAllocation[$item['kode_sub_cpmk']] ?? 1;
                for ($c = 0; $c < $count; $c++) {
                    $allocatedPreUts[] = $item;
                }
            }
            $allocatedPreUts = array_slice($allocatedPreUts, 0, 7);
        }

        // 2. UTS (meeting 8): Sub-CPMK with highest uts weight (and no UAS)
        $utsCandidates = array_filter($subCpmkDataList, fn ($s) => $s['hasUts'] && ! $s['hasUas']);
        if (empty($utsCandidates)) {
            $utsCandidates = array_filter($subCpmkDataList, fn ($s) => $s['hasUts']);
        }
        if (empty($utsCandidates)) {
            $utsCandidates = $preUtsCandidates;
        }
        usort($utsCandidates, fn ($a, $b) => $b['uts_weight'] <=> $a['uts_weight']);
        $utsSubCpmk = count($utsCandidates) > 0 ? $utsCandidates[0] : null;

        // 3. Post-UTS (meetings 9-15): Sub-CPMKs excluding those with UTS
        $postUtsCandidates = array_filter($subCpmkDataList, fn ($s) => ! $s['hasUts']);
        if (empty($postUtsCandidates)) {
            $postUtsCandidates = $subCpmkDataList;
        }
        usort($postUtsCandidates, fn ($a, $b) => $b['weight'] <=> $a['weight']);

        $allocatedPostUts = [];
        if (count($postUtsCandidates) > 0) {
            $subCpmkAllocation = [];
            foreach ($postUtsCandidates as $item) {
                $subCpmkAllocation[$item['kode_sub_cpmk']] = 1; // minimum 1
            }
            $remainingSlots = 7 - count($postUtsCandidates);
            if ($remainingSlots > 0) {
                while ($remainingSlots > 0) {
                    foreach ($postUtsCandidates as $item) {
                        if ($remainingSlots <= 0) {
                            break;
                        }
                        $subCpmkAllocation[$item['kode_sub_cpmk']]++;
                        $remainingSlots--;
                    }
                }
            }
            foreach ($postUtsCandidates as $item) {
                $count = $subCpmkAllocation[$item['kode_sub_cpmk']] ?? 1;
                for ($c = 0; $c < $count; $c++) {
                    $allocatedPostUts[] = $item;
                }
            }
            $allocatedPostUts = array_slice($allocatedPostUts, 0, 7);
        }

        // 4. UAS (meeting 16): Sub-CPMK with highest uas weight (and no UTS)
        $uasCandidates = array_filter($subCpmkDataList, fn ($s) => $s['hasUas'] && ! $s['hasUts']);
        if (empty($uasCandidates)) {
            $uasCandidates = array_filter($subCpmkDataList, fn ($s) => $s['hasUas']);
        }
        if (empty($uasCandidates)) {
            $uasCandidates = $postUtsCandidates;
        }
        usort($uasCandidates, fn ($a, $b) => $b['uas_weight'] <=> $a['uas_weight']);
        $uasSubCpmk = count($uasCandidates) > 0 ? $uasCandidates[0] : null;

        // Count how many times each sub_cpmk is used across the 16 meetings
        $subCpmkCountInPlans = [];
        $subCpmkCountInRegularPlans = [];
        for ($i = 1; $i <= 16; $i++) {
            if ($i >= 1 && $i <= 7) {
                $sub = $allocatedPreUts[$i - 1] ?? null;
            } elseif ($i == 8) {
                $sub = $utsSubCpmk;
            } elseif ($i >= 9 && $i <= 15) {
                $sub = $allocatedPostUts[$i - 9] ?? null;
            } else {
                $sub = $uasSubCpmk;
            }
            if ($sub) {
                $code = $sub['kode_sub_cpmk'];
                $subCpmkCountInPlans[$code] = ($subCpmkCountInPlans[$code] ?? 0) + 1;
                if ($i != 8 && $i != 16) {
                    $subCpmkCountInRegularPlans[$code] = ($subCpmkCountInRegularPlans[$code] ?? 0) + 1;
                }
            }
        }

        // Dosen pengampu list
        $pengampuIds = $this->pengampu_ids;
        if (empty($pengampuIds)) {
            $pengampuIds = [$this->koordinator_id];
        }

        // Pustaka / Referensi list
        $nonEmptyPustaka = [];
        foreach ((array) $this->pustaka as $p) {
            $txt = is_array($p) ? trim($p['text'] ?? '') : trim((string) $p);
            if ($txt !== '') {
                $nonEmptyPustaka[] = $txt;
            }
        }
        $R = count($nonEmptyPustaka);

        // Fetch target component limits for this course (or defaults)
        $limitsRow = DB::table('metode_penilaian')
            ->where('kode_mk', $this->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->selectRaw('SUM(mbkm) as mbkm, SUM(kehadiran) as kehadiran, SUM(tugas) as tugas, SUM(quiz) as quiz, SUM(uts) as uts, SUM(uas) as uas, SUM(praktik) as praktik')
            ->first();

        $componentLimits = [
            'uts' => $limitsRow ? (float) ($limitsRow->uts ?? 0) : 0,
            'uas' => $limitsRow ? (float) ($limitsRow->uas ?? 0) : 0,
            'kehadiran' => $limitsRow ? (float) ($limitsRow->kehadiran ?? 0) : 0,
            'tugas' => $limitsRow ? (float) ($limitsRow->tugas ?? 0) : 0,
            'quiz' => $limitsRow ? (float) ($limitsRow->quiz ?? 0) : 0,
            'praktik' => $limitsRow ? (float) ($limitsRow->praktik ?? 0) : 0,
            'mbkm' => $limitsRow ? (float) ($limitsRow->mbkm ?? 0) : 0,
        ];

        if (array_sum($componentLimits) == 0) {
            $componentLimits = [
                'uts' => 25,
                'uas' => 25,
                'kehadiran' => 10,
                'tugas' => 15,
                'quiz' => 10,
                'praktik' => 15,
                'mbkm' => 0,
            ];
        }

        $labelToColumn = $this->getDisplayLabelToColumnMap();
        $columnToDisplayLabel = [];
        foreach ($labelToColumn as $displayLabel => $col) {
            if (! isset($columnToDisplayLabel[$col])) {
                $columnToDisplayLabel[$col] = $displayLabel;
            }
        }

        // Pre-calculate meetings where UTS and UAS apply
        $utsMeetings = [];
        $uasMeetings = [];
        for ($m = 1; $m <= 16; $m++) {
            if ($m >= 1 && $m <= 7) {
                $subItem = $allocatedPreUts[$m - 1] ?? null;
            } elseif ($m == 8) {
                $subItem = $utsSubCpmk;
            } elseif ($m >= 9 && $m <= 15) {
                $subItem = $allocatedPostUts[$m - 9] ?? null;
            } else {
                $subItem = $uasSubCpmk;
            }

            if ($m <= 8 && ($m == 8 || ($subItem && ! empty($subItem['hasUts'])))) {
                $utsMeetings[] = $m;
            }
            if ($m >= 9 && ($m == 16 || ($subItem && ! empty($subItem['hasUas'])))) {
                $uasMeetings[] = $m;
            }
        }
        if (empty($utsMeetings)) {
            $utsMeetings = [8];
        }
        if (empty($uasMeetings)) {
            $uasMeetings = [16];
        }

        // Pre-calculate active meetings per non-exam component
        $activeMeetingsPerCol = [];
        foreach ($componentLimits as $col => $limit) {
            if ($col === 'uts' || $col === 'uas' || $limit <= 0) {
                continue;
            }
            $lbl = $columnToDisplayLabel[$col] ?? null;
            if (! $lbl) {
                continue;
            }

            $meetingList = [];
            for ($m = 1; $m <= 16; $m++) {
                if ($m == 8 || $m == 16) {
                    continue;
                }
                if ($m >= 1 && $m <= 7) {
                    $subItem = $allocatedPreUts[$m - 1] ?? null;
                } else {
                    $subItem = $allocatedPostUts[$m - 9] ?? null;
                }

                $kSub = $subItem ? $subItem['kode_sub_cpmk'] : '';
                $sModel = $subItem['metode_penilaian_model'] ?? null;
                $sMapped = ! empty($kSub) ? ($this->metodePenilaianMappings[$kSub] ?? null) : null;

                if ($sModel) {
                    if ((float) ($sModel->$col ?? 0) > 0) {
                        $meetingList[] = $m;
                    }
                } elseif ($sMapped !== null) {
                    if (in_array($lbl, $sMapped)) {
                        $meetingList[] = $m;
                    }
                } else {
                    $meetingList[] = $m;
                }
            }

            // Fallback: if no specific meeting has this component, distribute to all 14 regular meetings
            if (empty($meetingList)) {
                for ($m = 1; $m <= 16; $m++) {
                    if ($m != 8 && $m != 16) {
                        $meetingList[] = $m;
                    }
                }
            }
            $activeMeetingsPerCol[$col] = $meetingList;
        }

        // Reset details
        $this->tasks = [];
        $this->praktikPlans = [];
        $this->quizPlans = [];
        $this->mbkmPlans = [];
        $this->partisipasiPlans = [];

        for ($k = 1; $k <= 16; $k++) {
            $this->partisipasiPlans[$k] = '';
            $this->quizPlans[$k] = '';
            $this->praktikPlans[$k] = ['tujuan' => '', 'uraian' => '', 'kriteria' => ''];
            $this->tasks[$k] = ['tujuan' => '', 'uraian' => '', 'kriteria' => ''];
        }

        for ($i = 1; $i <= 16; $i++) {
            if ($i >= 1 && $i <= 7) {
                $sub = $allocatedPreUts[$i - 1] ?? null;
            } elseif ($i == 8) {
                $sub = $utsSubCpmk;
            } elseif ($i >= 9 && $i <= 15) {
                $sub = $allocatedPostUts[$i - 9] ?? null;
            } else {
                $sub = $uasSubCpmk;
            }

            $kodeSubCpmk = $sub ? $sub['kode_sub_cpmk'] : '';

            // 1. Pengampu — sequential block: dosen 1 → meetings 1–(16/N), dosen 2 → next block, etc.
            $dosenCount = count($pengampuIds);
            $blockSize = (int) ceil(16 / $dosenCount);
            $dosenIndex = min((int) floor(($i - 1) / $blockSize), $dosenCount - 1);
            $assignedDosenId = $pengampuIds[$dosenIndex];
            if (is_numeric($assignedDosenId) && (int) $assignedDosenId > 0) {
                $dosenModel = User::find((int) $assignedDosenId);
                $this->searchDosen[$i - 1] = $dosenModel ? $dosenModel->name : '';
            } else {
                $this->searchDosen[$i - 1] = (string) $assignedDosenId;
            }

            // 2. Teknik & Kriteria Penilaian (metode_penilaian)
            $mpMap = $this->emptyMetodePenilaianMap();
            $totalBobot = 0;
            $subModel = $sub['metode_penilaian_model'] ?? null;
            $subMappedLabels = ! empty($kodeSubCpmk) ? ($this->metodePenilaianMappings[$kodeSubCpmk] ?? null) : null;

            // A. UTS weight distribution (pertemuan 1-8 only)
            $utsLabel = $columnToDisplayLabel['uts'] ?? 'UTS';
            $utsLimit = $componentLimits['uts'];
            $isUtsValid = ($i <= 8) && $utsLimit > 0 && in_array($i, $utsMeetings) && isset($mpMap[$utsLabel]);
            if ($isUtsValid && $subModel && (float) ($subModel->uts ?? 0) <= 0 && $i != 8) {
                $isUtsValid = false;
            }
            if ($isUtsValid) {
                $utsCount = count($utsMeetings);
                $utsIdx = array_search($i, $utsMeetings);
                $mpMap[$utsLabel]['checked'] = true;
                if ($utsIdx === $utsCount - 1) {
                    $prevSum = round($utsLimit / $utsCount, 2) * ($utsCount - 1);
                    $mpMap[$utsLabel]['bobot'] = round($utsLimit - $prevSum, 2);
                } else {
                    $mpMap[$utsLabel]['bobot'] = round($utsLimit / $utsCount, 2);
                }
                $totalBobot += $mpMap[$utsLabel]['bobot'];
            }

            // B. UAS weight distribution (pertemuan 9-16 only)
            $uasLabel = $columnToDisplayLabel['uas'] ?? 'UAS';
            $uasLimit = $componentLimits['uas'];
            $isUasValid = ($i >= 9) && $uasLimit > 0 && in_array($i, $uasMeetings) && isset($mpMap[$uasLabel]);
            if ($isUasValid && $subModel && (float) ($subModel->uas ?? 0) <= 0 && $i != 16) {
                $isUasValid = false;
            }
            if ($isUasValid) {
                $uasCount = count($uasMeetings);
                $uasIdx = array_search($i, $uasMeetings);
                $mpMap[$uasLabel]['checked'] = true;
                if ($uasIdx === $uasCount - 1) {
                    $prevSum = round($uasLimit / $uasCount, 2) * ($uasCount - 1);
                    $mpMap[$uasLabel]['bobot'] = round($uasLimit - $prevSum, 2);
                } else {
                    $mpMap[$uasLabel]['bobot'] = round($uasLimit / $uasCount, 2);
                }
                $totalBobot += $mpMap[$uasLabel]['bobot'];
            }

            // C. Non-exam components allocation (kehadiran, tugas, quiz, praktik, mbkm)
            if ($i != 8 && $i != 16) {
                foreach ($componentLimits as $col => $limit) {
                    if ($col === 'uts' || $col === 'uas' || $limit <= 0) {
                        continue;
                    }

                    $lbl = $columnToDisplayLabel[$col] ?? null;
                    if ($lbl && isset($mpMap[$lbl])) {
                        $meetingList = $activeMeetingsPerCol[$col] ?? [];
                        if (in_array($i, $meetingList)) {
                            $count = count($meetingList);
                            $idx = array_search($i, $meetingList);
                            $mpMap[$lbl]['checked'] = true;
                            if ($idx === $count - 1) {
                                $prevSum = round($limit / $count, 2) * ($count - 1);
                                $mpMap[$lbl]['bobot'] = round($limit - $prevSum, 2);
                            } else {
                                $mpMap[$lbl]['bobot'] = round($limit / $count, 2);
                            }
                            $totalBobot += $mpMap[$lbl]['bobot'];
                        }
                    }
                }
            }

            // 3. Materi Pembelajaran
            $materi = '';
            if ($i == 8) {
                $materi = 'UTS (Ujian Tengah Semester)';
            } elseif ($i == 16) {
                $materi = 'UAS (Ujian Akhir Semester)';
            } else {
                if ($sub && ! empty($sub['materi_pembelajaran'])) {
                    $clean = strip_tags($sub['materi_pembelajaran']);
                    $clean = html_entity_decode($clean);
                    $clean = str_replace("\xc2\xa0", ' ', $clean);
                    $clean = str_replace('&nbsp;', ' ', $clean);
                    $materi = trim($clean);
                }
            }

            // 4. Pustaka / Referensi indices
            $refIndices = [];
            if ($R > 0) {
                $refIndex = 0;
                for ($j = 0; $j < $R; $j++) {
                    $start = (int) round($j * 16 / $R) + 1;
                    $end = (int) round(($j + 1) * 16 / $R);
                    if ($i >= $start && $i <= $end) {
                        $refIndex = $j;
                        break;
                    }
                }
                $refIndices = [$refIndex];
            }

            // 5. Teknik & Metode Pembelajaran
            $teknik = ($i == 8 || $i == 16) ? 'Assessment' : 'Focus Group Discussion';
            $metode = ($i == 8 || $i == 16) ? 'Assessment' : 'Problem-Based Learning';
            $metodePemb = [
                'daring' => false,
                'luring' => true,
                'teknik' => $teknik,
                'metode' => $metode,
            ];

            // 6. Indikator dan Pengalaman Belajar (isi manual)
            $indikator = '';
            $pengalamanBelajar = '';

            $this->weeklyPlans[$i - 1] = [
                'minggu' => $i,
                'pertemuan' => $i,
                'waktu' => $this->weeklyPlans[$i - 1]['waktu'] ?? '',
                'sub_cpmk' => $kodeSubCpmk ? [$kodeSubCpmk] : [''],
                'indikator' => $indikator,
                'metode_penilaian' => $mpMap,
                'metode_pembelajaran' => $metodePemb,
                'pengalaman_belajar' => $pengalamanBelajar,
                'pustaka' => ['materi' => $materi, 'referensi_indices' => $refIndices],
                'bobot' => $totalBobot,
                'pengampu_ids' => $assignedDosenId ? [$assignedDosenId] : [],
            ];

            // 7. Initialize task/praktik/quiz/mbkm/partisipasi detail entries as empty for manual fill
            $pertemuan = $i;
            if ($i != 8 && $i != 16) {
                if (! empty($mpMap['Tugas']['checked'])) {
                    $this->tasks[$pertemuan] = ['tujuan' => '', 'uraian' => '', 'kriteria' => ''];
                }
                if (! empty($mpMap['Praktik']['checked']) || ! empty($mpMap['Praktik/ Unjuk Kerja']['checked'])) {
                    $this->praktikPlans[$pertemuan] = ['tujuan' => '', 'uraian' => '', 'kriteria' => ''];
                }
                if (! empty($mpMap['Quiz']['checked'])) {
                    $this->quizPlans[$pertemuan] = '';
                }
                if (! empty($mpMap['MBKM']['checked']) || ! empty($mpMap['Kampus Berdampak']['checked'])) {
                    $this->mbkmPlans[$pertemuan] = '';
                }
                foreach (['Keaktifan', 'Kehadiran', 'Partisipasi', 'Partisipasi - Analisis'] as $partKey) {
                    if (! empty($mpMap[$partKey]['checked'])) {
                        $this->partisipasiPlans[$pertemuan] = '';
                        break;
                    }
                }
            }
        }

        // Fill UTS and UAS data arrays at the end
        $utsPertemuan = [];
        $uasPertemuan = [];
        foreach ($this->weeklyPlans as $plan) {
            $p = (int) $plan['pertemuan'];
            $mp = $plan['metode_penilaian'] ?? [];

            foreach (['UTS', 'Evaluasi 1', 'Ujian Teori'] as $k) {
                if (! empty($mp[$k]['checked'])) {
                    $utsWeight = (float) ($mp[$k]['bobot'] ?? 0);
                    $utsPertemuan[$p] = [
                        'jumlah_soal' => 5,
                        'level_kognitif' => 'C3 - Aplikasi',
                        'tipe_soal' => 'Essay',
                        'bobot' => $utsWeight > 0 ? $utsWeight : ($componentLimits['uts'] ?? 25),
                    ];
                    break;
                }
            }

            foreach (['UAS', 'Evaluasi 2', 'Unjuk Kerja Praktik'] as $k) {
                if (! empty($mp[$k]['checked'])) {
                    $uasWeight = (float) ($mp[$k]['bobot'] ?? 0);
                    $uasPertemuan[$p] = [
                        'jumlah_soal' => 5,
                        'level_kognitif' => 'C4 - Analisis',
                        'tipe_soal' => 'Essay',
                        'bobot' => $uasWeight > 0 ? $uasWeight : ($componentLimits['uas'] ?? 25),
                    ];
                    break;
                }
            }
        }
        if (! empty($utsPertemuan)) {
            $this->utsData = [
                'tujuan' => 'Mengevaluasi pemahaman mahasiswa terhadap materi perkuliahan paruh pertama semester',
                'ruang_lingkup' => '<p>Ruang lingkup UTS mencakup seluruh materi yang telah disampaikan pada pertemuan 1 hingga 7, meliputi konsep dasar, teori, dan penerapan yang telah dipelajari.</p>',
                'soal' => $utsPertemuan,
            ];
        }
        if (! empty($uasPertemuan)) {
            $this->uasData = [
                'tujuan' => 'Mengevaluasi capaian pembelajaran mahasiswa secara komprehensif pada akhir semester',
                'ruang_lingkup' => '<p>Ruang lingkup UAS mencakup seluruh materi semester, dengan penekanan pada pertemuan 9 hingga 15, termasuk proyek akhir dan kemampuan integrasi pengetahuan.</p>',
                'soal' => $uasPertemuan,
            ];
        }
    }

    public function clearDummyData(): void
    {
        foreach ($this->weeklyPlans as &$plan) {
            $plan['sub_cpmk'] = '';
            $plan['indikator'] = '';
            $plan['metode_penilaian'] = $this->emptyMetodePenilaianMap();
            $plan['metode_pembelajaran'] = [
                'daring' => false,
                'luring' => true,
                'teknik' => '',
                'metode' => '',
            ];
            $plan['pengalaman_belajar'] = '';
            $plan['pustaka'] = ['materi' => '', 'referensi_indices' => []];
            $plan['bobot'] = 0;
        }
        unset($plan);
        $this->tasks = [];
        $this->praktikPlans = [];
        $this->quizPlans = [];
        $this->mbkmPlans = [];
        $this->partisipasiPlans = [];
        $this->utsData = ['tujuan' => '', 'ruang_lingkup' => '', 'soal' => []];
        $this->uasData = ['tujuan' => '', 'ruang_lingkup' => '', 'soal' => []];
    }

    public function addPlanRow()
    {
        $lastPlan = end($this->weeklyPlans);
        $nextDate = Carbon::now();
        if ($lastPlan && ! empty($lastPlan['waktu'])) {
            if (preg_match('/(\d{2}-[A-Za-z]{3}-\d{4})/', $lastPlan['waktu'], $matches)) {
                try {
                    $nextDate = Carbon::parse($matches[1])->addWeek();
                } catch (\Exception $e) {
                    $nextDate = Carbon::now();
                }
            }
        }

        $index = count($this->weeklyPlans);
        $coordinator = User::find($this->koordinator_id);

        $days = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];
        $dayNameEn = $nextDate->format('l');
        $dayNameId = $days[$dayNameEn] ?? $dayNameEn;
        $dateFormatted = $nextDate->format('d-M-Y');

        $this->weeklyPlans[] = [
            'minggu' => $lastPlan ? $lastPlan['minggu'] + 1 : 1,
            'pertemuan' => 1,
            'waktu' => "Kelas A: {$dayNameId}, {$dateFormatted} (08:00-09:40)",
            'sub_cpmk' => [''],
            'indikator' => '',
            'metode_penilaian' => $this->emptyMetodePenilaianMap(),
            'metode_pembelajaran' => [
                'daring' => false,
                'luring' => true,
                'teknik' => '',
                'metode' => '',
            ],
            'pengalaman_belajar' => '',
            'pustaka' => ['materi' => '', 'referensi_indices' => []],
            'bobot' => 0,
            'pengampu_ids' => $this->koordinator_id ? [$this->koordinator_id] : [],
        ];
        $this->searchDosen[$index] = $coordinator ? $coordinator->name : '';
    }

    public function insertPlanRowAfter(int $afterIndex): void
    {
        $coordinator = User::find($this->koordinator_id);
        $newRow = [
            'minggu' => ($this->weeklyPlans[$afterIndex]['minggu'] ?? 0) + 1,
            'pertemuan' => ($this->weeklyPlans[$afterIndex]['pertemuan'] ?? 0) + 1,
            'waktu' => '',
            'sub_cpmk' => [''],
            'indikator' => '',
            'metode_penilaian' => $this->emptyMetodePenilaianMap(),
            'metode_pembelajaran' => ['daring' => false, 'luring' => true, 'teknik' => '', 'metode' => ''],
            'pengalaman_belajar' => '',
            'pustaka' => ['materi' => '', 'referensi_indices' => []],
            'bobot' => 0,
            'pengampu_ids' => $this->koordinator_id ? [$this->koordinator_id] : [],
        ];
        array_splice($this->weeklyPlans, $afterIndex + 1, 0, [$newRow]);
        // Rebuild searchDosen to match new indices
        $newSearchDosen = [];
        foreach ($this->weeklyPlans as $i => $p) {
            $newSearchDosen[$i] = $this->searchDosen[$i] ?? ($coordinator ? $coordinator->name : '');
        }
        // Insert a blank entry for the new row
        array_splice($newSearchDosen, $afterIndex + 1, 0, [$coordinator ? $coordinator->name : '']);
        $this->searchDosen = array_values($newSearchDosen);
        $this->weeklyPlans = array_values($this->weeklyPlans);
    }

    public function addSubCpmkToRow(int $rowIndex): void
    {
        $this->weeklyPlans[$rowIndex]['sub_cpmk'][] = '';
    }

    public function removeSubCpmkFromRow(int $rowIndex, int $subIndex): void
    {
        if (count($this->weeklyPlans[$rowIndex]['sub_cpmk'] ?? []) > 1) {
            array_splice($this->weeklyPlans[$rowIndex]['sub_cpmk'], $subIndex, 1);
            $this->weeklyPlans[$rowIndex]['sub_cpmk'] = array_values($this->weeklyPlans[$rowIndex]['sub_cpmk']);
        } else {
            $this->weeklyPlans[$rowIndex]['sub_cpmk'] = [''];
        }
    }

    public function addPengampuToRow(int $rowIndex, $userId = null, ?string $userName = null): void
    {
        $ids = (array) ($this->weeklyPlans[$rowIndex]['pengampu_ids'] ?? []);
        $val = ($userId && is_numeric($userId) && (int) $userId > 0) ? (int) $userId : trim((string) ($userId ?: $userName));
        if ($val !== '' && ! in_array($val, $ids)) {
            $this->weeklyPlans[$rowIndex]['pengampu_ids'][] = $val;

            if (is_numeric($val)) {
                $user = User::find((int) $val);
                if ($user) {
                    $this->pengampu_ids = array_values(array_filter(
                        (array) $this->pengampu_ids,
                        fn ($pid) => strtolower(trim((string) $pid)) !== strtolower(trim($user->name))
                    ));
                }
            }
            if (! in_array($val, (array) $this->pengampu_ids, true)) {
                $this->pengampu_ids[] = $val;
            }

            if (empty($this->weeklyPlans[$rowIndex]['pengampu_id'])) {
                $this->weeklyPlans[$rowIndex]['pengampu_id'] = $val;
            }
        }
    }

    public function removePengampuFromRow(int $rowIndex, $userId): void
    {
        $ids = (array) ($this->weeklyPlans[$rowIndex]['pengampu_ids'] ?? []);
        $ids = array_values(array_filter($ids, fn ($id) => (string) $id !== (string) $userId));
        $this->weeklyPlans[$rowIndex]['pengampu_ids'] = $ids;
    }

    public function addLainnyaToRow(int $rowIndex): void
    {
        $mp = $this->weeklyPlans[$rowIndex]['metode_penilaian'] ?? [];
        $n = 0;
        while (isset($mp['Lainnya_'.$n])) {
            $n++;
        }
        $this->weeklyPlans[$rowIndex]['metode_penilaian']['Lainnya_'.$n] = ['checked' => true, 'bobot' => 0, 'custom' => ''];
    }

    public function addLainnyas(int $rowIndex): void
    {
        $this->addLainnyaToRow($rowIndex);
    }

    public function removeLainnyaFromRow(int $rowIndex, string $key): void
    {
        unset($this->weeklyPlans[$rowIndex]['metode_penilaian'][$key]);
    }

    public function removeLainnya(int $rowIndex, string $key): void
    {
        $this->removeLainnyaFromRow($rowIndex, $key);
    }

    public function removePlanRow($index)
    {
        unset($this->weeklyPlans[$index]);
        $this->weeklyPlans = array_values($this->weeklyPlans);
        if (isset($this->searchDosen[$index])) {
            unset($this->searchDosen[$index]);
            $this->searchDosen = array_values($this->searchDosen);
        }
    }

    public function reorderWeeklyPlans(int $fromIndex, int $toIndex): void
    {
        if (! isset($this->weeklyPlans[$fromIndex]) || ! isset($this->weeklyPlans[$toIndex])) {
            return;
        }

        if ($fromIndex === $toIndex) {
            return;
        }

        $contentKeys = [
            'sub_cpmk',
            'indikator',
            'metode_penilaian',
            'metode_pembelajaran',
            'pengalaman_belajar',
            'pustaka',
            'bobot',
            'pengampu_ids',
            'pengampu_id',
        ];

        $contents = [];
        $taskMap = [];
        $praktikMap = [];
        $quizMap = [];
        $mbkmMap = [];
        $partisipasiMap = [];

        foreach ($this->weeklyPlans as $idx => $p) {
            $pertemuan = (int) ($p['pertemuan'] ?? ($idx + 1));
            $c = [];
            foreach ($contentKeys as $k) {
                $c[$k] = $p[$k] ?? null;
            }
            $contents[] = $c;

            $taskMap[$idx] = $this->tasks[$pertemuan] ?? ['tujuan' => '', 'uraian' => '', 'kriteria' => ''];
            $praktikMap[$idx] = $this->praktikPlans[$pertemuan] ?? ['tujuan' => '', 'uraian' => '', 'kriteria' => ''];
            $quizMap[$idx] = $this->quizPlans[$pertemuan] ?? '';
            $mbkmMap[$idx] = $this->mbkmPlans[$pertemuan] ?? ['tujuan' => '', 'uraian' => '', 'kriteria' => ''];
            $partisipasiMap[$idx] = $this->partisipasiPlans[$pertemuan] ?? '';
        }

        $draggedContent = array_splice($contents, $fromIndex, 1)[0];
        array_splice($contents, $toIndex, 0, [$draggedContent]);

        $draggedTask = array_splice($taskMap, $fromIndex, 1)[0];
        array_splice($taskMap, $toIndex, 0, [$draggedTask]);

        $draggedPraktik = array_splice($praktikMap, $fromIndex, 1)[0];
        array_splice($praktikMap, $toIndex, 0, [$draggedPraktik]);

        $draggedQuiz = array_splice($quizMap, $fromIndex, 1)[0];
        array_splice($quizMap, $toIndex, 0, [$draggedQuiz]);

        $draggedMbkm = array_splice($mbkmMap, $fromIndex, 1)[0];
        array_splice($mbkmMap, $toIndex, 0, [$draggedMbkm]);

        $draggedPartisipasi = array_splice($partisipasiMap, $fromIndex, 1)[0];
        array_splice($partisipasiMap, $toIndex, 0, [$draggedPartisipasi]);

        foreach ($this->weeklyPlans as $idx => &$plan) {
            $pertemuan = (int) ($plan['pertemuan'] ?? ($idx + 1));
            foreach ($contentKeys as $k) {
                $plan[$k] = $contents[$idx][$k] ?? null;
            }

            $this->tasks[$pertemuan] = $taskMap[$idx];
            $this->praktikPlans[$pertemuan] = $praktikMap[$idx];
            $this->quizPlans[$pertemuan] = $quizMap[$idx];
            $this->mbkmPlans[$pertemuan] = $mbkmMap[$idx];
            $this->partisipasiPlans[$pertemuan] = $partisipasiMap[$idx];
        }
        unset($plan);
    }

    public function addBlankTask(): void
    {
        // No-op: tasks are now auto-driven by weeklyPlans metode_penilaian
    }

    public function addManualUtsSoal($pertemuan = null): void
    {
        if (! is_array($this->utsData['soal'] ?? null)) {
            $this->utsData['soal'] = [];
        }

        $existingKeys = array_keys($this->utsData['soal']);
        $nextKey = 'manual_uts_'.(count($existingKeys) + 1).'_'.rand(100, 999);
        $pVal = $pertemuan ? (int) $pertemuan : 8;

        $this->utsData['soal'][$nextKey] = [
            'pertemuan' => $pVal,
            'jumlah_soal' => 5,
            'level_kognitif' => 'C2 - Memahami',
            'tipe_soal' => 'Essay',
            'bobot' => 20,
        ];
    }

    public function removeUtsSoal($key): void
    {
        if (isset($this->utsData['soal'][$key])) {
            unset($this->utsData['soal'][$key]);
        }
    }

    public function addManualUasSoal($pertemuan = null): void
    {
        if (! is_array($this->uasData['soal'] ?? null)) {
            $this->uasData['soal'] = [];
        }

        $existingKeys = array_keys($this->uasData['soal']);
        $nextKey = 'manual_uas_'.(count($existingKeys) + 1).'_'.rand(100, 999);
        $pVal = $pertemuan ? (int) $pertemuan : 16;

        $this->uasData['soal'][$nextKey] = [
            'pertemuan' => $pVal,
            'jumlah_soal' => 5,
            'level_kognitif' => 'C3 - Aplikasi',
            'tipe_soal' => 'Essay',
            'bobot' => 20,
        ];
    }

    public function removeUasSoal($key): void
    {
        if (isset($this->uasData['soal'][$key])) {
            unset($this->uasData['soal'][$key]);
        }
    }

    public function addKriteria($taskIndex): void
    {
        // No-op: kriteria is now managed via CKEditor HTML
    }

    public function selectMk($kode, $nama)
    {
        $this->kode_mk = $kode;
        $this->searchMk = $kode.' - '.$nama;

        $mk = MataKuliah::where('kode_mk', $kode)->first();
        if ($mk) {
            $this->deskripsi = $mk->deskripsi;
        }

        if (! $this->is_manual_bahan_kajian) {
            $this->loadBahanKajianFromSubCpmk();
        } else {
            $subCpmkMaterials = $this->getSubCpmkMaterials();
            $html = '<ul>';
            foreach ($subCpmkMaterials as $item) {
                if (! empty($item)) {
                    $html .= '<li>'.e($item).'</li>';
                }
            }
            $html .= '</ul>';
            $this->manual_bahan_kajian = $html;
        }
    }

    public function getSubCpmkMaterials(): array
    {
        if (! $this->kode_mk) {
            return [];
        }

        $mk = MataKuliah::where('kode_mk', $this->kode_mk)->first();
        $prodi = $mk ? $mk->prodi : (Auth::user()->profil->prodi ?? null);
        $kurikulumId = $this->kurikulumId ?? ($mk ? $mk->kurikulum_id : null);

        $bkProdis = [
            'Profesi Ners',
            'S1 Keperawatan',
            'D3 Keperawatan',
            'S1 Farmasi',
            'Profesi Apoteker',
            'S1 Hukum',
            'S1 Manajemen',
            'S1 Teknik Robotika & Kecerdasan Buatan',
        ];
        $isBkProdi = in_array($prodi, $bkProdis);

        // 1. For non-BK prodis (e.g. S1 Informatika) or OBEM courses, load Sub-CPMK materi_pembelajaran first
        if (! $isBkProdi) {
            $subCpmkList = $this->loadListSubCpmk();
            if ($subCpmkList->isNotEmpty()) {
                $subMaterials = $subCpmkList
                    ->pluck('materi_pembelajaran')
                    ->flatMap(function ($val) {
                        $normalized = preg_replace('/<\/(p|li|div)>/i', '|||', (string) $val);
                        $normalized = preg_replace('/<(br\s*\/?)>/i', '|||', $normalized);
                        $clean = strip_tags($normalized);
                        $clean = html_entity_decode($clean);
                        $clean = str_replace("\xc2\xa0", ' ', $clean);
                        $clean = str_replace('&nbsp;', ' ', $clean);
                        $parts = explode('|||', $clean);

                        return array_map('trim', $parts);
                    })
                    ->filter(fn ($val) => $val !== '' && $val !== '-')
                    ->unique()
                    ->values()
                    ->toArray();

                if (! empty($subMaterials)) {
                    return $subMaterials;
                }
            }
        }

        // 2. Check if BkMk mappings exist for this kode_mk OR prodi uses BK (Ners/Keperawatan)
        $bkMkQuery = BkMk::where('kode_mk', $this->kode_mk);
        if ($kurikulumId) {
            $bkMkQuery->where('kurikulum_id', $kurikulumId);
        }
        $bkMks = $bkMkQuery->get();

        if ($bkMks->isNotEmpty() || $isBkProdi) {
            $bks = [];
            foreach ($bkMks as $item) {
                $bkModel = BahanKajian::where('kode_bk', $item->kode_bk)
                    ->when($prodi, fn ($q) => $q->where('prodi', $prodi))
                    ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                    ->first();

                if (! $bkModel) {
                    $bkModel = BahanKajian::where('kode_bk', $item->kode_bk)
                        ->when($prodi, fn ($q) => $q->where('prodi', $prodi))
                        ->first();
                }

                if (! $bkModel) {
                    $bkModel = BahanKajian::where('kode_bk', $item->kode_bk)->first();
                }

                if ($bkModel && ! empty(trim((string) $bkModel->bahan_kajian))) {
                    $bks[] = trim((string) $bkModel->bahan_kajian);
                } elseif (! empty(trim((string) $item->kode_bk))) {
                    $bks[] = trim((string) $item->kode_bk);
                }
            }

            $bks = array_values(array_unique(array_filter($bks)));

            if (empty($bks)) {
                $bks = DB::table('cpl_mk')
                    ->join('cpl_bk', 'cpl_mk.kode_cpl', '=', 'cpl_bk.kode_cpl')
                    ->join('bahan_kajian', 'cpl_bk.kode_bk', '=', 'bahan_kajian.kode_bk')
                    ->where('cpl_mk.kode_mk', $this->kode_mk)
                    ->when($prodi, function ($q) use ($prodi) {
                        $q->where('bahan_kajian.prodi', $prodi);
                    })
                    ->select('bahan_kajian.bahan_kajian')
                    ->distinct()
                    ->pluck('bahan_kajian')
                    ->filter()
                    ->toArray();
            }

            if (empty($bks) && $prodi) {
                $bks = BahanKajian::where('prodi', $prodi)
                    ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                    ->pluck('bahan_kajian')
                    ->filter()
                    ->unique()
                    ->values()
                    ->toArray();
            }

            if (! empty($bks)) {
                return array_values(array_unique(array_filter($bks)));
            }
        }

        // 3. Fallback to active weeklyPlans in memory if available
        if (! empty($this->weeklyPlans)) {
            $weeklyMaterials = [];
            foreach ($this->weeklyPlans as $plan) {
                $materi = $plan['pustaka']['materi'] ?? '';
                if (is_string($materi) && trim($materi) !== '') {
                    $clean = trim(strip_tags($materi));
                    if ($clean !== '' && $clean !== '-') {
                        $weeklyMaterials[] = $clean;
                    }
                }
            }
            $weeklyMaterials = array_values($weeklyMaterials);
            if (! empty($weeklyMaterials)) {
                return $weeklyMaterials;
            }
        }

        // 4. Check saved RPS details if editing an existing RPS
        if ($this->rpsId) {
            $rps = Rps::with('details')->find($this->rpsId);
            if ($rps && $rps->details && $rps->details->count() > 0) {
                $detailMaterials = [];
                foreach ($rps->details->sortBy('minggu') as $detail) {
                    $pustakaList = $detail->pustaka;
                    if (is_string($pustakaList)) {
                        $decoded = json_decode($pustakaList, true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            $pustakaList = $decoded;
                        }
                    }
                    $m = is_array($pustakaList) ? ($pustakaList['materi'] ?? '') : (is_string($pustakaList) ? $pustakaList : '');
                    $mClean = trim(strip_tags($m));
                    if ($mClean !== '' && $mClean !== '-') {
                        $detailMaterials[] = $mClean;
                    }
                }
                $detailMaterials = array_values($detailMaterials);
                if (! empty($detailMaterials)) {
                    return $detailMaterials;
                }
            }
        }

        return [];
    }

    public function loadBahanKajianFromSubCpmk()
    {
        if ($this->is_manual_bahan_kajian) {
            return;
        }

        $this->bahan_kajian = $this->getSubCpmkMaterials();
    }

    public function updatedIsManualBahanKajian($value)
    {
        if ($value) {
            if (empty($this->manual_bahan_kajian)) {
                $html = '<ul>';
                foreach ($this->bahan_kajian as $item) {
                    if (! empty($item)) {
                        $html .= '<li>'.e($item).'</li>';
                    }
                }
                $html .= '</ul>';
                $this->manual_bahan_kajian = $html;
            }
        } else {
            $this->loadBahanKajianFromSubCpmk();
        }
    }

    public function selectKoordinator($id, $name)
    {
        $this->koordinator_id = $id;
        $this->searchKoordinator = $name;
    }

    public function selectPrasyarat($kode, $nama)
    {
        $this->prasyarat_kode_mk = $kode;
        $this->searchPrasyarat = $kode ? ($kode.' - '.$nama) : '';
    }

    public function selectDosen($index, $id, $name)
    {
        $this->weeklyPlans[$index]['pengampu_id'] = $id;
        $this->searchDosen[$index] = $name;
    }

    public function selectUtsPembuat($index, $id, $name)
    {
        $this->utsItems[$index]['pembuat_id'] = $id;
        $this->searchUtsPembuat[$index] = $name;
    }

    public function selectUasPembuat($index, $id, $name)
    {
        $this->uasItems[$index]['pembuat_id'] = $id;
        $this->searchUasPembuat[$index] = $name;
    }

    public function getPengampuFromPlans(): Collection
    {
        $dosenIds = collect($this->weeklyPlans)->pluck('pengampu_id')->filter()->unique()->toArray();
        if (empty($dosenIds)) {
            return collect();
        }

        return User::whereIn('id', $dosenIds)->with('profil')->get();
    }

    public function getSelectedPengampuItemsProperty(): array
    {
        $items = [];
        $seenUserIds = [];
        $seenNames = [];

        foreach ((array) $this->pengampu_ids as $val) {
            if (is_numeric($val) && (int) $val > 0) {
                $user = User::find((int) $val);
                if ($user && ! in_array((int) $user->id, $seenUserIds, true)) {
                    $items[] = [
                        'id' => (int) $user->id,
                        'name' => $user->name,
                        'is_manual' => false,
                    ];
                    $seenUserIds[] = (int) $user->id;
                    $seenNames[] = strtolower(trim($user->name));

                    continue;
                }
            }
            if (is_string($val) && trim($val) !== '') {
                $name = trim($val);
                $lowerName = strtolower($name);
                $existingUser = User::where('name', $name)->first();
                if ($existingUser) {
                    if (in_array((int) $existingUser->id, $seenUserIds, true)) {
                        continue;
                    }
                    $items[] = [
                        'id' => (int) $existingUser->id,
                        'name' => $existingUser->name,
                        'is_manual' => false,
                    ];
                    $seenUserIds[] = (int) $existingUser->id;
                    $seenNames[] = $lowerName;

                    continue;
                }
                if (! in_array($lowerName, $seenNames, true)) {
                    $items[] = [
                        'id' => $name,
                        'name' => $name,
                        'is_manual' => true,
                    ];
                    $seenNames[] = $lowerName;
                }
            }
        }

        return $items;
    }

    public function addPengampu($id, $name)
    {
        $val = ($id && is_numeric($id) && (int) $id > 0) ? (int) $id : trim((string) $name);
        if ($val !== '') {
            if (is_numeric($val)) {
                $user = User::find((int) $val);
                if ($user) {
                    $this->pengampu_ids = array_values(array_filter(
                        (array) $this->pengampu_ids,
                        fn ($pid) => strtolower(trim((string) $pid)) !== strtolower(trim($user->name))
                    ));
                }
            }
            if (! in_array($val, $this->pengampu_ids, true)) {
                $this->pengampu_ids[] = $val;
            }
        }
        $this->searchDosenPengampu = '';
    }

    public function addManualPengampu()
    {
        $name = trim((string) $this->searchDosenPengampu);
        if ($name !== '') {
            $user = User::where('name', $name)->first();
            $val = $user ? (int) $user->id : $name;
            if ($user) {
                $this->pengampu_ids = array_values(array_filter(
                    (array) $this->pengampu_ids,
                    fn ($pid) => strtolower(trim((string) $pid)) !== strtolower(trim($name))
                ));
            }
            if (! in_array($val, $this->pengampu_ids, true)) {
                $this->pengampu_ids[] = $val;
            }
        }
        $this->searchDosenPengampu = '';
    }

    public function removePengampu($id)
    {
        $targetIds = [(string) $id];
        if (is_numeric($id) && (int) $id > 0) {
            $user = User::find((int) $id);
            if ($user) {
                $targetIds[] = trim($user->name);
            }
        } elseif (is_string($id) && trim($id) !== '') {
            $user = User::where('name', trim($id))->first();
            if ($user) {
                $targetIds[] = (string) $user->id;
            }
        }

        $targetIdsLower = array_map('strtolower', $targetIds);

        // Filter header $this->pengampu_ids
        $this->pengampu_ids = array_values(array_filter(
            (array) $this->pengampu_ids,
            fn ($pid) => ! in_array((string) $pid, $targetIds, true) && ! in_array(strtolower(trim((string) $pid)), $targetIdsLower, true)
        ));

        // Remove from all weekly plans as well
        foreach ($this->weeklyPlans as $index => $plan) {
            $pIds = (array) ($plan['pengampu_ids'] ?? []);
            $newPIds = array_values(array_filter(
                $pIds,
                fn ($pid) => ! in_array((string) $pid, $targetIds, true) && ! in_array(strtolower(trim((string) $pid)), $targetIdsLower, true)
            ));
            $this->weeklyPlans[$index]['pengampu_ids'] = $newPIds;

            // If current primary pengampu_id was the removed one, update it
            $currentPId = (string) ($plan['pengampu_id'] ?? '');
            if (in_array($currentPId, $targetIds, true) || in_array(strtolower(trim($currentPId)), $targetIdsLower, true)) {
                $firstRemaining = reset($newPIds);
                $this->weeklyPlans[$index]['pengampu_id'] = ($firstRemaining && is_numeric($firstRemaining))
                    ? (int) $firstRemaining
                    : ($this->koordinator_id ?: null);
            }
        }
    }

    public function save(bool $redirect = true): mixed
    {
        try {
            $this->user_id = auth()->id();
            $user = auth()->user();

            if ($this->rpsId) {
                $existingRps = Rps::findOrFail($this->rpsId);
                $this->authorize('update', $existingRps);

                if (filled($this->kode_mk) && $existingRps->kode_mk !== $this->kode_mk) {
                    $this->authorize('create', [Rps::class, (string) $this->kode_mk]);
                }
            } elseif (filled($this->kode_mk)) {
                $this->authorize('create', [Rps::class, (string) $this->kode_mk]);
            }

            // Recalculate bobot for each plan based on active methods/techniques
            foreach ($this->weeklyPlans as &$plan) {
                $rowTotal = 0;
                if (is_array($plan['metode_penilaian'])) {
                    foreach ($plan['metode_penilaian'] as $label => $data) {
                        if (! empty($data['checked'])) {
                            $rowTotal += (float) ($data['bobot'] ?? 0);
                        }
                    }
                }
                $plan['bobot'] = $rowTotal;
            }
            unset($plan);

            $this->validate([
                'kode_mk' => 'required',
                'koordinator_id' => 'required',
                'tahun_ajaran' => 'required',
            ]);

            $savedRps = null;

            DB::transaction(function () use (&$savedRps) {
                $bahanKajianToSave = $this->is_manual_bahan_kajian
                    ? [$this->manual_bahan_kajian]
                    : $this->bahan_kajian;

                $hasAnyPenelitian = false;
                $hasAnyPkm = false;
                $pustakaToSave = [];

                foreach ((array) $this->pustaka as $item) {
                    if (is_array($item)) {
                        $text = trim($item['text'] ?? '');
                        $isPen = ! empty($item['is_penelitian']);
                        $isPkm = ! empty($item['is_pkm']);
                    } else {
                        $text = trim((string) $item);
                        $isPen = false;
                        $isPkm = false;
                    }

                    if ($text === '') {
                        continue;
                    }

                    if ($isPen) {
                        $hasAnyPenelitian = true;
                    }
                    if ($isPkm) {
                        $hasAnyPkm = true;
                    }

                    $cleanText = trim(str_replace(['[Hasil Penelitian]', '(Hasil Penelitian)', '[Hasil PkM]', '(Hasil PkM)', '[Hasil Penelitian, Hasil PkM]'], '', $text));

                    $tags = [];
                    if ($isPen) {
                        $tags[] = 'Hasil Penelitian';
                    }
                    if ($isPkm) {
                        $tags[] = 'Hasil PkM';
                    }

                    $tagStr = ! empty($tags) ? ' ['.implode(', ', $tags).']' : '';
                    $pustakaToSave[] = $cleanText.$tagStr;
                }

                $this->integrasi_penelitian = $hasAnyPenelitian;
                $this->integrasi_pkm = $hasAnyPkm;

                $jadwalSettings = [
                    'start_date' => $this->startDate,
                    'class_count' => (int) $this->classCount,
                    'class_schedules' => $this->classSchedules,
                ];

                if ($this->rpsId) {
                    $rps = Rps::findOrFail($this->rpsId);
                    $this->authorize('update', $rps);
                    $rps->update([
                        'kode_mk' => $this->kode_mk,
                        'koordinator_id' => $this->koordinator_id,
                        'deskripsi' => $this->deskripsi,
                        'bahan_kajian' => $bahanKajianToSave,
                        'pustaka' => $pustakaToSave,
                        'integrasi_penelitian' => $hasAnyPenelitian,
                        'integrasi_pkm' => $hasAnyPkm,
                        'prasyarat_kode_mk' => $this->prasyarat_kode_mk,
                        'user_id' => $this->user_id,
                        'tahun_ajaran' => $this->tahun_ajaran,
                        'jadwal_settings' => $jadwalSettings,
                    ]);

                    // Clean up children so we can recreate them
                    $rps->details()->delete();
                    $rps->tugas()->delete();
                    $rps->ujian()->delete();
                } else {
                    $rps = Rps::create([
                        'kode_mk' => $this->kode_mk,
                        'koordinator_id' => $this->koordinator_id,
                        'deskripsi' => $this->deskripsi,
                        'bahan_kajian' => $bahanKajianToSave,
                        'pustaka' => $pustakaToSave,
                        'integrasi_penelitian' => $hasAnyPenelitian,
                        'integrasi_pkm' => $hasAnyPkm,
                        'prasyarat_kode_mk' => $this->prasyarat_kode_mk,
                        'user_id' => $this->user_id,
                        'tahun_ajaran' => $this->tahun_ajaran,
                        'jadwal_settings' => $jadwalSettings,
                    ]);
                    $this->rpsId = $rps->id;
                }

                $savedRps = $rps;

                // Collect all candidate pengampu entries from header AND all weekly plan rows
                $allPengampuInputs = (array) $this->pengampu_ids;
                foreach ($this->weeklyPlans as $plan) {
                    foreach ((array) ($plan['pengampu_ids'] ?? []) as $rowPId) {
                        if ($rowPId !== null && trim((string) $rowPId) !== '') {
                            $allPengampuInputs[] = $rowPId;
                        }
                    }
                }

                $userIdsToSync = [];
                $mapManualToUserId = [];
                foreach ($allPengampuInputs as $pId) {
                    if (is_numeric($pId) && (int) $pId > 0) {
                        $userIdsToSync[] = (int) $pId;
                    } elseif (is_string($pId) && trim($pId) !== '') {
                        $name = trim($pId);
                        $user = User::where('name', $name)->first();
                        if (! $user) {
                            $slug = Str::slug($name);
                            $hash = substr(md5($name), 0, 6);
                            $user = new User([
                                'name' => $name,
                                'email' => "dosen_{$slug}_{$hash}@dosen.local",
                                'password' => bcrypt('password'),
                            ]);
                            $user->forceFill([
                                'role' => 'dosen',
                                'level' => 0,
                            ])->save();
                            DosenProfil::create([
                                'user_id' => $user->id,
                                'nik' => 'DOSEN_'.$user->id.'_'.rand(100, 999),
                                'prodi' => Prodi::currentName(),
                                'fakultas' => Fakultas::currentName(),
                            ]);
                        }
                        $userIdsToSync[] = $user->id;
                        $mapManualToUserId[$name] = $user->id;
                    }
                }
                $userIdsToSync = array_values(array_unique($userIdsToSync));
                $rps->pengampu()->sync($userIdsToSync);
                $this->pengampu_ids = $userIdsToSync;

                foreach ($this->weeklyPlans as $plan) {
                    $planData = $plan;
                    unset($planData['_partisipasi_key'], $planData['metodePenilaianMappings']);

                    // Serialize metode_penilaian — dynamic Lainnya_N keys are saved with their custom name as the label
                    $activeMp = [];
                    if (is_array($planData['metode_penilaian'])) {
                        foreach ($planData['metode_penilaian'] as $label => $data) {
                            if (! empty($data['checked'])) {
                                if (str_starts_with($label, 'Lainnya_')) {
                                    // Save each Lainnya_N as its own entry keyed by dynamic label
                                    $activeMp[] = [
                                        'label' => $data['custom'] ?: 'Lainnya',
                                        'bobot' => (float) ($data['bobot'] ?? 0),
                                        'custom' => $data['custom'] ?? '',
                                    ];
                                } else {
                                    $activeMp[] = [
                                        'label' => $label,
                                        'bobot' => (float) ($data['bobot'] ?? 0),
                                        'custom' => $data['custom'] ?? '',
                                    ];
                                }
                            }
                        }
                    }
                    $planData['metode_penilaian'] = json_encode($activeMp);

                    if (is_array($planData['metode_pembelajaran'] ?? null)) {
                        $planData['metode_pembelajaran'] = json_encode($planData['metode_pembelajaran']);
                    }
                    if (is_array($planData['pustaka'] ?? null)) {
                        $planData['pustaka'] = json_encode($planData['pustaka']);
                    }

                    // Serialize sub_cpmk as JSON array
                    $subCpmkArr = array_values(array_filter((array) ($planData['sub_cpmk'] ?? []), fn ($v) => trim((string) $v) !== ''));
                    $planData['sub_cpmk'] = json_encode($subCpmkArr ?: ['']);

                    // Serialize pengampu_ids + keep pengampu_id for backward compat
                    $pgIds = array_values(array_filter((array) ($planData['pengampu_ids'] ?? []), fn ($v) => $v !== null && trim((string) $v) !== ''));
                    $mappedPgIds = [];
                    foreach ($pgIds as $pId) {
                        if (is_numeric($pId) && (int) $pId > 0) {
                            $mappedPgIds[] = (int) $pId;
                        } elseif (is_string($pId) && trim($pId) !== '') {
                            $name = trim($pId);
                            if (isset($mapManualToUserId[$name])) {
                                $mappedPgIds[] = $mapManualToUserId[$name];
                            } else {
                                $u = User::where('name', $name)->first();
                                if ($u) {
                                    $mappedPgIds[] = $u->id;
                                } else {
                                    $mappedPgIds[] = $name;
                                }
                            }
                        }
                    }
                    $mappedPgIds = array_values(array_unique($mappedPgIds));
                    $planData['pengampu_ids'] = json_encode($mappedPgIds);
                    $firstNumeric = array_values(array_filter($mappedPgIds, fn ($v) => is_numeric($v) && (int) $v > 0));
                    $planData['pengampu_id'] = ! empty($firstNumeric) ? (int) $firstNumeric[0] : ($this->koordinator_id ?: (auth()->id() ?: 1));

                    RpsDetail::create(array_merge($planData, ['rps_id' => $rps->id]));
                }

                foreach ($this->weeklyPlans as $plan) {
                    $hasTugas = false;
                    if (is_array($plan['metode_penilaian'] ?? null)) {
                        if (! empty($plan['metode_penilaian']['Tugas']['checked'])) {
                            $hasTugas = true;
                        }
                    }
                    if ($hasTugas) {
                        $pertemuan = (int) $plan['pertemuan'];
                        $tData = $this->tasks[$pertemuan] ?? [
                            'tujuan' => '',
                            'uraian' => '',
                            'kriteria' => '',
                        ];
                        RpsTugas::create([
                            'rps_id' => $rps->id,
                            'pertemuan' => [$pertemuan],
                            'tujuan' => $tData['tujuan'] ?? '',
                            'uraian' => $tData['uraian'] ?? '',
                            'kriteria' => [
                                'type' => 'html',
                                'content' => $tData['kriteria'] ?? '',
                            ],
                        ]);
                    }
                }

                // Save Praktik plans
                foreach ($this->weeklyPlans as $plan) {
                    if (! empty($plan['metode_penilaian']['Praktik']['checked']) || ! empty($plan['metode_penilaian']['Praktik/ Unjuk Kerja']['checked'])) {
                        $pertemuan = (int) $plan['pertemuan'];
                        $pData = $this->praktikPlans[$pertemuan] ?? ['tujuan' => '', 'uraian' => '', 'kriteria' => ''];
                        RpsTugas::create([
                            'rps_id' => $rps->id,
                            'pertemuan' => [$pertemuan],
                            'tipe' => 'Praktik',
                            'tujuan' => $pData['tujuan'] ?? '',
                            'uraian' => $pData['uraian'] ?? '',
                            'kriteria' => ['type' => 'html', 'content' => $pData['kriteria'] ?? ''],
                        ]);
                    }
                }

                // Save Quiz plans
                foreach ($this->weeklyPlans as $plan) {
                    if (! empty($plan['metode_penilaian']['Quiz']['checked'])) {
                        $pertemuan = (int) $plan['pertemuan'];
                        RpsTugas::create([
                            'rps_id' => $rps->id,
                            'pertemuan' => [$pertemuan],
                            'tipe' => 'Quiz',
                            'uraian' => $this->quizPlans[$pertemuan] ?? '',
                        ]);
                    }
                }

                // Save MBKM plans
                foreach ($this->weeklyPlans as $plan) {
                    if (! empty($plan['metode_penilaian']['MBKM']['checked']) || ! empty($plan['metode_penilaian']['Kampus Berdampak']['checked'])) {
                        $pertemuan = (int) $plan['pertemuan'];
                        RpsTugas::create([
                            'rps_id' => $rps->id,
                            'pertemuan' => [$pertemuan],
                            'tipe' => 'MBKM',
                            'uraian' => $this->mbkmPlans[$pertemuan] ?? '',
                        ]);
                    }
                }

                // Save Partisipasi/Kehadiran plans
                foreach ($this->weeklyPlans as $plan) {
                    $partisipasiKey = null;
                    if (is_array($plan['metode_penilaian'] ?? null)) {
                        foreach ($plan['metode_penilaian'] as $lbl => $data) {
                            if (! empty($data['checked'])) {
                                $col = $this->getDisplayLabelToColumnMap()[$lbl] ?? null;
                                if ($col === 'kehadiran' || in_array($lbl, ['Keaktifan', 'Kehadiran', 'Partisipasi', 'Partisipasi - Analisis'])) {
                                    $partisipasiKey = ! empty($data['custom']) ? $data['custom'] : $lbl;
                                    break;
                                }
                            }
                        }
                    }
                    if ($partisipasiKey) {
                        $pertemuan = (int) $plan['pertemuan'];
                        RpsTugas::create([
                            'rps_id' => $rps->id,
                            'pertemuan' => [$pertemuan],
                            'tipe' => $partisipasiKey,
                            'uraian' => $this->partisipasiPlans[$pertemuan] ?? '',
                        ]);
                    }
                }

                // Collect pertemuans that have UTS or UAS checked
                $utsPertemunas = [];
                $uasPertemunas = [];
                foreach ($this->weeklyPlans as $plan) {
                    $pertemuanNum = (int) ($plan['pertemuan'] ?? 0);
                    $mp = $plan['metode_penilaian'] ?? [];
                    if (is_array($mp)) {
                        foreach ($mp as $k => $v) {
                            $checked = false;
                            $lbl = (string) $k;
                            $custom = '';
                            if (is_array($v)) {
                                $checked = ! empty($v['checked']);
                                $lbl = (string) ($v['label'] ?? $k);
                                $custom = (string) ($v['custom'] ?? '');
                            } elseif ($v) {
                                $checked = true;
                                $lbl = (string) $v;
                            }
                            if ($checked) {
                                $checkStr = strtolower($lbl.' '.$custom);
                                if (str_contains($checkStr, 'uts') || str_contains($checkStr, 'evaluasi 1')) {
                                    $utsPertemunas[] = $pertemuanNum;
                                }
                                if (str_contains($checkStr, 'uas') || str_contains($checkStr, 'evaluasi 2')) {
                                    $uasPertemunas[] = $pertemuanNum;
                                }
                            }
                        }
                    }
                }
                $utsPertemunas = array_unique($utsPertemunas);
                $uasPertemunas = array_unique($uasPertemunas);

                // Save UTS data if there are UTS meetings or UTS content/questions present
                $utsSoalList = is_array($this->utsData['soal'] ?? null) ? $this->utsData['soal'] : [];
                $hasUtsContent = ! empty($utsPertemunas)
                    || ! empty($utsSoalList)
                    || ! empty(trim((string) ($this->utsData['tujuan'] ?? '')))
                    || ! empty(trim((string) ($this->utsData['ruang_lingkup'] ?? '')));

                if ($hasUtsContent) {
                    RpsUjian::create([
                        'rps_id' => $rps->id,
                        'tipe' => 'UTS',
                        'materi' => [
                            'tujuan' => $this->utsData['tujuan'] ?? '',
                            'ruang_lingkup' => $this->utsData['ruang_lingkup'] ?? '',
                            'soal' => $utsSoalList,
                        ],
                        'jumlah_soal' => collect($utsSoalList)->sum('jumlah_soal'),
                        'tipe_soal' => collect($utsSoalList)->pluck('tipe_soal')->filter()->unique()->implode(', '),
                    ]);
                }

                // Save UAS data if there are UAS meetings or UAS content/questions present
                $uasSoalList = is_array($this->uasData['soal'] ?? null) ? $this->uasData['soal'] : [];
                $hasUasContent = ! empty($uasPertemunas)
                    || ! empty($uasSoalList)
                    || ! empty(trim((string) ($this->uasData['tujuan'] ?? '')))
                    || ! empty(trim((string) ($this->uasData['ruang_lingkup'] ?? '')));

                if ($hasUasContent) {
                    RpsUjian::create([
                        'rps_id' => $rps->id,
                        'tipe' => 'UAS',
                        'materi' => [
                            'tujuan' => $this->uasData['tujuan'] ?? '',
                            'ruang_lingkup' => $this->uasData['ruang_lingkup'] ?? '',
                            'soal' => $uasSoalList,
                        ],
                        'jumlah_soal' => collect($uasSoalList)->sum('jumlah_soal'),
                        'tipe_soal' => collect($uasSoalList)->pluck('tipe_soal')->filter()->unique()->implode(', '),
                    ]);
                }
            });

            if ($redirect) {
                session()->flash('message', $this->rpsId ? 'RPS berhasil diperbarui.' : 'RPS berhasil disimpan.');

                return redirect()->route('rps.index');
            }

            session()->flash('message', 'RPS berhasil diperbarui.');

            return $savedRps;
        } catch (AuthorizationException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->addError('general', 'Gagal menyimpan RPS: '.$e->getMessage());

            return null;
        }
    }

    public function saveAndPreview()
    {
        $rps = $this->save(redirect: false);

        if ($rps && ! $this->getErrorBag()->any()) {
            $this->dispatch('open-pdf-preview', url: route('rps.pdf', $rps->id));
        }
    }

    public function submitRevision(): void
    {
        if (! $this->rpsId) {
            return;
        }

        $rps = Rps::findOrFail($this->rpsId);
        $this->authorize('update', $rps);

        $this->save(redirect: false);
        $rps->fresh()->markAsRevised(auth()->user());
        session()->flash('message', 'RPS berhasil diperbarui dan ditandai Sudah Direvisi untuk Kaprodi/Dekan.');
    }

    public function render()
    {
        $this->updateMetodePenilaianMappings();

        // Ensure all checked meetings are initialized in their respective plan arrays
        foreach ($this->weeklyPlans as $plan) {
            $pertemuan = (int) $plan['pertemuan'];
            $mp = $plan['metode_penilaian'] ?? [];

            if (is_array($mp)) {
                if (! empty($mp['Tugas']['checked']) && ! isset($this->tasks[$pertemuan])) {
                    $this->tasks[$pertemuan] = ['tujuan' => '', 'uraian' => '', 'kriteria' => ''];
                }
                if ((! empty($mp['Praktik']['checked']) || ! empty($mp['Praktik/ Unjuk Kerja']['checked'])) && ! isset($this->praktikPlans[$pertemuan])) {
                    $this->praktikPlans[$pertemuan] = ['tujuan' => '', 'uraian' => '', 'kriteria' => ''];
                }
                if (! empty($mp['Quiz']['checked']) && ! isset($this->quizPlans[$pertemuan])) {
                    $this->quizPlans[$pertemuan] = '';
                }
                if ((! empty($mp['MBKM']['checked']) || ! empty($mp['Kampus Berdampak']['checked'])) && ! isset($this->mbkmPlans[$pertemuan])) {
                    $this->mbkmPlans[$pertemuan] = '';
                }
                foreach ($mp as $lbl => $data) {
                    if (! empty($data['checked'])) {
                        $col = $this->getDisplayLabelToColumnMap()[$lbl] ?? null;
                        if ($col === 'kehadiran' || in_array($lbl, ['Keaktifan', 'Kehadiran', 'Partisipasi', 'Partisipasi - Analisis'])) {
                            if (! isset($this->partisipasiPlans[$pertemuan])) {
                                $this->partisipasiPlans[$pertemuan] = '';
                            }
                            break;
                        }
                    }
                }
                // Initialize UTS/UAS soal entries for checked pertemuan
                if ((! empty($mp['UTS']['checked']) || ! empty($mp['Evaluasi 1']['checked'])) && ! isset($this->utsData['soal'][$pertemuan])) {
                    $this->utsData['soal'][$pertemuan] = ['jumlah_soal' => 0, 'level_kognitif' => '', 'tipe_soal' => '', 'bobot' => 0];
                }
                if ((! empty($mp['UAS']['checked']) || ! empty($mp['Evaluasi 2']['checked'])) && ! isset($this->uasData['soal'][$pertemuan])) {
                    $this->uasData['soal'][$pertemuan] = ['jumlah_soal' => 0, 'level_kognitif' => '', 'tipe_soal' => '', 'bobot' => 0];
                }
            }
        }

        return view('livewire.rps-manager', [
            'mataKuliahs' => MataKuliah::visibleFor(auth()->user())->where(function ($q) {
                $q->where('kode_mk', 'like', '%'.$this->searchMk.'%')
                    ->orWhere('nama_mk', 'like', '%'.$this->searchMk.'%');
            })->take(10)->get(),
            'dosens' => User::validDosen()
                ->where('name', 'like', '%'.$this->searchKoordinator.'%')
                ->take(10)->get(),
            'dosensPengampu' => User::validDosen()
                ->where('name', 'like', '%'.$this->searchDosenPengampu.'%')
                ->take(10)->get(),
            'prasyaratMks' => MataKuliah::where(function ($q) {
                $q->where('kode_mk', 'like', '%'.$this->searchPrasyarat.'%')
                    ->orWhere('nama_mk', 'like', '%'.$this->searchPrasyarat.'%');
            })->take(10)->get(),
            'allDosens' => User::select(['id', 'name'])->get(),
            'selectedPengampu' => User::whereIn('id', $this->pengampu_ids)->get(),
            'listSubCpmk' => tap(
                $this->loadListSubCpmk(),
                function ($list) {
                    $this->subCpmkMaterialsMap = $list->pluck('materi_pembelajaran', 'kode_sub_cpmk')->toArray();
                }
            ),
        ])->layout('layouts.app');
    }

    public function emptyMetodePenilaianMap(): array
    {
        $mpMap = [];
        foreach ($this->getMetodePenilaianLabels() as $lbl) {
            // Lainnya is not pre-populated; entries are added dynamically via addLainnyaToRow()
            if ($lbl === 'Lainnya') {
                continue;
            }
            $mpMap[$lbl] = ['checked' => false, 'bobot' => 0, 'custom' => ''];
        }

        return $mpMap;
    }

    public function getMetodePenilaianLabels(): array
    {
        $prodi = auth()->user()->profil->prodi ?? Prodi::currentName();

        if ($prodi === 'S1 Farmasi' || $prodi === 'Profesi Apoteker') {
            return [
                'MBKM' => 'Kampus Berdampak',
                'Kehadiran' => 'Partisipasi',
                'Tugas' => 'Tugas',
                'Quiz' => 'Quiz',
                'UTS' => 'Ujian Teori',
                'UAS' => 'Unjuk Kerja Praktik',
                'Praktik' => 'Ujian Praktik',
                'Lainnya' => 'Lainnya',
            ];
        }

        if ($prodi === 'S1 Kebidanan' || $prodi === 'D4 Keperawatan Anestesiologi') {
            return [
                'MBKM' => 'Kampus Berdampak',
                'Kehadiran' => 'Keaktifan',
                'Tugas' => 'Tugas',
                'Quiz' => 'Quiz',
                'UTS' => 'Evaluasi 1',
                'UAS' => 'Evaluasi 2',
                'Praktik/ Unjuk Kerja' => 'Praktik/ Unjuk Kerja',
                'Lainnya' => 'Lainnya',
            ];
        }

        if ($prodi === 'S1 Hukum') {
            return [
                'MBKM' => 'Kampus Berdampak',
                'Partisipasi' => 'Partisipasi',
                'Observasi' => 'Observasi',
                'Unjuk Kerja' => 'Unjuk Kerja',
                'UTS' => 'UTS',
                'UAS' => 'UAS',
                'Tes Lisan' => 'Tes Lisan',
                'Lainnya' => 'Lainnya',
            ];
        }

        if ($prodi === 'Profesi Ners') {
            return [
                'MBKM' => 'Kampus Berdampak',
                'Partisipasi - Analisis' => 'Partisipasi - Analisis',
                'Observasi' => 'Observasi',
                'Tes Tulis' => 'Tes Tulis',
                'Praktik/ Unjuk Kerja' => 'Praktik/ Unjuk Kerja',
                'Lainnya' => 'Lainnya',
            ];
        }

        return [
            'MBKM' => 'Kampus Berdampak',
            'Kehadiran' => 'Keaktifan',
            'Tugas' => 'Tugas',
            'Quiz' => 'Quiz',
            'UTS' => 'UTS',
            'UAS' => 'UAS',
            'Praktik' => 'Praktik',
            'Lainnya' => 'Lainnya',
        ];
    }

    public function getDisplayLabelToColumnMap(): array
    {
        $labels = $this->getMetodePenilaianLabels();
        $keyToColumn = [
            'MBKM' => 'mbkm',
            'Kehadiran' => 'kehadiran',
            'Partisipasi' => 'kehadiran',
            'Partisipasi - Analisis' => 'kehadiran',
            'Tugas' => 'tugas',
            'Observasi' => 'tugas',
            'Quiz' => 'quiz',
            'Unjuk Kerja' => 'quiz',
            'UTS' => 'uts',
            'Tes Tulis' => 'uts',
            'UAS' => 'uas',
            'Praktik' => 'praktik',
            'Praktik/ Unjuk Kerja' => 'praktik',
            'Tes Lisan' => 'praktik',
        ];

        $map = [];
        foreach ($labels as $key => $displayLabel) {
            if ($key === 'Lainnya') {
                continue;
            }
            if (isset($keyToColumn[$key])) {
                $map[$displayLabel] = $keyToColumn[$key];
            }
        }

        return $map;
    }

    public function getMetodePenilaianSumsAndLimits(): array
    {
        $labelToColumn = $this->getDisplayLabelToColumnMap();
        $sums = [
            'mbkm' => 0,
            'kehadiran' => 0,
            'tugas' => 0,
            'quiz' => 0,
            'uts' => 0,
            'uas' => 0,
            'praktik' => 0,
        ];

        foreach ($this->weeklyPlans as $plan) {
            if (is_array($plan['metode_penilaian'] ?? null)) {
                foreach ($plan['metode_penilaian'] as $displayLabel => $data) {
                    if (! empty($data['checked'])) {
                        $col = $labelToColumn[$displayLabel] ?? null;
                        if ($col && isset($sums[$col])) {
                            $sums[$col] += (float) ($data['bobot'] ?? 0);
                        }
                    }
                }
            }
        }

        $limits = DB::table('metode_penilaian')
            ->where('kode_mk', $this->kode_mk)
            ->selectRaw('SUM(mbkm) as mbkm, SUM(kehadiran) as kehadiran, SUM(tugas) as tugas, SUM(quiz) as quiz, SUM(uts) as uts, SUM(uas) as uas, SUM(praktik) as praktik')
            ->first();

        $result = [];
        foreach ($labelToColumn as $displayLabel => $col) {
            $limitVal = $limits ? (float) ($limits->$col ?? 0) : 0;
            $result[$displayLabel] = [
                'sum' => $sums[$col],
                'limit' => $limitVal,
            ];
        }

        return $result;
    }

    public function updateMetodePenilaianMappings(): void
    {
        if (! $this->kode_mk) {
            $this->metodePenilaianMappings = [];

            return;
        }

        $mappings = DB::table('metode_penilaian')
            ->where('kode_mk', $this->kode_mk)
            ->get();

        $labelToColumn = $this->getDisplayLabelToColumnMap();

        $result = [];
        foreach ($mappings as $map) {
            $activeCols = [];
            foreach ($labelToColumn as $displayLabel => $col) {
                if (isset($map->$col) && (float) $map->$col > 0) {
                    $activeCols[] = $displayLabel;
                }
            }
            $result[$map->kode_sub_cpmk] = $activeCols;
        }

        $this->metodePenilaianMappings = $result;
    }

    protected function loadListSubCpmk()
    {
        if (! $this->kode_mk) {
            return collect();
        }

        $relations = RelasiCapaian::where('kode_mk', $this->kode_mk)->get();

        if ($relations->isEmpty()) {
            return collect();
        }

        $codes = $relations->pluck('kode_sub_cpmk')->filter()->unique()->toArray();
        $prodis = $relations->pluck('prodi')->filter()->unique()->toArray();
        $kurikulumIds = $relations->pluck('kurikulum_id')->filter()->unique()->toArray();

        return SubCpmk::whereIn('kode_sub_cpmk', $codes)
            ->whereIn('prodi', $prodis)
            ->whereIn('kurikulum_id', $kurikulumIds)
            ->get();
    }

    public function getMetodePenilaianSummary(): string
    {
        if (! $this->kode_mk) {
            return "- Belum memilih Mata Kuliah.\n";
        }

        $metodes = DB::table('metode_penilaian')
            ->where('kode_mk', $this->kode_mk)
            ->get();

        if ($metodes->isEmpty()) {
            return "- Belum ada data spesifik Metode Penilaian di http://127.0.0.1:8000/kurikulum-obe/metodepenilaian.\n";
        }

        $summary = '';
        $grandTotal = 0;

        foreach ($metodes as $m) {
            $subTotal = (float) ($m->mbkm ?? 0)
                + (float) ($m->kehadiran ?? 0)
                + (float) ($m->tugas ?? 0)
                + (float) ($m->quiz ?? 0)
                + (float) ($m->uts ?? 0)
                + (float) ($m->uas ?? 0)
                + (float) ($m->praktik ?? 0);

            $grandTotal += $subTotal;

            $parts = [];
            if ((float) ($m->tugas ?? 0) > 0) {
                $parts[] = "Tugas: {$m->tugas}%";
            }
            if ((float) ($m->quiz ?? 0) > 0) {
                $parts[] = "Quiz: {$m->quiz}%";
            }
            if ((float) ($m->uts ?? 0) > 0) {
                $parts[] = "UTS: {$m->uts}%";
            }
            if ((float) ($m->uas ?? 0) > 0) {
                $parts[] = "UAS: {$m->uas}%";
            }
            if ((float) ($m->praktik ?? 0) > 0) {
                $parts[] = "Praktik: {$m->praktik}%";
            }
            if ((float) ($m->mbkm ?? 0) > 0) {
                $parts[] = "Kampus Berdampak: {$m->mbkm}%";
            }
            if ((float) ($m->kehadiran ?? 0) > 0) {
                $parts[] = "Kehadiran: {$m->kehadiran}%";
            }

            $details = ! empty($parts) ? implode(', ', $parts) : 'Tanpa komponen spesifik';
            $summary .= "- Kode Sub-CPMK: {$m->kode_sub_cpmk} | Total Bobot Target: {$subTotal}% ({$details})\n";
        }

        $summary .= "TOTAL KESELURUHAN TARGET BOBOT DARI SELURUH SUB-CPMK: {$grandTotal}%\n";

        return $summary;
    }

    public function generateGeminiPrompt()
    {
        if (! $this->kode_mk) {
            session()->flash('error', 'Silakan pilih Mata Kuliah terlebih dahulu untuk men-generate Prompt AI.');

            return;
        }

        $mk = MataKuliah::where('kode_mk', $this->kode_mk)->first();
        $namaMk = $mk ? $mk->nama_mk : $this->kode_mk;
        $sks = $mk ? $mk->sks : '-';
        $smt = $mk ? $mk->smt : '-';
        $deskripsi = $this->deskripsi ?: ($mk->deskripsi ?? 'Tidak ada deskripsi.');

        // Koordinator & Pengampu
        $koordinator = User::find($this->koordinator_id);
        $koordinatorName = $koordinator ? $koordinator->name : '-';

        $pengampuNames = [];
        if (! empty($this->pengampu_ids)) {
            foreach ($this->pengampu_ids as $pId) {
                if (is_numeric($pId)) {
                    $u = User::find($pId);
                    if ($u) {
                        $pengampuNames[] = $u->name;
                    }
                } else {
                    $pengampuNames[] = (string) $pId;
                }
            }
        }
        $pengampuListStr = ! empty($pengampuNames) ? implode(', ', array_unique($pengampuNames)) : $koordinatorName;

        // Tanggal, Jam & Ruangan Perkuliahan
        $startDateObj = $this->startDate ? Carbon::parse($this->startDate) : Carbon::today();
        $startDateFormatted = $startDateObj->format('d-M-Y');

        $dayNamesId = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $schedSummaryLines = [];
        $classRulesLines = [];
        $exampleWaktuLines = [];

        $schedules = ! empty($this->classSchedules) ? $this->classSchedules : [
            ['name' => 'A', 'day_offset' => 0, 'start_time' => '08:00', 'end_time' => '09:40', 'ruang' => ''],
        ];

        foreach ($schedules as $cIdx => $cSched) {
            $cName = ! empty($cSched['name']) ? $cSched['name'] : chr(65 + $cIdx);
            $dayOffset = isset($cSched['day_offset']) ? (int) $cSched['day_offset'] : $cIdx;
            $dayName = $dayNamesId[$dayOffset % 7] ?? 'Senin';
            $cStart = ! empty($cSched['start_time']) ? $cSched['start_time'] : '08:00';
            $cEnd = ! empty($cSched['end_time']) ? $cSched['end_time'] : '09:40';
            $cRuang = isset($cSched['ruang']) && trim($cSched['ruang']) !== '' ? trim($cSched['ruang']) : '';

            $ruangFormatted = '';
            if ($cRuang !== '') {
                $ruangFormatted = preg_match('/^(ruang|r\.|lab)/i', $cRuang) ? $cRuang : "Ruang: {$cRuang}";
            }

            $classDate = $startDateObj->copy()->addDays($dayOffset)->format('d-M-Y');

            $ruangSummaryStr = $ruangFormatted !== '' ? " ({$ruangFormatted})" : '';
            $schedSummaryLines[] = "Kelas {$cName}: Setiap {$dayName}, Jam {$cStart}-{$cEnd}{$ruangSummaryStr}";

            $ruangRuleStr = $ruangFormatted !== '' ? " - {$ruangFormatted}" : '';
            $classRulesLines[] = "     * Kelas {$cName}: Hari {$dayName}, Jam {$cStart}-{$cEnd}{$ruangSummaryStr}";
            $exampleWaktuLines[] = "Kelas {$cName}: {$dayName}, {$classDate} ({$cStart}-{$cEnd}){$ruangRuleStr}";
        }

        $schedSummaryStr = implode('; ', $schedSummaryLines);
        $classListDetail = implode("\n", $classRulesLines);
        $exampleMultiClassWaktu = implode("\n", $exampleWaktuLines);
        $classCount = count($schedules);

        // Pustaka
        $cleanPustaka = [];
        foreach ((array) $this->pustaka as $p) {
            $txt = is_array($p) ? trim($p['text'] ?? '') : trim((string) $p);
            if ($txt !== '') {
                $tags = [];
                if (is_array($p) && ! empty($p['is_penelitian'])) {
                    $tags[] = 'Hasil Penelitian';
                }
                if (is_array($p) && ! empty($p['is_pkm'])) {
                    $tags[] = 'Hasil PkM';
                }
                $tagStr = ! empty($tags) ? ' ['.implode(', ', $tags).']' : '';
                $cleanPustaka[] = $txt.$tagStr;
            }
        }
        $pustakaStr = '';
        if (! empty($cleanPustaka)) {
            foreach ($cleanPustaka as $idx => $p) {
                $pustakaStr .= '[P'.($idx + 1).'] '.$p."\n";
            }
        } else {
            $pustakaStr = "- Tidak ada daftar pustaka spesifik.\n";
        }

        // Bahan Kajian
        $cleanBk = [];
        if ($this->is_manual_bahan_kajian) {
            if (trim($this->manual_bahan_kajian) !== '') {
                $cleanBk[] = trim(strip_tags($this->manual_bahan_kajian));
            }
        } else {
            foreach ((array) $this->bahan_kajian as $bk) {
                if (trim($bk) !== '') {
                    $cleanBk[] = trim(strip_tags($bk));
                }
            }
        }
        $bahanKajianStr = '';
        if (! empty($cleanBk)) {
            foreach (array_values($cleanBk) as $idx => $bk) {
                $bahanKajianStr .= ($idx + 1).'. '.$bk."\n";
            }
        } else {
            $bahanKajianStr = "- Bahan kajian pokok disesuaikan dengan topik perkuliahan.\n";
        }

        // Sub-CPMK
        $subCpmks = $this->loadListSubCpmk();
        $subCpmkStr = '';
        if ($subCpmks->isNotEmpty()) {
            foreach ($subCpmks as $idx => $sub) {
                $subCpmkStr .= ($idx + 1).'. Kode: '.$sub->kode_sub_cpmk.' - Uraian: '.strip_tags($sub->uraian_sub_cpmk ?? '')."\n";
            }
        } else {
            $subCpmkStr = "1. Kode: SUB-01 - Uraian: Memahami konsep dasar mata kuliah.\n2. Kode: SUB-02 - Uraian: Menerapkan metode dan teknik pembelajaran.\n";
        }

        // Target Bobot Penilaian per Komponen (dari kurikulum-obe/metodepenilaian)
        $sumsAndLimits = $this->getMetodePenilaianSumsAndLimits();
        $targetDetailsLines = [];
        foreach ($sumsAndLimits as $lbl => $info) {
            $limitVal = (float) $info['limit'];
            if ($limitVal > 0) {
                $targetDetailsLines[] = "     * Target Komponen [{$lbl}]: EXACT {$limitVal}% (TOTAL KESELURUHAN 16 PERTEMUAN TIDAK BOLEH MELEBIHI {$limitVal}%)";
            }
        }
        $targetDetailsStr = ! empty($targetDetailsLines) ? implode("\n", $targetDetailsLines) : '     * Target UTS: 25%, Target UAS: 25%, Target Kehadiran/Keaktifan: 10%, Target Tugas: 30%, Target Quiz: 10%';

        $metodeSummary = $this->getMetodePenilaianSummary();

        $prompt = <<<PROMPT
[PERAN & TUGAS AI - PENGEMBANG RPS OBE]
Anda adalah seorang Ahli Kurikulum Pendidikan Tinggi berbasis Outcome-Based Education (OBE).
Tugas Anda adalah merancang Rencana Pembelajaran 16 Pertemuan untuk Mata Kuliah berikut. Hasil keluaran WAJIB disajikan HANYA dalam bentuk TABEL MARKDOWN VISUAL yang siap disalin langsung ke Microsoft Excel.

==================================================
[INFORMASI DASAR MATA KULIAH]
- Nama Mata Kuliah : {$namaMk}
- Kode MK           : {$this->kode_mk} ({$sks} SKS, Semester {$smt})
- Dosen Koordinator : {$koordinatorName}
- Tim Dosen Pengampu: {$pengampuListStr}
- Mulai Perkuliahan : {$startDateFormatted} ({$schedSummaryStr})
- Deskripsi MK      : {$deskripsi}

[DAFTAR PUSTAKA ACUAN]
{$pustakaStr}

[URAIAN BAHAN KAJIAN MATA KULIAH]
{$bahanKajianStr}

[DAFTAR SUB-CPMK RESMI (WAJIB DIGUNAKAN)]
HANYA gunakan Kode Sub-CPMK di bawah ini. JANGAN membuat kode Sub-CPMK baru:
{$subCpmkStr}

[PATOKAN BOBOT PENILAIAN DARI METODE PENILAIAN KURIKULUM OBE]
{$metodeSummary}
==================================================

[ATURAN LENGKAP ISI OTOMATIS RANCANGAN PERKULIAHAN (FITUR GENERATOR JADWAL MINGGUAN)]
Ikuti aturan alokasi otomatis berikut secara presisi:

1. PEMBAGIAN ALOKASI PERTEMUAN & SUB-CPMK (16 PERTEMUAN):
   - PERTEMUAN 1 S.D 7 (PARUH PRE-UTS):
     * Gunakan Kode Sub-CPMK yang diprioritaskan untuk paruh pertama (Sub-CPMK tanpa komponen UAS).
     * Didistribusikan secara proporsional sesuai dengan bobot masing-masing Sub-CPMK.
   - PERTEMUAN 8 (UTS - EVALUASI TENGAH SEMESTER):
     * Khusus Evaluasi Tengah Semester (UTS). Gunakan Kode Sub-CPMK dengan bobot UTS terbesar.
     * Uraian Materi: `UTS (Ujian Tengah Semester) [P1]`
   - PERTEMUAN 9 S.D 15 (PARUH POST-UTS):
     * Gunakan Kode Sub-CPMK yang diprioritaskan untuk paruh kedua (Sub-CPMK tanpa komponen UTS).
     * Didistribusikan secara proporsional sesuai bobot persentase Sub-CPMK post-UTS.
   - PERTEMUAN 16 (UAS - EVALUASI AKHIR SEMESTER):
     * Khusus Evaluasi Akhir Semester (UAS / Proyek Akhir). Gunakan Kode Sub-CPMK dengan bobot UAS terbesar.
     * Uraian Materi: `UAS (Ujian Akhir Semester) [P1]`

2. PEMBUATAN WAKTU (TANGGAL, JAM, RUANGAN PERTEMUAN - {$classCount} KELAS):
   - Jumlah kelas paralel aktif untuk RPS ini: {$classCount} kelas.
   - Mulai tanggal perkuliahan ({$startDateFormatted}), setiap minggu bertambah 7 hari untuk masing-masing kelas.
   - Ketentuan rincian kelas & jadwal:
{$classListDetail}
   - WAJIB mencantumkan rincian Waktu_Pelaksanaan untuk seluruh {$classCount} kelas (dari 1 hingga maksimal 20 kelas) pada SETIAP baris pertemuan 1 s.d 16 dipisahkan dengan baris baru (\n).
   - Format kolom `Waktu_Pelaksanaan` pada SETIAP PERTEMUAN:
     Format: `Kelas [Nama]: [Hari], [dd-Mmm-yyyy] ([Jam_Mulai]-[Jam_Selesai]) - [Ruang]`
   - Contoh isi kolom `Waktu_Pelaksanaan` untuk Pertemuan 1:
{$exampleMultiClassWaktu}

3. PENILAIAN (INDIKATOR PENILAIAN & TEKNIK & KRITERIA PENILAIAN - WAJIB MEMENUHI SELURUH KOMPONEN):
   - Indikator_Penilaian: Tuliskan indikator spesifik kemampuan mahasiswa, contoh: `Ketepatan menjelaskan dan mengimplementasikan konsep dasar...`
   - Teknik_Dan_Kriteria_Penilaian (HUKUMNYA WAJIB ADA DAN TERISI PADA SELURUH PERTEMUAN 1-16):
     * KOLOM `Teknik_Dan_Kriteria_Penilaian` HUKUMNYA WAJIB ADA DAN WAJIB TERISI NILAI VALID PADA SELURUH BARIS PERTEMUAN 1 S.D 16. DILARANG KOSONG, DILARANG NULL, DILARANG STRIP (-).
     * BOLEH DAN DISARANKAN MEMASUKKAN LEBIH DARI 1 TEKNIK PENILAIAN PADA SATU BARIS PERTEMUAN jika pada minggu tersebut terdapat beberapa komponen penilaian sekaligus (contoh: `Kehadiran, Tugas` atau `Quiz, Keaktifan` atau `UTS, Tugas` atau `Praktik, Kehadiran, Quiz`). Pisahkan dengan koma `,` atau garis miring `/`.
     * TEKNIK PENILAIAN UTS ATAU UAS TIDAK HANYA TERBATAS PADA PERTEMUAN 8 DAN 16! Teknik `UTS` atau `UAS` juga SANGAT BOLEH dimasukkan/dikombinasikan pada pertemuan lain (misal: Pertemuan 7 & 8 untuk UTS, atau Pertemuan 15 & 16 untuk UAS / Proyek, atau dikombinasikan dengan Tugas).
     * SETIAP KOMPONEN PENILAIAN yang memiliki bobot pada [PATOKAN BOBOT PENILAIAN DARI METODE PENILAIAN KURIKULUM OBE] (termasuk `Quiz`, `Kehadiran` / `Keaktifan` / `Partisipasi`, `Praktik`, `Tugas`, `UTS`, `UAS`, `Kampus Berdampak`) WAJIB TERCANTUM DAN MEMILIKI ALOKASI MINGGU PERTEMUAN PADA TABEL.
     * Penulisan komponen penilaian hendaknya menggunakan nama komponen baku (misal: `Kehadiran`, `Tugas`, `Quiz`, `Praktik`, `UTS`, `UAS`, `Kampus Berdampak`). Jika lebih dari satu, gabungkan dengan koma (misal: `Kehadiran, Tugas` atau `UTS, Tugas`).

4. TEKNIK DAN METODE PEMBELAJARAN:
   - Pertemuan Reguler (1-7 & 9-15): Contoh: `Problem-Based Learning / Luring 3x50m` atau `Kuliah & Diskusi Kelompok`.
   - Pertemuan Ujian (8 & 16): `Assessment / Ujian Terjadwal 90m`.

5. PENGALAMAN BELAJAR MAHASISWA:
   - Pengalaman_Belajar: Tuliskan bentuk pengalaman belajar mahasiswa, contoh: `Mahasiswa berdiskusi dalam kelompok, menyusun laporan analisis, dan mempresentasikan hasil.`

6. MATERI PEMBELAJARAN DAN PUSTAKA:
   - Materi Pembelajaran: Ambil Uraian Bahan Kajian secara runtut dan lengkap untuk setiap minggu.
   - Pengaitan Pustaka: WAJIB kaitkan kode acuan pustaka di akhir materi dalam tanda kurung siku (contoh: `Pengenalan Konsep Dasar Algoritma [P1]` atau `Struktur Data Lanjut [P1, P2]`).

7. DISTRIBUSI PERSENTASE BOBOT PENILAIAN (%) (HUKUMNYA WAJIB ADA, TOTAL PRESISI TEPAT 100% & MEMENUHI SELURUH TARGET KOMPONEN):
   - TARGET PERSENTASE KESELURUHAN PER KOMPONEN UNTUK MATA KULIAH INI:
{$targetDetailsStr}
   - KOLOM `Bobot_Persen` HUKUMNYA WAJIB ADA DAN WAJIB TERISI ANGKA BOBOT VALID PADA SELURUH BARIS PERTEMUAN 1 S.D 16 (DILARANG KOSONG, DILARANG 0%, DILARANG STRIP '-').
   - PERATURAN ALOKASI PENILAIAN PER MINGGU AGAR TEPAT 100%:
     * Pertemuan 8 (UTS): Set `Bobot_Persen` = Target UTS (misal 25%) dan `Teknik_Dan_Kriteria_Penilaian` = `UTS`.
     * Pertemuan 16 (UAS): Set `Bobot_Persen` = Target UAS (misal 25%) dan `Teknik_Dan_Kriteria_Penilaian` = `UAS`.
     * Minggu Reguler: Tuliskan 1 teknik penilaian utama per minggu yang paling dominan. Alokasikan komponen `Kehadiran` / `Keaktifan` HANYA pada 2-3 pertemuan saja (misal Pertemuan 1 & 9) agar total akumulasinya TEPAT DENGAN TARGET. DILARANG menuliskan `Kehadiran` pada seluruh 14 minggu pertemuan!
     * Alokasikan `Quiz` pada 2-3 pertemuan quiz agar totalnya tepat sesuai target Quiz.
     * Alokasikan `Tugas` pada minggu-minggu tugas terstruktur agar totalnya tepat sesuai target Tugas.
   - JIKA SUATU PERTEMUAN MEMILIKI LEBIH DARI 1 TEKNIK PENILAIAN (misal `Kehadiran, Tugas`), nilai `Bobot_Persen` pada baris tersebut adalah TOTAL bobot akumulasi untuk teknik-teknik tersebut pada minggu itu.
   - TOTAL KESELURUHAN BARIS DARI PERTEMUAN 1 S.D 16 HARUS PRESISI EXACT 100% (TIDAK BOLEH MELEBIHI 100%, TIDAK BOLEH 140%, HARUS EXACT 100%).

8. PEMBAGIAN DOSEN PENGAMPU (DILARANG SELANG-SELING):
   - DILARANG MEROTASI DOSEN SECARA SELANG-SELING PER MINGGU (contoh SALAH: P1 Dosen A, P2 Dosen B, P3 Dosen A).
   - WAJIB FULKAN / SELESAIKAN SALAH SATU DOSEN DULU UNTUK SEJUMLAH PERTEMUAN BERURUTAN (misal Pertemuan 1-8 penuh oleh Dosen 1), BARU KEMUDIAN DILANJUTKAN DOSEN BERIKUTNYA UNTUK PERTEMUAN SISANYA (misal Pertemuan 9-16 penuh oleh Dosen 2).

==================================================
[ATURAN FORMAT KELUARAN (STRICT TABEL MARKDOWN)]
- Tampilkan keluaran HANYA berupa TABEL MARKDOWN visual (Gunakan pipa '|' dan header '---|---|---').
- DILARANG menggunakan format CSV titik koma (;), DILARANG menggunakan blok kode teks raw.
- WAJIB SERTAKAN KOLOM 'No' PADA KOLOM PALING KIRI (KOLOM PERTAMA DI SEBELAH KIRI) PADA TABEL (Urutan nomor baris 1, 2, 3, dst).
- WAJIB MEMASTIKAN KOLOM 'Teknik_Dan_Kriteria_Penilaian' DAN 'Bobot_Persen' TERISI PENUH DENGAN NILAI VALID PADA SELURUH BARIS PERTEMUAN 1 S.D 16 PADA TABEL (DILARANG ADA BARIS YANG KOSONG ATAU DIBERI STRIP '-').
- Tampilkan HANYA 1 TABEL berikut secara lengkap dengan nama dan urutan kolom persis sesuai susunan resmi berikut:

### Tabel 1: Rencana Pembelajaran Mingguan
| No | Pertemuan | Waktu_Pelaksanaan | Kode_Sub_CPMK | Indikator_Penilaian | Teknik_Dan_Kriteria_Penilaian | Metode_Pembelajaran | Pengalaman_Belajar | Materi_Dan_Pustaka | Bobot_Persen | Dosen_Pengampu |
|---|---|---|---|---|---|---|---|---|---|---|
PROMPT;

        $this->generatedPrompt = $prompt;
        $this->showPromptModal = true;
    }

    public function closePromptModal()
    {
        $this->showPromptModal = false;
    }

    public function openGuideModal()
    {
        $this->showGuideModal = true;
    }

    public function closeGuideModal()
    {
        $this->showGuideModal = false;
    }

    public function exportTemplateXlsx()
    {
        if (! $this->kode_mk) {
            session()->flash('error', 'Silakan pilih Mata Kuliah terlebih dahulu untuk mengunduh template.');

            return;
        }

        $subCpmks = $this->loadListSubCpmk();
        $subCodes = $subCpmks->pluck('kode_sub_cpmk')->toArray();
        $sampleSubCodePre = $subCodes[0] ?? 'SUB-01';
        $sampleSubCodePost = $subCodes[count($subCodes) - 1] ?? ($subCodes[0] ?? 'SUB-02');

        $koordinator = User::find($this->koordinator_id);
        $dosenNames = [];
        if (! empty($this->pengampu_ids)) {
            foreach ($this->pengampu_ids as $pId) {
                if (is_numeric($pId)) {
                    $u = User::find($pId);
                    if ($u) {
                        $dosenNames[] = $u->name;
                    }
                } else {
                    $dosenNames[] = (string) $pId;
                }
            }
        }
        if (empty($dosenNames)) {
            $dosenNames[] = $koordinator ? $koordinator->name : 'Dosen Pengampu';
        }

        $dosenCount = count($dosenNames);

        $baseDate = $this->startDate ? Carbon::parse($this->startDate) : Carbon::today();
        $days = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];

        $tempFile = tempnam(sys_get_temp_dir(), 'rps_template_').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($tempFile);

        // Header Style: Dark Blue background, bold white text, centered
        $headerStyle = (new Style)
            ->setFontBold()
            ->setFontSize(11)
            ->setFontName('Calibri')
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor('2C395B')
            ->setCellAlignment(CellAlignment::CENTER);

        $dataStyle = (new Style)
            ->setFontSize(10)
            ->setFontName('Calibri');

        // Sheet 1: Tabel 1 - Rencana Pembelajaran Mingguan (Susunan Header Resmi)
        $sheet1 = $writer->getCurrentSheet();
        $sheet1->setName('Tabel 1 - Pembelajaran');
        $writer->addRow(Row::fromValues([
            'No', 'Pertemuan', 'Waktu_Pelaksanaan', 'Kode_Sub_CPMK', 'Indikator_Penilaian', 'Teknik_Dan_Kriteria_Penilaian', 'Metode_Pembelajaran', 'Pengalaman_Belajar', 'Materi_Dan_Pustaka', 'Bobot_Persen', 'Dosen_Pengampu',
        ], $headerStyle));

        $techMap = [
            1 => ['Kehadiran', 3],
            2 => ['Tugas', 5],
            3 => ['Quiz', 5],
            4 => ['Tugas', 5],
            5 => ['Praktik', 5],
            6 => ['Tugas', 4],
            7 => ['Quiz', 5],
            9 => ['Kehadiran', 3],
            10 => ['Tugas', 5],
            11 => ['Quiz', 5],
            12 => ['Praktik', 5],
            13 => ['Tugas', 5],
            14 => ['Praktik', 4],
            15 => ['Tugas', 5],
        ];

        for ($i = 1; $i <= 16; $i++) {
            // Block assignment for Dosen: fulkan Dosen 1 first, then Dosen 2
            $dosenIdx = min((int) floor(($i - 1) * $dosenCount / 16), $dosenCount - 1);
            $dosenAssigned = $dosenNames[$dosenIdx];
            $classDate = $baseDate->copy()->addWeeks($i - 1);
            $dayNameId = $days[$classDate->format('l')] ?? $classDate->format('l');
            $waktuSample = 'Kelas A: '.$dayNameId.', '.$classDate->format('d-M-Y').' (08:00-09:40)';

            if ($i === 8) {
                $writer->addRow(Row::fromValues([
                    8, 8, $waktuSample, '-', 'Evaluasi Tengah Semester (UTS)', 'UTS', 'Assessment / Ujian Terjadwal 90m', 'Mahasiswa mengerjakan soal UTS tertulis/praktik', 'UTS (Ujian Tengah Semester) [P1]', 18, $dosenAssigned,
                ], $dataStyle));
            } elseif ($i === 16) {
                $writer->addRow(Row::fromValues([
                    16, 16, $waktuSample, '-', 'Evaluasi Akhir Semester (UAS)', 'UAS', 'Assessment / Ujian Terjadwal 90m', 'Mahasiswa mempresentasikan proyek akhir UAS', 'UAS (Ujian Akhir Semester) [P1]', 18, $dosenAssigned,
                ], $dataStyle));
            } else {
                $subUsed = ($i < 8) ? $sampleSubCodePre : $sampleSubCodePost;
                $tInfo = $techMap[$i] ?? ['Tugas', 5];

                $writer->addRow(Row::fromValues([
                    $i, $i, $waktuSample, $subUsed, 'Ketepatan menjelaskan dan mendemonstrasikan materi pokok minggu ke-'.$i, $tInfo[0], 'Problem-Based Learning / Luring 3x50m', 'Mahasiswa berdiskusi dalam kelompok, menyusun laporan analisis, dan mempresentasikan hasil.', 'Tuliskan uraian materi pembelajaran dan pustaka [P1]', $tInfo[1], $dosenAssigned,
                ], $dataStyle));
            }
        }

        $writer->close();

        return response()->download($tempFile, 'Template_RPS_'.$this->kode_mk.'.xlsx')->deleteFileAfterSend(true);
    }

    public function updatedFileImportRps(): void
    {
        $this->importRpsXlsx();
    }

    public function importRpsXlsx()
    {
        if (! $this->file_import_rps) {
            session()->flash('error', 'Silakan pilih file Excel (.xlsx) terlebih dahulu.');

            return;
        }

        $this->validate([
            'file_import_rps' => 'required|file|mimes:xlsx,xls,zip|max:10240',
        ], [
            'file_import_rps.required' => 'Silakan pilih file Excel (.xlsx) terlebih dahulu.',
            'file_import_rps.mimes' => 'Format file harus berupa Excel (.xlsx atau .xls).',
            'file_import_rps.max' => 'Ukuran file tidak boleh lebih dari 10 MB.',
        ]);

        try {
            $file = $this->file_import_rps;
            $realPath = null;
            $isTempCreated = false;

            if (method_exists($file, 'getRealPath') && @file_exists($file->getRealPath()) && ! str_contains($file->getRealPath(), '--hash=')) {
                $realPath = $file->getRealPath();
            }

            if (! $realPath) {
                $tempFile = tempnam(sys_get_temp_dir(), 'rps_imp_').'.xlsx';
                if (method_exists($file, 'get')) {
                    $binaryContent = $file->get();
                } elseif (method_exists($file, 'getContent')) {
                    $binaryContent = $file->getContent();
                } else {
                    $binaryContent = file_get_contents($file->getRealPath());
                }
                file_put_contents($tempFile, $binaryContent);
                $realPath = $tempFile;
                $isTempCreated = true;
            }

            $reader = new Reader;
            $reader->open($realPath);

            $importedWeekly = [];
            $importedTasks = [];
            $importedUtsSoal = [];
            $importedUasSoal = [];
            $utsTujuan = '';
            $utsRuang = '';
            $uasTujuan = '';
            $uasRuang = '';

            $parseNum = function ($val) {
                if (is_numeric($val)) {
                    return (int) $val;
                }
                $str = trim((string) $val);
                if (preg_match('/(\d+)/', $str, $m)) {
                    return (int) $m[1];
                }

                return 0;
            };

            $parseBobot = function ($val) {
                $rawStr = trim((string) $val);
                $hasPercent = str_contains($rawStr, '%');
                $str = trim(str_replace('%', '', $rawStr));
                if ($str === '') {
                    return 0;
                }
                $num = (float) $str;
                // Handles Excel percentage cell formatting (e.g. 0.0072 for 0.72% or 0.25 for 25%) when no % sign is in string
                if (! $hasPercent && $num > 0 && $num <= 1.0) {
                    $num = $num * 100;
                }

                return round($num, 2);
            };

            foreach ($reader->getSheetIterator() as $sheetIndex => $sheet) {
                $sheetName = strtolower(trim($sheet->getName()));
                $currentSection = 'pembelajaran'; // Default section for sheet 1

                if (str_contains($sheetName, 'tugas') || str_contains($sheetName, 'tabel 2')) {
                    $currentSection = 'tugas';
                } elseif (str_contains($sheetName, 'ujian') || str_contains($sheetName, 'soal') || str_contains($sheetName, 'tabel 3')) {
                    $currentSection = 'ujian';
                }

                foreach ($sheet->getRowIterator() as $row) {
                    $cells = $row->toArray();

                    // Clean cells from raw pipes if markdown table row was pasted or space formatting
                    $cleanedCells = array_map(function ($c) {
                        if ($c instanceof \DateTimeInterface) {
                            return $c->format('Y-m-d');
                        }
                        $str = trim(str_replace(["\xc2\xa0", '&nbsp;'], ' ', (string) $c));

                        return trim($str, '|');
                    }, $cells);

                    $rowText = strtolower(implode(' ', $cleanedCells));

                    $col0 = $parseNum($cleanedCells[0] ?? 0);
                    $col1 = $parseNum($cleanedCells[1] ?? 0);
                    $isMeetingRow = ($col0 >= 1 && $col0 <= 16) || ($col1 >= 1 && $col1 <= 16);

                    // Dynamic Section Header Detection (ONLY if the row is NOT a numeric meeting row)
                    if (! $isMeetingRow) {
                        if (str_contains($rowText, 'waktu_pelaksanaan') || str_contains($rowText, 'indikator_penilaian') || str_contains($rowText, 'rencana pembelajaran')) {
                            $currentSection = 'pembelajaran';

                            continue;
                        } elseif (str_contains($rowText, 'judul_tugas') || str_contains($rowText, 'bentuk_tugas') || str_contains($rowText, 'rencana tugas')) {
                            $currentSection = 'tugas';

                            continue;
                        } elseif (str_contains($rowText, 'tipe_ujian') || str_contains($rowText, 'uraian_soal') || str_contains($rowText, 'soal ujian')) {
                            $currentSection = 'ujian';

                            continue;
                        }

                        // Ignore general header row
                        if (str_contains($rowText, 'pertemuan') && str_contains($rowText, 'sub_cpmk') && (str_contains($rowText, 'waktu') || str_contains($rowText, 'indikator'))) {
                            continue;
                        }
                    }

                    // Section 1: Rencana Pembelajaran Mingguan
                    if ($currentSection === 'pembelajaran') {
                        if ($col0 >= 1 && $col0 <= 16 && $col1 >= 1 && $col1 <= 16) {
                            // 11 columns: [No, Pertemuan, Waktu, SubCPMK, Indikator, Kriteria, Metode, Pengalaman, Materi, Bobot, Dosen]
                            $pertemuan = $col1;
                            $waktu = trim((string) ($cleanedCells[2] ?? ''));
                            $subCpmk = trim((string) ($cleanedCells[3] ?? ''));
                            $indikator = trim((string) ($cleanedCells[4] ?? ''));
                            $kriteria = trim((string) ($cleanedCells[5] ?? ''));
                            $metode = trim((string) ($cleanedCells[6] ?? ''));
                            $pengalaman = trim((string) ($cleanedCells[7] ?? ''));
                            $materi = trim((string) ($cleanedCells[8] ?? ''));
                            $bobot = $parseBobot($cleanedCells[9] ?? 0);
                            $dosen = trim((string) ($cleanedCells[10] ?? ''));
                        } elseif ($col0 >= 1 && $col0 <= 16) {
                            // 10 columns starting with Pertemuan
                            $pertemuan = $col0;
                            $waktu = trim((string) ($cleanedCells[1] ?? ''));
                            $subCpmk = trim((string) ($cleanedCells[2] ?? ''));
                            $indikator = trim((string) ($cleanedCells[3] ?? ''));
                            $kriteria = trim((string) ($cleanedCells[4] ?? ''));
                            $metode = trim((string) ($cleanedCells[5] ?? ''));
                            $pengalaman = trim((string) ($cleanedCells[6] ?? ''));
                            $materi = trim((string) ($cleanedCells[7] ?? ''));
                            $bobot = $parseBobot($cleanedCells[8] ?? 0);
                            $dosen = trim((string) ($cleanedCells[9] ?? ''));
                        } elseif ($col1 >= 1 && $col1 <= 16) {
                            // Non-numeric col0 (e.g. "1."), col1 is pertemuan
                            $pertemuan = $col1;
                            $waktu = trim((string) ($cleanedCells[2] ?? ''));
                            $subCpmk = trim((string) ($cleanedCells[3] ?? ''));
                            $indikator = trim((string) ($cleanedCells[4] ?? ''));
                            $kriteria = trim((string) ($cleanedCells[5] ?? ''));
                            $metode = trim((string) ($cleanedCells[6] ?? ''));
                            $pengalaman = trim((string) ($cleanedCells[7] ?? ''));
                            $materi = trim((string) ($cleanedCells[8] ?? ''));
                            $bobot = $parseBobot($cleanedCells[9] ?? 0);
                            $dosen = trim((string) ($cleanedCells[10] ?? ''));
                        } else {
                            continue;
                        }

                        if ($pertemuan < 1 || $pertemuan > 16) {
                            continue;
                        }

                        $importedWeekly[$pertemuan] = [
                            'pertemuan' => $pertemuan,
                            'waktu' => $waktu,
                            'sub_cpmk' => ($subCpmk === '-' || $subCpmk === '') ? [] : [$subCpmk],
                            'pengampu' => $dosen,
                            'indikator' => $indikator,
                            'kriteria' => $kriteria,
                            'metode' => $metode,
                            'pengalaman' => $pengalaman,
                            'materi' => $materi,
                            'bobot' => $bobot,
                        ];
                    }
                    // Section 2: Rencana Tugas
                    elseif ($currentSection === 'tugas') {
                        $col0 = trim((string) ($cleanedCells[0] ?? ''));
                        if ($parseNum($col0) > 0) {
                            $judul = trim((string) ($cleanedCells[1] ?? ''));
                            $subCpmk = trim((string) ($cleanedCells[2] ?? ''));
                            $metode = trim((string) ($cleanedCells[3] ?? ''));
                            $deskripsi = trim((string) ($cleanedCells[4] ?? ''));
                            $jadwal = trim((string) ($cleanedCells[5] ?? ''));
                            $bobot = $parseBobot($cleanedCells[6] ?? 0);
                        } else {
                            $judul = $col0;
                            $subCpmk = trim((string) ($cleanedCells[1] ?? ''));
                            $metode = trim((string) ($cleanedCells[2] ?? ''));
                            $deskripsi = trim((string) ($cleanedCells[3] ?? ''));
                            $jadwal = trim((string) ($cleanedCells[4] ?? ''));
                            $bobot = $parseBobot($cleanedCells[5] ?? 0);
                        }

                        if (! $judul || str_contains(strtolower($judul), 'judul_tugas')) {
                            continue;
                        }

                        $importedTasks[] = [
                            'judul' => $judul,
                            'sub_cpmk' => $subCpmk,
                            'metode' => $metode,
                            'deskripsi' => $deskripsi,
                            'jadwal' => $jadwal,
                            'bobot' => $bobot,
                        ];
                    }
                    // Section 3: Soal Ujian
                    elseif ($currentSection === 'ujian') {
                        $col0 = trim((string) ($cleanedCells[0] ?? ''));
                        if ($parseNum($col0) > 0) {
                            $tipe = strtoupper(trim((string) ($cleanedCells[1] ?? '')));
                            $tujuan = trim((string) ($cleanedCells[2] ?? ''));
                            $ruang = trim((string) ($cleanedCells[3] ?? ''));
                            $subCpmk = trim((string) ($cleanedCells[4] ?? ''));
                            $nomor = trim((string) ($cleanedCells[5] ?? ''));
                            $uraian = trim((string) ($cleanedCells[6] ?? ''));
                            $bobot = $parseBobot($cleanedCells[7] ?? 0);
                        } else {
                            $tipe = strtoupper($col0);
                            $tujuan = trim((string) ($cleanedCells[1] ?? ''));
                            $ruang = trim((string) ($cleanedCells[2] ?? ''));
                            $subCpmk = trim((string) ($cleanedCells[3] ?? ''));
                            $nomor = trim((string) ($cleanedCells[4] ?? ''));
                            $uraian = trim((string) ($cleanedCells[5] ?? ''));
                            $bobot = $parseBobot($cleanedCells[6] ?? 0);
                        }

                        if (! in_array($tipe, ['UTS', 'UAS'])) {
                            continue;
                        }

                        $soalItem = [
                            'judul' => $nomor ? ($nomor.': '.substr($uraian, 0, 35)) : substr($uraian, 0, 35),
                            'sub_cpmk' => $subCpmk,
                            'bobot' => $bobot,
                            'uraian' => $uraian,
                        ];

                        if ($tipe === 'UTS') {
                            if ($tujuan) {
                                $utsTujuan = $tujuan;
                            }
                            if ($ruang) {
                                $utsRuang = $ruang;
                            }
                            $importedUtsSoal[] = $soalItem;
                        } else {
                            if ($tujuan) {
                                $uasTujuan = $tujuan;
                            }
                            if ($ruang) {
                                $uasRuang = $ruang;
                            }
                            $importedUasSoal[] = $soalItem;
                        }
                    }
                }
            }

            $reader->close();

            // Ensure $weeklyPlans is initialized
            if (empty($this->weeklyPlans)) {
                if (! $this->startDate) {
                    $this->startDate = date('Y-m-d');
                }
                $this->generateWeeklyPlans();
            }

            // Populate $weeklyPlans
            if (! empty($importedWeekly)) {
                foreach ($this->weeklyPlans as $idx => &$plan) {
                    $pNum = (int) ($plan['pertemuan'] ?? ($idx + 1));
                    if (isset($importedWeekly[$pNum])) {
                        $imp = $importedWeekly[$pNum];
                        if (! empty($imp['sub_cpmk'])) {
                            $plan['sub_cpmk'] = $imp['sub_cpmk'];
                        }
                        if ($imp['waktu']) {
                            $plan['waktu'] = $imp['waktu'];
                        }
                        if ($imp['indikator']) {
                            $plan['indikator'] = $imp['indikator'];
                        }
                        if ($imp['pengalaman']) {
                            $plan['pengalaman_belajar'] = $imp['pengalaman'];
                        }
                        if ($imp['materi']) {
                            if (! is_array($plan['pustaka'])) {
                                $plan['pustaka'] = ['materi' => '', 'referensi_indices' => [0]];
                            }
                            $materiRaw = $imp['materi'];
                            $refIndices = [];
                            $cleanMateri = $materiRaw;

                            if (preg_match_all('/\[([P\d\s,]+)\]/i', $materiRaw, $matches)) {
                                foreach ($matches[1] as $matchGroup) {
                                    if (preg_match_all('/P?(\d+)/i', $matchGroup, $numMatches)) {
                                        foreach ($numMatches[1] as $numStr) {
                                            $idxVal = ((int) $numStr) - 1;
                                            if ($idxVal >= 0) {
                                                $refIndices[] = $idxVal;
                                            }
                                        }
                                    }
                                }
                                $cleanMateri = trim(preg_replace('/\[([P\d\s,]+)\]/i', '', $materiRaw));
                            }

                            if (empty($refIndices)) {
                                $refIndices = [0];
                            }

                            $plan['pustaka'] = [
                                'materi' => $cleanMateri ?: $materiRaw,
                                'referensi_indices' => array_values(array_unique($refIndices)),
                            ];
                        }
                        if ($imp['bobot'] > 0) {
                            $plan['bobot'] = $imp['bobot'];
                        }
                        if ($imp['metode'] || $imp['kriteria']) {
                            if (! is_array($plan['metode_pembelajaran'])) {
                                $plan['metode_pembelajaran'] = ['daring' => false, 'luring' => true, 'teknik' => '', 'metode' => ''];
                            }
                            $plan['metode_pembelajaran']['metode'] = $imp['metode'] ?: 'Problem-Based Learning';
                            $teknikText = $imp['kriteria'];
                            if (str_contains($imp['kriteria'], '/')) {
                                $parts = explode('/', $imp['kriteria'], 2);
                                $teknikText = trim($parts[1] ?? $parts[0]);
                            }
                            $plan['metode_pembelajaran']['teknik'] = $teknikText ?: 'Focus Group Discussion';
                        }
                        if ($imp['pengampu']) {
                            $dosenUser = User::where('name', 'LIKE', '%'.$imp['pengampu'].'%')->first();
                            if ($dosenUser) {
                                $plan['pengampu_ids'] = [$dosenUser->id];
                                $this->searchDosen[$idx] = $dosenUser->name;
                            } else {
                                $this->searchDosen[$idx] = $imp['pengampu'];
                            }
                        }

                        // Map metode_penilaian checkboxes & bobot
                        if (! is_array($plan['metode_penilaian']) || empty($plan['metode_penilaian'])) {
                            $plan['metode_penilaian'] = $this->emptyMetodePenilaianMap();
                        }

                        $critRaw = trim($imp['kriteria'] ?: $imp['metode']);
                        $tokens = preg_split('/[,;\/\+\&]+/', $critRaw);
                        if (empty($tokens)) {
                            $tokens = [$critRaw];
                        }

                        $matchSingleToken = function (array $mpMap, string $tokenStr) {
                            $tokenLower = strtolower(trim($tokenStr));
                            if ($tokenLower === '') {
                                return null;
                            }

                            if (str_contains($tokenLower, 'uts')) {
                                foreach ($mpMap as $k => $v) {
                                    if (str_contains(strtolower($k), 'uts') || str_contains(strtolower($k), 'evaluasi 1') || str_contains(strtolower($k), 'teori')) {
                                        return $k;
                                    }
                                }
                            }

                            if (str_contains($tokenLower, 'uas')) {
                                foreach ($mpMap as $k => $v) {
                                    if (str_contains(strtolower($k), 'uas') || str_contains(strtolower($k), 'evaluasi 2') || str_contains(strtolower($k), 'praktik')) {
                                        return $k;
                                    }
                                }
                            }

                            foreach ($mpMap as $k => $v) {
                                if (strtolower($k) === $tokenLower) {
                                    return $k;
                                }
                            }

                            if (str_contains($tokenLower, 'quiz') || str_contains($tokenLower, 'kuis')) {
                                foreach ($mpMap as $k => $v) {
                                    if (str_contains(strtolower($k), 'quiz')) {
                                        return $k;
                                    }
                                }
                            }
                            if (str_contains($tokenLower, 'praktik') || str_contains($tokenLower, 'unjuk kerja') || str_contains($tokenLower, 'lab')) {
                                foreach ($mpMap as $k => $v) {
                                    $kLower = strtolower($k);
                                    if (str_contains($kLower, 'praktik') || str_contains($kLower, 'unjuk kerja')) {
                                        return $k;
                                    }
                                }
                            }
                            if (str_contains($tokenLower, 'kehadiran') || str_contains($tokenLower, 'keaktifan') || str_contains($tokenLower, 'presensi') || str_contains($tokenLower, 'partisipasi')) {
                                foreach ($mpMap as $k => $v) {
                                    $kLower = strtolower($k);
                                    if (str_contains($kLower, 'kehadiran') || str_contains($kLower, 'keaktifan') || str_contains($kLower, 'partisipasi')) {
                                        return $k;
                                    }
                                }
                            }
                            if (str_contains($tokenLower, 'berdampak') || str_contains($tokenLower, 'mbkm')) {
                                foreach ($mpMap as $k => $v) {
                                    $kLower = strtolower($k);
                                    if (str_contains($kLower, 'berdampak') || str_contains($kLower, 'mbkm')) {
                                        return $k;
                                    }
                                }
                            }
                            if (str_contains($tokenLower, 'tugas')) {
                                foreach ($mpMap as $k => $v) {
                                    if (str_contains(strtolower($k), 'tugas')) {
                                        return $k;
                                    }
                                }
                            }

                            return null;
                        };

                        $validKeys = [];
                        foreach ($tokens as $tkn) {
                            $tKey = $matchSingleToken($plan['metode_penilaian'], $tkn);
                            if ($tKey && isset($plan['metode_penilaian'][$tKey])) {
                                $validKeys[] = $tKey;
                            }
                        }
                        $validKeys = array_values(array_unique($validKeys));
                        $foundCount = count($validKeys);

                        if ($foundCount > 0) {
                            if ($foundCount === 1) {
                                $vk = $validKeys[0];
                                $plan['metode_penilaian'][$vk]['checked'] = true;
                                if ($imp['bobot'] > 0) {
                                    $plan['metode_penilaian'][$vk]['bobot'] = $imp['bobot'];
                                }
                            } else {
                                $labelToColumn = $this->getDisplayLabelToColumnMap();
                                $limitsRow = DB::table('metode_penilaian')
                                    ->where('kode_mk', $this->kode_mk)
                                    ->selectRaw('SUM(mbkm) as mbkm, SUM(kehadiran) as kehadiran, SUM(tugas) as tugas, SUM(quiz) as quiz, SUM(uts) as uts, SUM(uas) as uas, SUM(praktik) as praktik')
                                    ->first();

                                $limitsMap = [];
                                $totalLimitSum = 0;
                                foreach ($validKeys as $vk) {
                                    $col = $labelToColumn[$vk] ?? null;
                                    $lVal = ($limitsRow && $col) ? (float) ($limitsRow->$col ?? 0) : 1;
                                    $lVal = $lVal > 0 ? $lVal : 1;
                                    $limitsMap[$vk] = $lVal;
                                    $totalLimitSum += $lVal;
                                }

                                foreach ($validKeys as $vk) {
                                    $plan['metode_penilaian'][$vk]['checked'] = true;
                                    if ($imp['bobot'] > 0) {
                                        $share = round(($limitsMap[$vk] / $totalLimitSum) * $imp['bobot'], 2);
                                        $plan['metode_penilaian'][$vk]['bobot'] = $share;
                                    }
                                }
                            }
                        }

                        if ($foundCount === 0) {
                            if ($pNum === 8) {
                                foreach ($plan['metode_penilaian'] as $k => $v) {
                                    if (str_contains(strtolower($k), 'uts')) {
                                        $plan['metode_penilaian'][$k]['checked'] = true;
                                        break;
                                    }
                                }
                            } elseif ($pNum === 16) {
                                foreach ($plan['metode_penilaian'] as $k => $v) {
                                    if (str_contains(strtolower($k), 'uas')) {
                                        $plan['metode_penilaian'][$k]['checked'] = true;
                                        break;
                                    }
                                }
                            } else {
                                $firstKey = array_key_first($plan['metode_penilaian']);
                                if ($firstKey) {
                                    $plan['metode_penilaian'][$firstKey]['checked'] = true;
                                }
                            }
                        }
                    }
                    $this->weeklyPlans[$idx] = $plan;
                }
                unset($plan);
            }

            // Populate Tasks if present
            if (! empty($importedTasks)) {
                foreach ($importedTasks as $tItem) {
                    preg_match('/\d+/', $tItem['jadwal'], $matches);
                    $pNum = ! empty($matches) ? (int) $matches[0] : 1;
                    $this->tasks[$pNum] = [
                        'tujuan' => $tItem['judul'],
                        'uraian' => $tItem['deskripsi'],
                        'kriteria' => $tItem['metode'],
                    ];
                }
            }

            // Populate UTS & UAS data
            if (! empty($importedUtsSoal)) {
                $this->utsData = [
                    'tujuan' => $utsTujuan ?: ($this->utsData['tujuan'] ?? 'Evaluasi Capaian Pembelajaran Pertemuan 1-7'),
                    'ruang_lingkup' => $utsRuang ?: ($this->utsData['ruang_lingkup'] ?? 'Materi Pertemuan 1 s.d 7'),
                    'soal' => $importedUtsSoal,
                ];
            }
            if (! empty($importedUasSoal)) {
                $this->uasData = [
                    'tujuan' => $uasTujuan ?: ($this->uasData['tujuan'] ?? 'Evaluasi Capaian Pembelajaran Pertemuan 9-15'),
                    'ruang_lingkup' => $uasRuang ?: ($this->uasData['ruang_lingkup'] ?? 'Materi Pertemuan 9 s.d 15'),
                    'soal' => $importedUasSoal,
                ];
            }

            if (! empty($importedWeekly)) {
                session()->flash('message', 'Berhasil mengimpor data RPS ('.count($importedWeekly).' Pertemuan) dari file Excel!');
            } else {
                session()->flash('error', 'Tidak ada data minggu (Pertemuan 1-16) yang berhasil dibaca. Pastikan tabel Rencana Pembelajaran Mingguan terisi dengan benar pada file Excel.');
            }
        } catch (\Throwable $e) {
            session()->flash('error', 'Gagal mengimpor file Excel: '.$e->getMessage());
        } finally {
            if (isset($isTempCreated) && $isTempCreated && isset($realPath) && file_exists($realPath)) {
                @unlink($realPath);
            }
            $this->reset('file_import_rps');
        }
    }
}
