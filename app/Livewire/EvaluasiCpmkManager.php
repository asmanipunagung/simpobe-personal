<?php

namespace App\Livewire;

use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\MetodePenilaian;
use App\Models\Portofolio;
use App\Models\PortofolioDetail;
use App\Models\RelasiCapaian;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class EvaluasiCpmkManager extends Component
{
    use AuthorizesRequests;

    #[Url]
    public $angkatan;

    #[Url]
    public $kode_mk;

    #[Url]
    #[Locked]
    public $kelas;

    #[Url]
    #[Locked]
    public $tahun_akademik;

    #[Url]
    #[Locked]
    public $semester;

    #[Locked]
    public bool $hasInvalidPeriodParam = false;

    // Data Utama
    public $list_cpmk;

    #[Locked]
    public $metadata = [];

    #[Locked]
    public $prodi_login;

    // Properti Portofolio (UI)
    public $confirmingPortofolio = false;

    public $hasPortofolio = false;

    #[Locked]
    public $status_kaprodi = 'Pending';

    #[Locked]
    public $status_dekan = 'Pending';

    public $catatan_kaprodi;

    public $catatan_dekan;

    #[Locked]
    public $verified_kaprodi_at;

    #[Locked]
    public $verified_dekan_at;

    public $verifikasi_histories = [];

    // Input Portofolio (Main)
    public $link_rps;

    public $lik_jurnal_pengajaran;

    public $link_presensi_kehadiran_mahasiswa;

    public $link_bahan_ajar;

    public $link_analisis_soal;

    public $link_sampel_pekerjaan_mahasiswa;

    public $link_nilai_panjang;

    // Integrasi & Checkbox Logic
    public $has_penelitian = false;

    public $has_pengabmas = false;

    public $integrasi_penelitian;

    public $integrasi_pengabmas;

    // Input Portofolio (Detail per CPMK)
    public $cpmk_inputs = [];

    // Dummy fill flag
    public bool $useDummyData = false;

    public function mount($angkatan = null, $kode_mk = null, $kelas = null, $tahun_akademik = null, $semester = null): void
    {
        if ($angkatan) {
            $this->angkatan = $angkatan;
        }
        if ($kode_mk) {
            $this->kode_mk = $kode_mk;
        }
        if ($kelas) {
            $this->kelas = $kelas;
        }

        $rawTahun = $tahun_akademik ?? $this->tahun_akademik ?? request()->query('tahun_akademik');
        $rawSemester = $semester ?? $this->semester ?? request()->query('semester');

        $this->hasInvalidPeriodParam = false;
        $this->tahun_akademik = $this->normalizePeriodParam($rawTahun);
        $this->semester = $this->normalizePeriodParam($rawSemester);

        $this->list_cpmk = collect();
        $this->prodi_login = Auth::user()->profil->prodi ?? null;

        if ($this->kode_mk) {
            $this->authorize('viewCourse', [
                Portofolio::class,
                (string) $this->kode_mk,
                $this->tahun_akademik,
                $this->semester,
                $this->kelas ?: null,
            ]);
        }

        if ($this->kode_mk && $this->angkatan) {
            $this->loadData();
        }
    }

    protected function normalizePeriodParam(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_string($value)) {
            $this->hasInvalidPeriodParam = true;

            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        if (mb_strlen($trimmed) > 20) {
            $this->hasInvalidPeriodParam = true;

            return null;
        }

        return $trimmed;
    }

    public function cari()
    {
        if ($this->angkatan && $this->kode_mk) {
            return redirect()->to(route('penilaian.evaluasi_cpmk_hasil', array_filter([
                'angkatan' => $this->angkatan,
                'kode_mk' => $this->kode_mk,
                'kelas' => $this->kelas,
            ])));
        }
    }

    public function loadListCpmk(): void
    {
        $prodiUser = $this->prodi_login;

        $mk_check = MataKuliah::where('kode_mk', $this->kode_mk)
            ->when($prodiUser, fn ($q) => $q->where(function ($sq) use ($prodiUser) {
                $sq->where('prodi', $prodiUser)
                    ->orWhere('prodi', '')
                    ->orWhereNull('prodi');
            }))
            ->first();

        if (! $mk_check) {
            $this->list_cpmk = collect();

            return;
        }

        $this->list_cpmk = RelasiCapaian::where('kode_mk', $this->kode_mk)
            ->when($mk_check->kurikulum_id, fn ($q) => $q->where('kurikulum_id', $mk_check->kurikulum_id))
            ->when($this->prodi_login, fn ($q) => $q->where(function ($sq) {
                $sq->where('prodi', $this->prodi_login)
                    ->orWhere('prodi', '')
                    ->orWhereNull('prodi');
            }))
            ->select('kode_cpmk', 'kode_cpl')
            ->distinct()
            ->with(['cpmk' => fn ($q) => $q->when($mk_check->kurikulum_id, fn ($sq) => $sq->where('kurikulum_id', $mk_check->kurikulum_id))])
            ->orderBy('kode_cpl', 'asc')
            ->orderBy('kode_cpmk', 'asc')
            ->get();
    }

    public function loadData()
    {
        if ($this->kode_mk) {
            $this->authorize('viewCourse', [
                Portofolio::class,
                (string) $this->kode_mk,
                $this->tahun_akademik,
                $this->semester,
                $this->kelas ?: null,
            ]);
        }

        $prodiUser = $this->prodi_login;

        $mk_check = MataKuliah::where('kode_mk', $this->kode_mk)
            ->when($prodiUser, fn ($q) => $q->where(function ($sq) use ($prodiUser) {
                $sq->where('prodi', $prodiUser)
                    ->orWhere('prodi', '')
                    ->orWhereNull('prodi');
            }))
            ->first();

        if (! $mk_check) {
            $this->metadata = [
                'semester' => '-',
                'tahun_akademik' => '-',
                'mata_kuliah' => 'Mata Kuliah Tidak Ditemukan di Prodi Anda',
                'dosen_koordinator' => '-',
            ];
            $this->list_cpmk = collect();

            return;
        }

        if (! $this->hasInvalidPeriodParam) {
            $this->tahun_akademik = $this->normalizePeriodParam($this->tahun_akademik);
            $this->semester = $this->normalizePeriodParam($this->semester);
        }

        $info = $this->hasInvalidPeriodParam
            ? null
            : DB::table('penilaian_komponens')
                ->where('kode_mk', $this->kode_mk)
                ->whereExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('mahasiswas')
                        ->whereColumn('mahasiswas.nim', 'penilaian_komponens.nim')
                        ->where('mahasiswas.angkatan', $this->angkatan);
                })
                ->when($this->tahun_akademik !== null, fn ($q) => $q->where('tahun_akademik', $this->tahun_akademik))
                ->when($this->semester !== null, fn ($q) => $q->where('smt', $this->semester))
                ->orderByDesc('tahun_akademik')
                ->orderByDesc('id')
                ->first();

        $this->metadata = [
            'semester' => $info->smt ?? $info->semester ?? '-',
            'tahun_akademik' => $info->tahun_akademik ?? $info->thn_akademik ?? '-',
            'mata_kuliah' => $mk_check->nama_mk,
            'dosen_koordinator' => $info->dosen1 ?? '-',
            'dosen_anggota' => $info->dosen2 ?? '-',
            'dosen_anggota2' => $info->dosen3 ?? null,
        ];

        $this->loadListCpmk();

        $scope = $this->resolvePortofolioScope();
        $portofolio = $scope
            ? Portofolio::with('details')->where($scope)->first()
            : null;

        if ($portofolio) {
            $this->authorize('view', $portofolio);
        }

        $portofolioDetailMap = [];
        if ($portofolio) {
            $this->hasPortofolio = true;
            $this->link_rps = $portofolio->link_rps;
            $this->lik_jurnal_pengajaran = $portofolio->lik_jurnal_pengajaran;

            $this->status_kaprodi = $portofolio->status_kaprodi ?? 'Pending';
            $this->status_dekan = $portofolio->status_dekan ?? 'Pending';
            $this->catatan_kaprodi = $portofolio->catatan_kaprodi;
            $this->catatan_dekan = $portofolio->catatan_dekan;
            $this->verified_kaprodi_at = $portofolio->verified_kaprodi_at ? Carbon::parse($portofolio->verified_kaprodi_at)->locale('id')->translatedFormat('d M Y, H:i').' WIB' : null;
            $this->verified_dekan_at = $portofolio->verified_dekan_at ? Carbon::parse($portofolio->verified_dekan_at)->locale('id')->translatedFormat('d M Y, H:i').' WIB' : null;

            if (Schema::hasTable('portofolio_verifikasis')) {
                $this->verifikasi_histories = DB::table('portofolio_verifikasis')
                    ->where('kode_mk', $this->kode_mk)
                    ->where('angkatan', $this->angkatan)
                    ->orderBy('created_at', 'desc')
                    ->get()
                    ->toArray();
            }

            // Load Integrasi & Set Checkbox
            $this->integrasi_penelitian = $portofolio->integrasi_penelitian;
            $this->has_penelitian = ! empty($portofolio->integrasi_penelitian);

            $this->integrasi_pengabmas = $portofolio->integrasi_pengabmas;
            $this->has_pengabmas = ! empty($portofolio->integrasi_pengabmas);

            $this->link_presensi_kehadiran_mahasiswa = $portofolio->link_presensi_kehadiran_mahasiswa;
            $this->link_bahan_ajar = $portofolio->link_bahan_ajar;
            $this->link_analisis_soal = $portofolio->link_analisis_soal;
            $this->link_sampel_pekerjaan_mahasiswa = $portofolio->link_sampel_pekerjaan_mahasiswa;
            $this->link_nilai_panjang = $portofolio->link_nilai_panjang;

            foreach ($portofolio->details as $detail) {
                $portofolioDetailMap[$detail->kode_cpmk] = [
                    'refleksi' => $detail->refleksi_analisis,
                    'perbaikan' => $detail->program_perbaikan,
                ];
            }
        } else {
            $this->hasPortofolio = false;
            $this->status_kaprodi = 'Pending';
            $this->status_dekan = 'Pending';
            $this->catatan_kaprodi = null;
            $this->catatan_dekan = null;
            $this->verified_kaprodi_at = null;
            $this->verified_dekan_at = null;
            $this->verifikasi_histories = [];
            $this->resetPortofolioForm();
        }

        foreach ($this->list_cpmk as $c) {
            $this->cpmk_inputs[$c->kode_cpmk] = [
                'refleksi' => $portofolioDetailMap[$c->kode_cpmk]['refleksi'] ?? ($this->cpmk_inputs[$c->kode_cpmk]['refleksi'] ?? ''),
                'perbaikan' => $portofolioDetailMap[$c->kode_cpmk]['perbaikan'] ?? ($this->cpmk_inputs[$c->kode_cpmk]['perbaikan'] ?? ''),
            ];
        }
    }

    public function resetPortofolioForm(): void
    {
        $this->reset([
            'link_rps',
            'lik_jurnal_pengajaran',
            'integrasi_penelitian',
            'integrasi_pengabmas',
            'has_penelitian',
            'has_pengabmas',
            'link_presensi_kehadiran_mahasiswa',
            'link_bahan_ajar',
            'link_analisis_soal',
            'link_sampel_pekerjaan_mahasiswa',
            'link_nilai_panjang',
            'cpmk_inputs',
            'useDummyData',
        ]);
    }

    public function updatedUseDummyData(bool $value): void
    {
        if ($value) {
            $this->fillDummyPortofolio();
        } else {
            if ($this->hasPortofolio) {
                $this->loadData();
            } else {
                $this->resetPortofolioForm();
            }
            $this->useDummyData = false;
        }
    }

    public function fillDummyPortofolio(): void
    {
        if ($this->kode_mk) {
            $this->authorize('create', [
                Portofolio::class,
                (string) $this->kode_mk,
                $this->tahun_akademik,
                $this->semester,
                $this->kelas ?: null,
            ]);
        }

        if (! $this->list_cpmk || $this->list_cpmk->isEmpty()) {
            $this->loadListCpmk();
        }

        $kodeMk = $this->kode_mk ?? 'IK2105';
        $angkatan = $this->angkatan ?? date('Y');
        $namaMk = $this->metadata['mata_kuliah'] ?? 'Mata Kuliah';

        $this->link_rps = "https://drive.google.com/file/d/1RPS-{$kodeMk}-{$angkatan}-RPS-Kurikulum/view?usp=sharing";
        $this->lik_jurnal_pengajaran = "https://docs.google.com/spreadsheets/d/1JRN-{$kodeMk}-{$angkatan}-Jurnal-Realisasi-Pengajaran/edit?usp=sharing";
        $this->link_presensi_kehadiran_mahasiswa = "https://docs.google.com/spreadsheets/d/1PRS-{$kodeMk}-{$angkatan}-Presensi-Kehadiran-Mahasiswa/edit?usp=sharing";
        $this->link_bahan_ajar = "https://drive.google.com/drive/folders/1BHN-{$kodeMk}-{$angkatan}-Bahan-Ajar-Slide-Modul";
        $this->link_analisis_soal = "https://docs.google.com/spreadsheets/d/1ANL-{$kodeMk}-{$angkatan}-Analisis-Validasi-Reliabilitas-Soal/edit?usp=sharing";
        $this->link_sampel_pekerjaan_mahasiswa = "https://drive.google.com/drive/folders/1SMP-{$kodeMk}-{$angkatan}-Sampel-Tugas-Ujian-High-Medium-Low";
        $this->link_nilai_panjang = "https://docs.google.com/spreadsheets/d/1DPN-{$kodeMk}-{$angkatan}-DPNA-Nilai-Panjang/edit?usp=sharing";

        $this->has_penelitian = true;
        $this->integrasi_penelitian = "Penelitian Terapan: Implementasi Metode Inovatif dalam Pembelajaran {$kodeMk} ({$namaMk})";

        $this->has_pengabmas = true;
        $this->integrasi_pengabmas = "Pengabdian kepada Masyarakat: Sosialisasi dan Workshop Terkait Pembelajaran {$kodeMk} ({$namaMk})";

        // Hitung statistik aktual jika data mahasiswa tersedia
        $students = [];
        if ($this->kode_mk && $this->angkatan) {
            $students = Mahasiswa::where('angkatan', $this->angkatan)
                ->where('prodi', $this->prodi_login)
                ->when($this->kelas, fn ($q) => $q->where('kelas', $this->kelas))
                ->with(['penilaian' => function ($q) {
                    $q->where('kode_mk', $this->kode_mk);
                }])->get();
        }

        $cpmkIndex = 0;
        foreach ($this->list_cpmk as $c) {
            $kodeCpmk = $c->kode_cpmk;

            $totalMhs = count($students);
            $countTuntas = 0;
            $sumNilai = 0;
            $mhsUnachieved = [];

            $metodes = MetodePenilaian::where('kode_mk', $this->kode_mk)
                ->where('prodi', $this->prodi_login)
                ->where('kode_cpmk', $kodeCpmk)
                ->get();

            $map_kolom = [
                'kehadiran' => ['col' => 'kehadiran', 'label' => 'Presensi'],
                'tugas' => ['col' => 'tugas', 'label' => 'Tugas'],
                'quiz' => ['col' => 'kuiz', 'label' => 'Quiz'],
                'praktik' => ['col' => 'praktik', 'label' => 'Praktik'],
                'uts' => ['col' => 'uts', 'label' => 'UTS'],
                'uas' => ['col' => 'uas', 'label' => 'UAS'],
                'mbkm' => ['col' => 'nilai_mbkm', 'label' => 'MBKM'],
            ];

            if ($totalMhs > 0) {
                foreach ($students as $s) {
                    $nilaiCpmk = $this->hitungNilai($s, $kodeCpmk);
                    $sumNilai += $nilaiCpmk;
                    if ($nilaiCpmk >= 40) {
                        $countTuntas++;
                    }

                    $nilaiMhs = $s->penilaian->first();
                    $failedComps = [];

                    if ($nilaiMhs) {
                        foreach ($metodes as $m) {
                            foreach ($map_kolom as $k_metode => $colInfo) {
                                $bobot = (float) ($m->$k_metode ?? 0);
                                if ($bobot > 0) {
                                    $col = $colInfo['col'];
                                    $score = (float) ($nilaiMhs->$col ?? 0);
                                    if ($score < 40) {
                                        $failedComps[] = $colInfo['label'].' ('.number_format($score, 1).')';
                                    }
                                }
                            }
                        }
                    }

                    if ($nilaiCpmk < 40 || count($failedComps) > 0) {
                        $mhsUnachieved[] = [
                            'nama' => $s->nama,
                            'nim' => $s->nim,
                            'nilai_cpmk' => round($nilaiCpmk, 2),
                            'failed_components' => array_values(array_unique($failedComps)),
                        ];
                    }
                }
            }

            $rerata = $totalMhs > 0 ? ($sumNilai / $totalMhs) : 0;
            $persentase = $totalMhs > 0 ? (($countTuntas / $totalMhs) * 100) : 0;

            // Kriteria Kelulusan Indikator CPMK (Sesuai Standar Portofolio OBE):
            // 1. Rerata nilai kelas >= 70
            // 2. Persentase mahasiswa ketuntasan (>=40) >= 60%
            $isTercapai = ($totalMhs > 0)
                ? ($rerata >= 70 && $persentase >= 60)
                : ($cpmkIndex % 2 === 1);
            $cpmkIndex++;

            $kategoriCpmk = 'Tidak Tercapai';
            if ($rerata >= 80) {
                $kategoriCpmk = 'Tinggi';
            } elseif ($rerata >= 60) {
                $kategoriCpmk = 'Sedang';
            } elseif ($rerata >= 40) {
                $kategoriCpmk = 'Rendah';
            }

            if ($isTercapai) {
                if ($kategoriCpmk === 'Tinggi') {
                    $refleksi = "<p>Berdasarkan data ketercapaian pada <strong>{$kodeCpmk}</strong>, indikator pencapaian pembelajaran telah <strong>tercapai pada kategori Tinggi (rerata: ".number_format($rerata, 2).')</strong>. Mahasiswa mampu menguasai kompetensi dasar dan menyelesaikan instrumen penilaian dengan hasil sangat memuaskan. Suasana kelas terjalin secara aktif, komunikatif, dan responsif selama proses PBM.</p>';
                } elseif ($kategoriCpmk === 'Sedang') {
                    $refleksi = "<p>Berdasarkan data ketercapaian pada <strong>{$kodeCpmk}</strong>, indikator pencapaian pembelajaran telah <strong>tercapai pada kategori Sedang (rerata: ".number_format($rerata, 2).')</strong>. Mahasiswa cukup baik dalam menguasai kompetensi dasar dan menyelesaikan instrumen penilaian. Proses PBM berjalan dengan baik.</p>';
                } else {
                    $refleksi = "<p>Berdasarkan data ketercapaian pada <strong>{$kodeCpmk}</strong>, indikator pencapaian pembelajaran <strong>tercapai pada kategori Rendah (rerata: ".number_format($rerata, 2).')</strong>. Mahasiswa memenuhi ambang batas minimal ketuntasan, namun memerlukan penguatan pemahaman konsep dasar lebih lanjut.</p>';
                }
            } else {
                $refleksi = "<p>Berdasarkan evaluasi data ketercapaian pada <strong>{$kodeCpmk}</strong>, capaian indikator pembelajaran berada pada kategori <strong>{$kategoriCpmk} (rerata: ".number_format($rerata, 2).')</strong> dan belum mencapai target ideal yang diharapkan. Beberapa faktor utama yang diidentifikasi meliputi:</p><ul><li><strong>Partisipasi mahasiswa cenderung kurang aktif</strong> dalam diskusi interaktif dan pemahaman konsep dasar di kelas.</li><li><strong>Persiapan UTS kurang</strong>, terlihat dari rekapitulasi nilai evaluasi tengah semester yang masih berada di bawah ambang batas ketuntasan minimum.</li></ul>';
            }

            $perbaikanListHtml = '';
            if (count($mhsUnachieved) > 0) {
                $perbaikanListHtml .= '<p><strong>Daftar Mahasiswa &amp; Komponen Penilaian Tidak Tercapai (&lt; 40):</strong></p><ul>';
                foreach ($mhsUnachieved as $mUn) {
                    $compStr = count($mUn['failed_components']) > 0
                        ? implode(', ', $mUn['failed_components'])
                        : 'Nilai Rerata CPMK (< 40)';
                    $perbaikanListHtml .= "<li><strong>{$mUn['nama']} ({$mUn['nim']})</strong> &mdash; Nilai CPMK: <strong>{$mUn['nilai_cpmk']}</strong> (Tidak Tercapai) | Komponen Terkendala: <span style=\"color:#dc2626; font-weight:bold;\">{$compStr}</span></li>";
                }
                $perbaikanListHtml .= '</ul>';

                $perbaikan = '<p><strong>Rencana Perbaikan:</strong></p>'.$perbaikanListHtml.'<ol><li><strong>Program Remedi &amp; Asistensi Khusus:</strong> Memberikan bimbingan tatap muka tambahan dan remedi khusus untuk mahasiswa di atas pada komponen penilaian yang belum mencapai batas minimal (&lt; 40).</li><li><strong>Mengubah Strategi Pembelajaran:</strong> Mengintegrasikan metode <em>active learning</em> (Focus Group Discussion, studi kasus, dan <em>role playing</em>) untuk meningkatkan keaktifan dan partisipasi mahasiswa.</li><li><strong>Penguatan Persiapan Ujian:</strong> Mengadakan sesi <em>review</em> materi, asistensi/tutor sebaya, dan pembagian latihan soal/tryout pra-UTS untuk memantapkan pemahaman mahasiswa.</li><li><strong>Evaluasi &amp; Umpan Balik Berkala:</strong> Memberikan <em>feedback</em> lebih awal pada tugas mandiri serta membuka layanan konsultasi tambahan sebelum pelaksanaan UTS/UAS.</li></ol>';
            } else {
                if ($isTercapai) {
                    $perbaikan = '<p><strong>Rencana Perbaikan:</strong></p><p><em>Seluruh mahasiswa telah mencapai standar ketuntasan (Capaian &ge; 40). Tidak ada mahasiswa dengan nilai CPMK atau komponen penilaian yang Tidak Tercapai.</em></p><ol><li>Mempertahankan dan meningkatkan efektivitas metode pembelajaran interaktif yang telah berjalan.</li><li>Memberikan pengayaan materi dalam bentuk studi kasus industri/riset terkini untuk memperdalam kompetensi mahasiswa.</li><li>Memfasilitasi mahasiswa berprestasi untuk menjadi tutor sebaya (peer tutor) bagi rekan mahasiswa yang memerlukan pendampingan.</li></ol>';
                } else {
                    $perbaikan = '<p><strong>Rencana Perbaikan:</strong></p><ol><li><strong>Mengubah Strategi Pembelajaran:</strong> Mengintegrasikan metode <em>active learning</em> (Focus Group Discussion, studi kasus, dan <em>role playing</em>) untuk meningkatkan keaktifan dan partisipasi mahasiswa.</li><li><strong>Penguatan Persiapan Ujian:</strong> Mengadakan sesi <em>review</em> materi, asistensi/tutor sebaya, dan pembagian latihan soal/tryout pra-UTS untuk memantapkan pemahaman mahasiswa.</li><li><strong>Evaluasi &amp; Remidi Berkala:</strong> Memberikan <em>feedback</em> lebih awal pada tugas mandiri serta membuka layanan konsultasi tambahan sebelum pelaksanaan UTS/UAS.</li></ol>';
                }
            }

            $this->cpmk_inputs[$kodeCpmk] = [
                'refleksi' => $refleksi,
                'perbaikan' => $perbaikan,
            ];
        }
    }

    public function savePortofolio(): bool
    {
        // 0. Auto-fix URL scheme jika pengguna tidak mengetikkan http:// atau https://
        $urlFields = [
            'link_rps',
            'lik_jurnal_pengajaran',
            'link_presensi_kehadiran_mahasiswa',
            'link_bahan_ajar',
            'link_analisis_soal',
            'link_sampel_pekerjaan_mahasiswa',
            'link_nilai_panjang',
        ];

        foreach ($urlFields as $field) {
            $trimmed = trim((string) ($this->$field ?? ''));
            if ($trimmed === '') {
                $this->$field = null;
            } elseif (! preg_match('~^https?://~i', $trimmed)) {
                $this->$field = 'https://'.$trimmed;
            } else {
                $this->$field = $trimmed;
            }
        }

        // 1. Validasi (tautan dokumen pendukung bersifat opsional; bila diisi wajib URL valid)
        $this->validate([
            'link_rps' => 'nullable|url',
            'lik_jurnal_pengajaran' => 'nullable|url',
            'link_presensi_kehadiran_mahasiswa' => 'nullable|url',
            'link_bahan_ajar' => 'nullable|url',
            'link_analisis_soal' => 'nullable|url',
            'link_sampel_pekerjaan_mahasiswa' => 'nullable|url',
            'link_nilai_panjang' => 'nullable|url',

            'integrasi_penelitian' => $this->has_penelitian ? 'required|min:5' : 'nullable',
            'integrasi_pengabmas' => $this->has_pengabmas ? 'required|min:5' : 'nullable',

            'cpmk_inputs.*.refleksi' => 'required|min:5',
            'cpmk_inputs.*.perbaikan' => 'required|min:5',
        ], [
            'link_rps.required' => 'Link RPS wajib diisi.',
            'link_rps.url' => 'Link RPS harus berupa URL valid (contoh: https://...).',
            'lik_jurnal_pengajaran.required' => 'Link Jurnal Pengajaran wajib diisi.',
            'lik_jurnal_pengajaran.url' => 'Link Jurnal Pengajaran harus berupa URL valid (contoh: https://...).',
            'link_presensi_kehadiran_mahasiswa.required' => 'Link Presensi Mahasiswa wajib diisi.',
            'link_presensi_kehadiran_mahasiswa.url' => 'Link Presensi Mahasiswa harus berupa URL valid (contoh: https://...).',
            'link_bahan_ajar.required' => 'Link Bahan Ajar wajib diisi.',
            'link_bahan_ajar.url' => 'Link Bahan Ajar harus berupa URL valid (contoh: https://...).',
            'link_analisis_soal.required' => 'Link Analisis Soal wajib diisi.',
            'link_analisis_soal.url' => 'Link Analisis Soal harus berupa URL valid (contoh: https://...).',
            'link_sampel_pekerjaan_mahasiswa.required' => 'Link Sampel Pekerjaan Mahasiswa wajib diisi.',
            'link_sampel_pekerjaan_mahasiswa.url' => 'Link Sampel Pekerjaan Mahasiswa harus berupa URL valid (contoh: https://...).',
            'link_nilai_panjang.required' => 'Link Nilai Panjang wajib diisi.',
            'link_nilai_panjang.url' => 'Link Nilai Panjang harus berupa URL valid (contoh: https://...).',
            'cpmk_inputs.*.refleksi.required' => 'Refleksi & Analisis harus diisi.',
            'cpmk_inputs.*.refleksi.min' => 'Refleksi & Analisis minimal 5 karakter.',
            'cpmk_inputs.*.perbaikan.required' => 'Rencana Perbaikan harus diisi.',
            'cpmk_inputs.*.perbaikan.min' => 'Rencana Perbaikan minimal 5 karakter.',
            'integrasi_penelitian.required' => 'Judul penelitian integrasi harus diisi jika dicentang.',
            'integrasi_pengabmas.required' => 'Judul pengabmas integrasi harus diisi jika dicentang.',
        ]);

        // 2. Pastikan prodi terisi (Fallback ke profil user jika kosong)
        if (! $this->prodi_login) {
            $this->prodi_login = Auth::user()->profil->prodi ?? null;
        }

        if ($this->kode_mk) {
            $this->authorize('viewCourse', [
                Portofolio::class,
                (string) $this->kode_mk,
                $this->tahun_akademik,
                $this->semester,
                $this->kelas ?: null,
            ]);
        }

        try {
            // 3. Simpan Portofolio Utama
            $scope = $this->portofolioScope();
            $existingPortofolio = Portofolio::where($scope)->first();
            if ($existingPortofolio) {
                $this->authorize('update', $existingPortofolio);
            } else {
                $this->authorize('create', [
                    Portofolio::class,
                    (string) $scope['kode_mk'],
                    $scope['tahun_akademik'],
                    $scope['semester'],
                    $scope['kelas'],
                ]);
            }

            $portofolio = Portofolio::updateOrCreate(
                $scope,
                [
                    'prodi' => $this->prodi_login,
                    'link_rps' => $this->link_rps,
                    'lik_jurnal_pengajaran' => $this->lik_jurnal_pengajaran,
                    'integrasi_penelitian' => $this->has_penelitian ? $this->integrasi_penelitian : null,
                    'integrasi_pengabmas' => $this->has_pengabmas ? $this->integrasi_pengabmas : null,
                    'link_presensi_kehadiran_mahasiswa' => $this->link_presensi_kehadiran_mahasiswa,
                    'link_bahan_ajar' => $this->link_bahan_ajar,
                    'link_analisis_soal' => $this->link_analisis_soal,
                    'link_sampel_pekerjaan_mahasiswa' => $this->link_sampel_pekerjaan_mahasiswa,
                    'link_nilai_panjang' => $this->link_nilai_panjang,
                ]
            );

            // 4. Simpan Detail
            if (! empty($this->cpmk_inputs)) {
                foreach ($this->cpmk_inputs as $kode_cpmk => $input) {
                    PortofolioDetail::updateOrCreate(
                        [
                            'portofolio_id' => $portofolio->id,
                            'kode_cpmk' => $kode_cpmk,
                        ],
                        [
                            'refleksi_analisis' => $input['refleksi'] ?? '',
                            'program_perbaikan' => $input['perbaikan'] ?? '',
                        ]
                    );
                }
            }

            $this->confirmingPortofolio = false;

            if (method_exists($this, 'loadData')) {
                $this->loadData();
            }

            session()->flash('message', 'Portofolio Berhasil Disimpan.');

            return true;

        } catch (AuthorizationException $e) {
            throw $e;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            session()->flash('error', 'Gagal menyimpan portofolio: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Kunci unik portofolio (sama dengan portofolios_scope_unique); null bila periode akademik tidak valid.
     *
     * @return array{kode_mk: mixed, angkatan: mixed, tahun_akademik: string, semester: string, kelas: string}|null
     */
    protected function resolvePortofolioScope(): ?array
    {
        $tahun = trim((string) ($this->metadata['tahun_akademik'] ?? ''));
        $semester = trim((string) ($this->metadata['semester'] ?? ''));

        if ($tahun === '' || $tahun === '-' || $semester === '' || $semester === '-') {
            return null;
        }

        return [
            'kode_mk' => $this->kode_mk,
            'angkatan' => $this->angkatan,
            'tahun_akademik' => $tahun,
            'semester' => $semester,
            'kelas' => $this->kelas ?: 'REG',
        ];
    }

    /**
     * @return array{kode_mk: mixed, angkatan: mixed, tahun_akademik: string, semester: string, kelas: string}
     *
     * @throws ValidationException
     */
    protected function portofolioScope(): array
    {
        $scope = $this->resolvePortofolioScope();

        if ($scope === null) {
            throw ValidationException::withMessages([
                'metadata' => 'Tahun akademik dan semester belum tersedia untuk mata kuliah ini. Portofolio tidak dapat disimpan sebelum data penilaian periode tersebut ada.',
            ]);
        }

        return $scope;
    }

    public function submitPortofolioRevision(): void
    {
        $this->authorize('create', [
            Portofolio::class,
            (string) ($this->kode_mk ?? ''),
            $this->tahun_akademik,
            $this->semester,
            $this->kelas ?: null,
        ]);

        $scope = $this->portofolioScope();

        if (! $this->savePortofolio()) {
            return;
        }

        $portofolio = Portofolio::where($scope)->first();

        if ($portofolio) {
            $portofolio->markAsRevised(Auth::user()->name ?? Auth::user()->profil?->nama);
            $this->status_kaprodi = $portofolio->status_kaprodi;
            $this->status_dekan = $portofolio->status_dekan;

            if (method_exists($this, 'loadData')) {
                $this->loadData();
            }

            session()->flash('message', '⚡ Portofolio berhasil ditandai selesai & diajukan ulang ke Kaprodi/Dekan untuk diperiksa.');
        }
    }

    // --- Helper Penilaian ---
    public function getKetercapaian($total)
    {
        if ($total >= 80) {
            return ['label' => 'Tinggi', 'color' => 'text-green-600 font-bold'];
        }
        if ($total >= 60) {
            return ['label' => 'Sedang', 'color' => 'text-emerald-500 font-bold'];
        }
        if ($total >= 40) {
            return ['label' => 'Rendah', 'color' => 'text-yellow-600 font-bold'];
        }

        return ['label' => 'Tidak Tercapai', 'color' => 'text-red-600 font-bold'];
    }

    public function hitungNilaiSub($student, $m)
    {
        $nilai_mhs = $student->penilaian->first();
        if (! $nilai_mhs || ! $m) {
            return 0;
        }

        $akumulasi = 0;
        $total_bobot = 0;

        $map_kolom = [
            'kehadiran' => 'kehadiran',
            'tugas' => 'tugas',
            'quiz' => 'kuiz',
            'praktik' => 'praktik',
            'uts' => 'uts',
            'uas' => 'uas',
            'mbkm' => 'nilai_mbkm',
        ];

        foreach ($map_kolom as $k_metode => $k_penilaian) {
            $bobot = (float) ($m->$k_metode ?? 0);
            if ($bobot > 0) {
                $nilai_mentah = (float) ($nilai_mhs->$k_penilaian ?? 0);
                $akumulasi += ($nilai_mentah * ($bobot / 100));
                $total_bobot += ($bobot / 100);
            }
        }

        return $total_bobot > 0 ? round($akumulasi / $total_bobot, 2) : 0;
    }

    public function hitungNilai($student, $kode_cpmk)
    {
        $metodes = MetodePenilaian::where('kode_mk', $this->kode_mk)
            ->where('prodi', $this->prodi_login)
            ->where('kode_cpmk', $kode_cpmk)
            ->get();

        $nilai_mhs = $student->penilaian->first();

        if (! $nilai_mhs || $metodes->isEmpty()) {
            return 0;
        }

        $akumulasi_nilai_bobot = 0;
        $total_bobot_kontribusi = 0;

        $map_kolom = [
            'kehadiran' => 'kehadiran',
            'tugas' => 'tugas',
            'quiz' => 'kuiz',
            'praktik' => 'praktik',
            'uts' => 'uts',
            'uas' => 'uas',
            'mbkm' => 'nilai_mbkm',
        ];

        foreach ($metodes as $m) {
            foreach ($map_kolom as $kolom_metode => $kolom_penilaian) {
                $bobot_senilai = (float) ($m->$kolom_metode ?? 0);
                if ($bobot_senilai > 0) {
                    $nilai_mentah = (float) ($nilai_mhs->$kolom_penilaian ?? 0);
                    $akumulasi_nilai_bobot += ($nilai_mentah * ($bobot_senilai / 100));
                    $total_bobot_kontribusi += ($bobot_senilai / 100);
                }
            }
        }

        return $total_bobot_kontribusi > 0
            ? round($akumulasi_nilai_bobot / $total_bobot_kontribusi, 2)
            : 0;
    }

    public function render()
    {
        if (! $this->prodi_login) {
            $this->prodi_login = Auth::user()->profil->prodi ?? null;
        }

        if ($this->kode_mk) {
            $this->authorize('viewCourse', [
                Portofolio::class,
                (string) $this->kode_mk,
                $this->tahun_akademik,
                $this->semester,
                $this->kelas ?: null,
            ]);
        }

        if ($this->kode_mk && $this->angkatan) {
            if (! $this->list_cpmk || $this->list_cpmk->isEmpty()) {
                $this->loadListCpmk();
            }
        }

        $students = [];
        $stats = [];
        $all_metodes = [];

        if ($this->kode_mk && $this->angkatan) {
            $students = Mahasiswa::where('angkatan', $this->angkatan)
                ->where('prodi', $this->prodi_login)
                ->when($this->kelas, fn ($q) => $q->where('kelas', $this->kelas))
                ->with(['penilaian' => function ($q) {
                    $q->where('kode_mk', $this->kode_mk);
                }])->get();

            $all_metodes = MetodePenilaian::where('kode_mk', $this->kode_mk)
                ->where('prodi', $this->prodi_login)
                ->orderBy('kode_cpmk', 'asc')
                ->get();

            foreach ($this->list_cpmk as $c) {
                $stats[$c->kode_cpmk] = ['Tinggi' => 0, 'Sedang' => 0, 'Rendah' => 0, 'Tidak Tercapai' => 0, 'Total' => 0];
            }

            foreach ($students as $s) {
                foreach ($this->list_cpmk as $c) {
                    $nilaiCpmk = $this->hitungNilai($s, $c->kode_cpmk);
                    $status = $this->getKetercapaian($nilaiCpmk);
                    $stats[$c->kode_cpmk][$status['label']]++;
                    $stats[$c->kode_cpmk]['Total']++;
                }
            }
        }

        return view('livewire.evaluasi-cpmk-manager', [
            'students' => $students,
            'stats' => $stats,
            'all_metodes' => $all_metodes,
            'daftar_mk' => MataKuliah::visibleFor(Auth::user())->where('prodi', $this->prodi_login)->get(),
            'daftar_angkatan' => Mahasiswa::where('prodi', $this->prodi_login)
                ->select('angkatan')->distinct()->orderBy('angkatan', 'desc')->pluck('angkatan'),
        ]);
    }
}
