<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\MetodePenilaian;
use App\Models\Portofolio;
use App\Models\Prodi;
use App\Models\RelasiCapaian;
use App\Models\SiteSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDF;

class PortofolioController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Portofolio::class);

        if (Schema::hasTable('portofolios')) {
            Schema::table('portofolios', function (Blueprint $table) {
                $cols = [
                    'status_kaprodi' => fn () => $table->string('status_kaprodi')->default('Pending'),
                    'status_dekan' => fn () => $table->string('status_dekan')->default('Pending'),
                    'catatan_kaprodi' => fn () => $table->text('catatan_kaprodi')->nullable(),
                    'catatan_dekan' => fn () => $table->text('catatan_dekan')->nullable(),
                    'kelas' => fn () => $table->string('kelas')->nullable(),
                    'verified_kaprodi_at' => fn () => $table->timestamp('verified_kaprodi_at')->nullable(),
                    'verified_dekan_at' => fn () => $table->timestamp('verified_dekan_at')->nullable(),
                ];

                foreach ($cols as $name => $adder) {
                    if (! Schema::hasColumn('portofolios', $name)) {
                        $adder();
                    }
                }
            });
        }

        if (! Schema::hasTable('portofolio_verifikasis')) {
            Schema::create('portofolio_verifikasis', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('portofolio_id')->nullable();
                $table->string('kode_mk');
                $table->string('angkatan');
                $table->string('role');
                $table->string('verifier_name')->nullable();
                $table->string('status');
                $table->text('catatan')->nullable();
                $table->timestamps();
            });
        }

        $user = Auth::user();
        $prodiUser = $user->profil->prodi ?? null;
        $isApoteker = ($prodiUser === 'Profesi Apoteker');
        $filterTahun = $request->get('tahun');
        $filterKelas = $isApoteker ? $request->get('kelas') : null;
        $filterStatus = $request->get('status');

        $scopePengampu = function ($queryBuilder) use ($user): void {
            if ($user->isAdmin() || $user->isKaprodiOrSetara()) {
                return;
            }

            $legacyVisible = (bool) config('simpobe.legacy_unmapped_mk_visible');

            $queryBuilder->where(function ($q) use ($user, $legacyVisible): void {
                // MK yang memang diampu user
                $q->whereExists(function ($sub) use ($user): void {
                    $sub->selectRaw('1')
                        ->from('mk_pengampu')
                        ->whereColumn('mk_pengampu.kode_mk', 'penilaian_komponens.kode_mk')
                        ->where('mk_pengampu.user_id', $user->id);
                });

                if ($legacyVisible) {
                    // Legacy: MK tanpa mapping pengampu sama sekali tetap tampil.
                    $q->orWhereNotExists(function ($sub): void {
                        $sub->selectRaw('1')
                            ->from('mk_pengampu')
                            ->whereColumn('mk_pengampu.kode_mk', 'penilaian_komponens.kode_mk');
                    });
                }
            });
        };

        $listTahunQuery = DB::table('penilaian_komponens')
            ->join('mata_kuliah', 'mata_kuliah.kode_mk', '=', 'penilaian_komponens.kode_mk')
            ->where('mata_kuliah.prodi', $prodiUser);
        $scopePengampu($listTahunQuery);

        $list_tahun = $listTahunQuery
            ->distinct()
            ->orderBy('penilaian_komponens.tahun_akademik', 'desc')
            ->pluck('penilaian_komponens.tahun_akademik');

        $list_kelas = collect();
        if ($isApoteker) {
            $listKelasQuery = DB::table('penilaian_komponens')
                ->join('mata_kuliah', 'mata_kuliah.kode_mk', '=', 'penilaian_komponens.kode_mk')
                ->join('mahasiswas', 'mahasiswas.nim', '=', 'penilaian_komponens.nim')
                ->where('mata_kuliah.prodi', $prodiUser)
                ->whereNotNull('mahasiswas.kelas')
                ->where('mahasiswas.kelas', '!=', '');
            $scopePengampu($listKelasQuery);

            $list_kelas = $listKelasQuery
                ->distinct()
                ->orderBy('mahasiswas.kelas', 'asc')
                ->pluck('mahasiswas.kelas');
        }

        $query = DB::table('mata_kuliah')
            ->join('penilaian_komponens', 'mata_kuliah.kode_mk', '=', 'penilaian_komponens.kode_mk')
            ->leftJoin('mahasiswas', 'mahasiswas.nim', '=', 'penilaian_komponens.nim')
            ->leftJoin('portofolios', 'portofolios.kode_mk', '=', 'mata_kuliah.kode_mk')
            ->where('mata_kuliah.prodi', $prodiUser);
        $scopePengampu($query);

        if ($filterTahun) {
            $query->where('penilaian_komponens.tahun_akademik', $filterTahun);
        }

        if ($isApoteker && $filterKelas) {
            $query->where('mahasiswas.kelas', $filterKelas);
        }

        if ($filterStatus) {
            if ($filterStatus === 'Sudah Direvisi') {
                $query->where(function ($q) {
                    $q->where('portofolios.status_kaprodi', 'Sudah Direvisi')
                        ->orWhere('portofolios.status_dekan', 'Sudah Direvisi');
                });
            } elseif ($filterStatus === 'Pending') {
                $query->where(function ($q) {
                    $q->whereNull('portofolios.status_kaprodi')
                        ->orWhere('portofolios.status_kaprodi', 'Pending');
                })->where(function ($q) {
                    $q->whereNull('portofolios.status_dekan')
                        ->orWhere('portofolios.status_dekan', 'Pending');
                });
            } elseif ($filterStatus === 'Ditolak') {
                $query->where(function ($q) {
                    $q->where('portofolios.status_kaprodi', 'Ditolak')
                        ->orWhere('portofolios.status_dekan', 'Ditolak');
                });
            } elseif ($filterStatus === 'Disetujui') {
                $query->where(function ($q) {
                    $q->where('portofolios.status_kaprodi', 'Disetujui')
                        ->orWhere('portofolios.status_dekan', 'Disetujui');
                });
            }
        }

        $perPage = $request->get('per_page', 10);
        $paginateCount = 10;
        if ($perPage === 'all') {
            $paginateCount = 999999;
        } elseif (in_array((int) $perPage, [10, 20])) {
            $paginateCount = (int) $perPage;
        }

        $selects = [
            'mata_kuliah.nama_mk',
            'mata_kuliah.kode_mk',
            'penilaian_komponens.tahun_akademik',
            'penilaian_komponens.smt as semester',
            'mata_kuliah.prodi',
        ];
        $groupBys = [
            'mata_kuliah.nama_mk',
            'mata_kuliah.kode_mk',
            'penilaian_komponens.tahun_akademik',
            'penilaian_komponens.smt',
            'mata_kuliah.prodi',
        ];

        if ($isApoteker) {
            $selects[] = 'mahasiswas.kelas';
            $groupBys[] = 'mahasiswas.kelas';
        }

        $data_portofolio = $query->select($selects)
            ->groupBy($groupBys)
            ->orderBy('penilaian_komponens.tahun_akademik', 'desc')
            ->paginate($paginateCount);

        $data_portofolio = $data_portofolio->through(function ($item) use ($isApoteker) {
            $itemKelas = $isApoteker ? ($item->kelas ?? null) : null;

            $portofolioQuery = Portofolio::where('kode_mk', $item->kode_mk)
                ->where('tahun_akademik', $item->tahun_akademik)
                ->where('semester', (string) $item->semester);
            if ($isApoteker && $itemKelas) {
                $portofolioQuery->where(function ($q) use ($itemKelas) {
                    $q->where('kelas', $itemKelas)->orWhereNull('kelas');
                });
            }
            $portofolio = $portofolioQuery->first();

            $angkatanQuery = DB::table('penilaian_komponens')
                ->join('mahasiswas', 'mahasiswas.nim', '=', 'penilaian_komponens.nim')
                ->where('penilaian_komponens.kode_mk', $item->kode_mk)
                ->where('penilaian_komponens.tahun_akademik', $item->tahun_akademik);

            if ($isApoteker && $itemKelas) {
                $angkatanQuery->where('mahasiswas.kelas', $itemKelas);
            }
            $angkatanMhs = $angkatanQuery->value('mahasiswas.angkatan');

            if ($portofolio) {
                $item->hasPortofolio = true;
                $item->angkatan = $portofolio->angkatan ?: $angkatanMhs;

                $item->is_penelitian = ! empty($portofolio->integrasi_penelitian);
                $item->is_pengabmas = ! empty($portofolio->integrasi_pengabmas);
                $item->status_kaprodi = $portofolio->status_kaprodi ?? 'Pending';
                $item->status_dekan = $portofolio->status_dekan ?? 'Pending';
                $item->catatan_kaprodi = $portofolio->catatan_kaprodi;
                $item->catatan_dekan = $portofolio->catatan_dekan;
                $item->jumlah_revisi = $portofolio->jumlah_revisi ?? 0;
                $item->revisi_ke = $portofolio->revisi_ke ?? 0;
                $item->created_at = $portofolio->created_at;

                $verifikatorInfo = $portofolio->getVerifikatorInfo();
                $item->verifikator_role = $verifikatorInfo['role'];
                $item->verifikator_title = $verifikatorInfo['title'];
                $item->verifikator_status = $verifikatorInfo['status'];
                $item->verifikator_catatan = $verifikatorInfo['catatan'];
            } else {
                $item->hasPortofolio = false;

                $item->angkatan = $angkatanMhs;

                $item->is_penelitian = false;
                $item->is_pengabmas = false;
                $item->status_kaprodi = 'Pending';
                $item->status_dekan = 'Pending';
                $item->catatan_kaprodi = null;
                $item->catatan_dekan = null;
                $item->jumlah_revisi = 0;
                $item->revisi_ke = 0;
                $item->created_at = null;

                $item->verifikator_role = 'kaprodi';
                $item->verifikator_title = 'Ketua Program Studi';
                $item->verifikator_status = 'Pending';
                $item->verifikator_catatan = null;
            }

            if (! $isApoteker) {
                $item->kelas = null;
            }

            $dosenKoordinator = DB::table('penilaian_komponens')
                ->where('kode_mk', $item->kode_mk)
                ->where('tahun_akademik', $item->tahun_akademik)
                ->value('dosen1');
            $item->dosen_koordinator = $dosenKoordinator ?: '-';

            return $item;
        });

        return view('portofolio.index', compact('data_portofolio', 'list_tahun', 'filterTahun', 'perPage', 'list_kelas', 'filterKelas', 'prodiUser', 'isApoteker', 'filterStatus'));
    }

    public function download(Request $request, $kode_mk, $angkatan)
    {
        // 1. Get Course (Mata Kuliah) details first to know the correct prodi
        $targetProdi = $request->get('prodi') ?? (Auth::user()->profil->prodi ?? null);
        $matchedProdi = Prodi::findByNameFlexible($targetProdi);
        $targetProdiName = $matchedProdi?->nama_prodi ?? $targetProdi;

        $mk = MataKuliah::where('kode_mk', $kode_mk)
            ->when($targetProdiName, function ($q) use ($targetProdiName, $targetProdi) {
                $q->where(function ($sq) use ($targetProdiName, $targetProdi) {
                    $sq->where('prodi', $targetProdiName)
                        ->orWhere('prodi', $targetProdi);
                });
            })
            ->first();

        if (! $mk) {
            $mk = MataKuliah::where('kode_mk', $kode_mk)->firstOrFail();
        }

        $courseProdi = $mk->prodi;
        $courseProdiMatched = Prodi::findByNameFlexible($courseProdi);
        $cleanCourseProdi = trim(preg_replace('/^(S1|S2|D3|D4|Profesi)\s+/i', '', $courseProdi));
        $prodiVariants = array_unique(array_filter([
            $courseProdi,
            $courseProdiMatched?->nama_prodi,
            $cleanCourseProdi,
            'S1 '.$cleanCourseProdi,
        ]));

        $isApotekerCourse = ($courseProdi === 'Profesi Apoteker');
        $kelas = $isApotekerCourse ? $request->get('kelas') : null;

        // Get Fakultas information
        $prodiModel = Prodi::with('fakultas')->where('nama_prodi', $courseProdi)->first();
        $fakultasName = $prodiModel?->fakultas?->nama_fakultas ?? 'Sains dan Teknologi';
        $kodeFakultas = $prodiModel?->fakultas?->kode_fakultas ?? 'FST';

        // 2. Portofolio & Metadata (terikat ke periode portofolio hasil pencarian)
        $portofolio = $this->findPortofolio($request, $kode_mk, $angkatan, $kelas, ['details']);

        if ($portofolio) {
            $this->authorize('view', $portofolio);
        } else {
            $this->authorize('viewCourse', [
                Portofolio::class,
                (string) $kode_mk,
                $request->filled('tahun_akademik') ? (string) $request->get('tahun_akademik') : null,
                $request->filled('semester') ? (string) $request->get('semester') : null,
                $kelas,
            ]);

            abort(404, 'Portofolio untuk periode yang diminta tidak ditemukan.');
        }

        $info = DB::table('penilaian_komponens')
            ->where('kode_mk', $kode_mk)
            ->whereIn('prodi', $prodiVariants)
            ->when(filled($portofolio->tahun_akademik), fn ($q) => $q->where('tahun_akademik', (string) $portofolio->tahun_akademik))
            ->when(filled($portofolio->semester), fn ($q) => $q->where('smt', (string) $portofolio->semester))
            ->orderByDesc('tahun_akademik')
            ->orderByDesc('id')
            ->first();

        $metadata = $info ? [
            'semester' => $info->smt ?? $info->semester ?? '-',
            'tahun_akademik' => $info->tahun_akademik ?? '-',
            'dosen_koordinator' => $info->dosen1 ?? '-',
            'dosen_anggota' => $info->dosen2 ?? '-',
            'dosen_anggota2' => $info->dosen3 ?? null,
        ] : [
            'semester' => '-', 'tahun_akademik' => '-', 'dosen_koordinator' => '-', 'dosen_anggota' => '-', 'dosen_anggota2' => null,
        ];

        // 3. Dekan & Kaprodi
        $dekan = User::with('profil')
            ->whereHas('profil', fn ($q) => $q->where('jabatan_struktural', 'Dekan')->where('fakultas', $fakultasName))
            ->first();

        if (! $dekan) {
            $dekan = User::with('profil')->whereHas('profil', fn ($q) => $q->where('jabatan_struktural', 'Dekan'))->first();
        }

        $kaprodi = User::with('profil')
            ->whereHas('profil', fn ($q) => $q->where('jabatan_struktural', 'Kaprodi')->whereIn('prodi', $prodiVariants))
            ->first();

        // 4. Relasi & Metode
        $relasiQuery = RelasiCapaian::with([
            'cpl' => fn ($q) => $q->whereIn('prodi', $prodiVariants),
            'cpmk' => fn ($q) => $q->whereIn('prodi', $prodiVariants),
            'subCpmk' => fn ($q) => $q->whereIn('prodi', $prodiVariants),
        ])->where('kode_mk', $kode_mk);

        $relasis = (clone $relasiQuery)->whereIn('prodi', $prodiVariants)->get();
        if ($relasis->isEmpty()) {
            $relasis = $relasiQuery->get();
        }

        $relasi_grouped = $relasis->groupBy(['kode_cpl', 'kode_cpmk']);
        $metode_penilaians = MetodePenilaian::where('kode_mk', $kode_mk)->whereIn('prodi', $prodiVariants)->orderBy('kode_cpmk', 'asc')->get();

        // 5. Mahasiswa & Nilai
        $listCpmkQuery = RelasiCapaian::where('kode_mk', $kode_mk)
            ->select('kode_cpmk', 'kode_cpl')
            ->distinct()
            ->with(['cpmk' => fn ($q) => $q->whereIn('prodi', $prodiVariants)])
            ->orderBy('kode_cpl', 'asc')
            ->orderBy('kode_cpmk', 'asc');

        $list_cpmk = (clone $listCpmkQuery)->whereIn('prodi', $prodiVariants)->get();
        if ($list_cpmk->isEmpty()) {
            $list_cpmk = $listCpmkQuery->get();
        }

        $students = Mahasiswa::where('angkatan', $angkatan)
            ->whereIn('prodi', $prodiVariants)
            ->when($kelas, fn ($q) => $q->where('kelas', $kelas))
            ->with(['penilaian' => fn ($q) => $q->where('kode_mk', $kode_mk)])
            ->get();

        $stats = [];
        $cpmk_stats = [];

        foreach ($list_cpmk as $c) {
            $kode_cpmk = $c->kode_cpmk;
            $stats[$kode_cpmk] = ['Tinggi' => 0, 'Sedang' => 0, 'Rendah' => 0, 'Tidak Tercapai' => 0];

            $totalNilaiCPMK = 0;
            $jumlahMhs = $students->count();

            // Ambil total bobot untuk normalisasi (Sesuai kolom tabel metode_penilaian)
            $totalBobotCPMK = MetodePenilaian::where('kode_mk', $kode_mk)
                ->whereIn('prodi', $prodiVariants)
                ->where('kode_cpmk', $kode_cpmk)
                ->selectRaw('SUM(mbkm + kehadiran + tugas + quiz + uts + uas + praktik) as total')
                ->value('total');

            foreach ($students as $student) {
                // Hitung nilai kontribusi menggunakan fungsi yang sudah diperbaiki mappingnya
                $nilaiKontribusi = $this->hitungNilai($student, $kode_cpmk, $kode_mk, $courseProdi);

                // NORMALISASI ke skala 100
                $nilaiSkala100 = ($totalBobotCPMK > 0)
                    ? ($nilaiKontribusi / ($totalBobotCPMK / 100))
                    : 0;

                $totalNilaiCPMK += $nilaiSkala100;

                if ($nilaiSkala100 >= 80) {
                    $stats[$kode_cpmk]['Tinggi']++;
                } elseif ($nilaiSkala100 >= 60) {
                    $stats[$kode_cpmk]['Sedang']++;
                } elseif ($nilaiSkala100 >= 40) {
                    $stats[$kode_cpmk]['Rendah']++;
                } else {
                    $stats[$kode_cpmk]['Tidak Tercapai']++;
                }
            }

            $cpmk_stats[$kode_cpmk] = [
                'rerata' => $jumlahMhs > 0 ? round($totalNilaiCPMK / $jumlahMhs, 2) : 0,
                'persentase' => $jumlahMhs > 0 ? round((($stats[$kode_cpmk]['Tinggi'] + $stats[$kode_cpmk]['Sedang'] + $stats[$kode_cpmk]['Rendah']) / $jumlahMhs) * 100, 2) : 0,
                'total' => $jumlahMhs,
            ];
        }

        // --- LOGO & GRAFIK PDF ---
        $chartPieBase64 = $request->chartPieData;
        $chartBarBase64 = $request->chartBarData;
        $siteSetting = SiteSetting::first();
        $logoFile = $siteSetting ? $siteSetting->university_logo : null;
        $logoPath = $logoFile ? public_path('img/'.$logoFile) : null;

        if (! $logoPath || ! file_exists($logoPath)) {
            $logoPath = public_path('img/simpobe.png');
        }

        if (! file_exists($logoPath)) {
            $pngFiles = glob(public_path('img/*.png'));
            if (! empty($pngFiles)) {
                $logoPath = $pngFiles[0];
            }
        }

        $logoBase64 = ($logoPath && file_exists($logoPath)) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath)) : null;

        $data = compact(
            'metadata', 'mk', 'dekan', 'kaprodi', 'portofolio', 'logoBase64',
            'cpmk_stats', 'relasis', 'relasi_grouped', 'metode_penilaians',
            'list_cpmk', 'students', 'stats', 'chartPieBase64', 'chartBarBase64',
            'fakultasName', 'kodeFakultas', 'kelas'
        );

        if ($request->isMethod('post')) {
            $pdf = PDF::loadView('pdf.portofolio_full', $data);
            $pdf->setPaper('a4', 'portrait');

            return $pdf->stream('Portofolio_'.$kode_mk.'.pdf');
        }

        return view('pdf.portofolio_full', $data);
    }

    public function hitungNilai($student, $kode_cpmk, $kode_mk_input = null, $prodi_input = null)
    {
        // Mengamankan parameter untuk controller atau livewire
        $mk = $kode_mk_input ?? ($this->kode_mk ?? null);
        $prodi = $prodi_input ?? ($this->prodi_login ?? null);

        $nilai_mhs = $student->penilaian->first();
        if (! $nilai_mhs) {
            return 0;
        }

        $matchedProdi = Prodi::findByNameFlexible($prodi);
        $cleanProdi = trim(preg_replace('/^(S1|S2|D3|D4|Profesi)\s+/i', '', $prodi ?? ''));
        $prodiVariants = array_unique(array_filter([
            $prodi,
            $matchedProdi?->nama_prodi,
            $cleanProdi,
            'S1 '.$cleanProdi,
        ]));

        $metodes = MetodePenilaian::where('kode_mk', $mk)
            ->whereIn('prodi', $prodiVariants)
            ->where('kode_cpmk', $kode_cpmk)
            ->orderBy('kode_cpmk', 'asc')
            ->get();

        $total_kontribusi = 0;

        // Mapping yang sudah dicocokkan antar tabel
        $map_kolom = [
            'kehadiran' => 'kehadiran',
            'tugas' => 'tugas',
            'quiz' => 'kuiz',        // Kunci: metode_penilaian, Nilai: penilaian_komponens
            'praktik' => 'praktik',
            'uts' => 'uts',
            'uas' => 'uas',
            'mbkm' => 'nilai_mbkm',   // Kunci: metode_penilaian, Nilai: penilaian_komponens
        ];

        foreach ($metodes as $m) {
            foreach ($map_kolom as $kolom_metode => $kolom_penilaian) {
                $bobot = (float) ($m->$kolom_metode ?? 0);
                if ($bobot > 0) {
                    $nilai_mentah = (float) ($nilai_mhs->$kolom_penilaian ?? 0);
                    // Rumus: (Bobot / 100) * Nilai Mahasiswa
                    $total_kontribusi += ($bobot / 100) * $nilai_mentah;
                }
            }
        }

        return $total_kontribusi;
    }

    public function getKetercapaian($nilai)
    {
        if ($nilai >= 80) {
            return ['label' => 'Tinggi', 'color' => 'color: #059669;'];
        }
        if ($nilai >= 60) {
            return ['label' => 'Sedang', 'color' => 'color: #10B981;'];
        }
        if ($nilai >= 40) {
            return ['label' => 'Rendah', 'color' => 'color: #D97706;'];
        }

        return ['label' => 'Tidak Tercapai', 'color' => 'color: #DC2626;'];
    }

    public function updateKoordinator(Request $request): JsonResponse
    {
        $this->authorize('updateKoordinator', Portofolio::class);

        $request->validate([
            'kode_mk' => 'required',
            'tahun_akademik' => 'required',
            'dosen_koordinator' => 'nullable|string',
        ]);

        $prodiUser = Auth::user()->profil->prodi ?? null;

        DB::table('penilaian_komponens')
            ->where('kode_mk', $request->kode_mk)
            ->where('tahun_akademik', $request->tahun_akademik)
            ->when($prodiUser, fn ($q) => $q->where('prodi', $prodiUser))
            ->update([
                'dosen1' => $request->dosen_koordinator,
            ]);

        return response()->json(['success' => true]);
    }

    public function verify(Request $request): JsonResponse
    {
        $request->validate([
            'kode_mk' => 'required',
            'angkatan' => 'required',
            'tahun_akademik' => 'nullable|string|max:15',
            'semester' => 'nullable|string|max:20',
            'kelas' => 'nullable|string|max:20',
            'role' => 'required|in:kaprodi,dekan',
            'status' => 'required|in:Pending,Disetujui,Ditolak',
            'catatan' => 'nullable|string',
        ]);

        $portofolio = Portofolio::where('kode_mk', $request->kode_mk)
            ->where('angkatan', $request->angkatan)
            ->when($request->filled('tahun_akademik'), fn ($q) => $q->where('tahun_akademik', $request->tahun_akademik))
            ->when($request->filled('semester'), fn ($q) => $q->where('semester', $request->semester))
            ->when($request->filled('kelas'), fn ($q) => $q->where('kelas', $request->kelas))
            ->first();

        if (! $portofolio) {
            return response()->json(['success' => false, 'message' => 'Portofolio belum diisi.'], 404);
        }

        $this->authorize('verify', [$portofolio, (string) $request->role]);

        $now = now();
        $verifierName = Auth::user()->name ?? Auth::user()->profil?->nama ?? Auth::user()->email;

        if ($request->role === 'kaprodi') {
            $portofolio->status_kaprodi = $request->status;
            $portofolio->catatan_kaprodi = $request->status === 'Ditolak' ? $request->catatan : null;
            $portofolio->verified_kaprodi_at = $now;
        } else {
            $portofolio->status_dekan = $request->status;
            $portofolio->catatan_dekan = $request->status === 'Ditolak' ? $request->catatan : null;
            $portofolio->verified_dekan_at = $now;
        }

        if ($request->status === 'Ditolak') {
            $portofolio->latest_catatan_revisi = $request->catatan;
        }

        $portofolio->save();

        if (! Schema::hasTable('portofolio_verifikasis')) {
            Schema::create('portofolio_verifikasis', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('portofolio_id')->nullable();
                $table->string('kode_mk');
                $table->string('angkatan');
                $table->string('role');
                $table->string('verifier_name')->nullable();
                $table->string('status');
                $table->text('catatan')->nullable();
                $table->integer('revisi_ke')->default(0);
                $table->timestamps();
            });
        }

        DB::table('portofolio_verifikasis')->insert([
            'portofolio_id' => $portofolio->id,
            'kode_mk' => $portofolio->kode_mk,
            'angkatan' => $portofolio->angkatan,
            'role' => $request->role,
            'verifier_name' => $verifierName,
            'status' => $request->status,
            'catatan' => $request->catatan,
            'revisi_ke' => $portofolio->jumlah_revisi ?? 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return response()->json(['success' => true]);
    }

    public function history(Request $request, $kode_mk, $angkatan): JsonResponse
    {
        $portofolio = $this->findPortofolio($request, $kode_mk, $angkatan, $request->get('kelas'));

        if (! $portofolio) {
            $this->authorize('viewCourse', [
                Portofolio::class,
                (string) $kode_mk,
                $request->filled('tahun_akademik') ? (string) $request->get('tahun_akademik') : null,
                $request->filled('semester') ? (string) $request->get('semester') : null,
                $request->filled('kelas') ? (string) $request->get('kelas') : null,
            ]);

            return response()->json([
                'success' => true,
                'histories' => [],
                'portofolio' => null,
            ]);
        }

        $this->authorize('view', $portofolio);

        $histories = [];
        if (Schema::hasTable('portofolio_verifikasis')) {
            $hasKelasColumn = Schema::hasColumn('portofolio_verifikasis', 'kelas');
            $targetKelas = filled($portofolio->kelas) ? (string) $portofolio->kelas : null;

            $histories = DB::table('portofolio_verifikasis')
                ->where(function ($query) use ($portofolio, $hasKelasColumn, $targetKelas) {
                    $query->where('portofolio_id', $portofolio->id)
                        ->orWhere(function ($legacy) use ($portofolio, $hasKelasColumn, $targetKelas) {
                            $legacy->whereNull('portofolio_id')
                                ->where('kode_mk', $portofolio->kode_mk)
                                ->where('angkatan', $portofolio->angkatan)
                                ->when($hasKelasColumn, function ($q) use ($targetKelas) {
                                    if ($targetKelas === null) {
                                        $q->whereNull('kelas');

                                        return;
                                    }

                                    $q->where(function ($sq) use ($targetKelas) {
                                        $sq->where('kelas', $targetKelas)
                                            ->orWhereNull('kelas');
                                    });
                                });
                        });
                })
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->get()
                ->map(function ($item) {
                    $item->created_at_formatted = Carbon::parse($item->created_at)->locale('id')->translatedFormat('d M Y, H:i').' WIB';
                    $item->role_label = ucfirst($item->role);
                    $item->legacy = $item->portofolio_id === null;

                    return $item;
                });
        }

        return response()->json([
            'success' => true,
            'histories' => $histories,
            'portofolio' => [
                'status_kaprodi' => $portofolio->status_kaprodi ?? 'Pending',
                'status_dekan' => $portofolio->status_dekan ?? 'Pending',
                'catatan_kaprodi' => $portofolio->catatan_kaprodi,
                'catatan_dekan' => $portofolio->catatan_dekan,
                'verified_kaprodi_at' => $portofolio->verified_kaprodi_at ? Carbon::parse($portofolio->verified_kaprodi_at)->locale('id')->translatedFormat('d M Y, H:i').' WIB' : null,
                'verified_dekan_at' => $portofolio->verified_dekan_at ? Carbon::parse($portofolio->verified_dekan_at)->locale('id')->translatedFormat('d M Y, H:i').' WIB' : null,
            ],
        ]);
    }

    /**
     * Cari portofolio sesuai periode. Tahun akademik, semester, dan kelas dari request
     * membatasi hasil tanpa fallback ke periode lain; tanpa periode, diambil yang terbaru.
     *
     * @param  array<int, string>  $with
     */
    protected function findPortofolio(Request $request, $kode_mk, $angkatan, ?string $kelas = null, array $with = []): ?Portofolio
    {
        $tahun = $request->filled('tahun_akademik') ? (string) $request->get('tahun_akademik') : null;
        $semester = $request->filled('semester') ? (string) $request->get('semester') : null;

        return Portofolio::with($with)
            ->where('kode_mk', $kode_mk)
            ->where('angkatan', $angkatan)
            ->when($tahun, fn ($q) => $q->where('tahun_akademik', $tahun))
            ->when($semester, fn ($q) => $q->where('semester', $semester))
            ->when($kelas, fn ($q) => $q->where(function ($sq) use ($kelas) {
                $sq->where('kelas', $kelas)->orWhereNull('kelas');
            }))
            ->orderByDesc('tahun_akademik')
            ->orderByDesc('id')
            ->first();
    }
}
