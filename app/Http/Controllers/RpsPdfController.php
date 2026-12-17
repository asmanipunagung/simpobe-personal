<?php

namespace App\Http\Controllers;

use App\Models\BkMk;
use App\Models\Cpl;
use App\Models\CplMk;
use App\Models\Cpmk;
use App\Models\Fakultas;
use App\Models\Mahasiswa;
use App\Models\MetodePenilaian;
use App\Models\PemetaanMkCplCpmk;
use App\Models\Prodi;
use App\Models\RelasiCapaian;
use App\Models\Rps;
use App\Models\SiteSetting;
use App\Models\SubCpmk;
use App\Models\User;
use App\Models\VisiMisi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

class RpsPdfController extends Controller
{
    public function generate($id)
    {
        $data = $this->fetchRpsData($id);

        // PDF setup with dompdf options
        $pdf = Pdf::loadView('pdf.rps-pdf', $data + ['isDocx' => false]);

        // Enable external resources for images (like logo) and PHP scripting for page headers/footers
        $pdf->setOption([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
            'isPhpEnabled' => true,
        ]);
        $pdf->setPaper('A4', 'landscape');

        return $pdf->stream('RPS_'.$data['rps']->kode_mk.'.pdf');
    }

    public function generateManual($id)
    {
        $data = $this->fetchRpsData($id);

        return view('pdf.rps-pdf', $data + ['isDocx' => false, 'isManual' => true]);
    }

    private function fetchRpsData($id): array
    {
        $rps = Rps::with([
            'mataKuliah',
            'koordinator.profil',
            'pengampu.profil',
            'details',
            'details.pengampu.profil',
            'tugas',
            'ujian.pembuat.profil',
        ])->findOrFail($id);

        $this->authorize('view', $rps);

        $kurikulumId = $rps->mataKuliah?->kurikulum_id;
        $prodi = Prodi::current();
        $prodiName = $prodi?->nama_prodi ?? 'S1 Informatika';
        $prodiKode = $prodi?->kode_prodi ?? 'INF-S1';

        $cplConstraint = function ($q) use ($kurikulumId, $prodiName, $prodiKode) {
            $q->when($kurikulumId, fn ($k) => $k->where('kurikulum_id', $kurikulumId))
                ->when($prodiName, function ($p) use ($prodiName, $prodiKode) {
                    $p->where(function ($subP) use ($prodiName, $prodiKode) {
                        $subP->where('prodi', $prodiName);
                        if ($prodiKode) {
                            $subP->orWhere('prodi', $prodiKode);
                        }
                    });
                });
        };

        $cpmkConstraint = function ($q) use ($kurikulumId, $prodiName, $prodiKode) {
            $q->when($kurikulumId, fn ($k) => $k->where('kurikulum_id', $kurikulumId))
                ->when($prodiName, function ($p) use ($prodiName, $prodiKode) {
                    $p->where(function ($subP) use ($prodiName, $prodiKode) {
                        $subP->where('prodi', $prodiName);
                        if ($prodiKode) {
                            $subP->orWhere('prodi', $prodiKode);
                        }
                    });
                });
        };

        $subCpmkConstraint = function ($q) use ($kurikulumId, $prodiName, $prodiKode) {
            $q->when($kurikulumId, fn ($k) => $k->where('kurikulum_id', $kurikulumId))
                ->when($prodiName, function ($p) use ($prodiName, $prodiKode) {
                    $p->where(function ($subQ) use ($prodiName, $prodiKode) {
                        $subQ->where('prodi', $prodiName);
                        if ($prodiKode) {
                            $subQ->orWhere('prodi', $prodiKode);
                        }
                    });
                });
        };

        $rps->load([
            'details.subCpmkModel' => $subCpmkConstraint,
        ]);

        $siteSetting = SiteSetting::get();

        $visiUniv = VisiMisi::where('tipe', 'Universitas')->first();
        $fakultasId = $prodi?->fakultas_id ?? Fakultas::current()?->id;
        $visiFakultas = VisiMisi::where('tipe', 'Fakultas')
            ->when($fakultasId, fn ($q) => $q->where('fakultas_id', $fakultasId))
            ->first();
        $visiProdi = VisiMisi::where('tipe', 'Prodi')->first();

        $relasiCapaian = RelasiCapaian::with([
            'cpl' => $cplConstraint,
            'cpmk' => $cpmkConstraint,
            'subCpmk' => $subCpmkConstraint,
        ])
            ->where('kode_mk', $rps->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->when($prodiName, function ($q) use ($prodiName, $prodiKode) {
                $q->where(function ($subQ) use ($prodiName, $prodiKode) {
                    $subQ->where('prodi', $prodiName);
                    if ($prodiKode) {
                        $subQ->orWhere('prodi', $prodiKode);
                    }
                });
            })
            ->get();

        $metodePenilaian = MetodePenilaian::with([
            'cpmk' => $cpmkConstraint,
            'subCpmk' => $subCpmkConstraint,
        ])
            ->where('kode_mk', $rps->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->when($prodiName, function ($q) use ($prodiName, $prodiKode) {
                $q->where(function ($subQ) use ($prodiName, $prodiKode) {
                    $subQ->where('prodi', $prodiName);
                    if ($prodiKode) {
                        $subQ->orWhere('prodi', $prodiKode);
                    }
                });
            })
            ->get();

        // Fetch Verifikator (Kaprodi or Dekan if coordinator is Kaprodi)
        $verifikatorInfo = $rps->getVerifikatorInfo();
        $kaprodiName = $verifikatorInfo['name'];
        $kaprodiNidn = $verifikatorInfo['nidn'];
        $verifierTitle = $verifikatorInfo['title'];

        // Approval log date
        $approvalLog = $rps->reviewLogs()->where('status', 'Disetujui')->latest()->first();
        $tglPengesahan = $approvalLog ? $approvalLog->created_at->translatedFormat('d F Y') : date('d F Y');

        $tglDibuat = $rps->created_at ? $rps->created_at->translatedFormat('d F Y') : date('d F Y');

        $kurikulumId = $rps->mataKuliah?->kurikulum_id;

        // A.1 Cover
        $cover = true;

        // A.2 Visi & Misi Univ
        $visiMisiUniv = VisiMisi::where('tipe', 'Universitas')
            ->whereNotNull('visi')->where('visi', '!=', '')
            ->exists();

        // A.3 Visi & Misi Fak
        $visiMisiFak = VisiMisi::where('tipe', 'Fakultas')
            ->when($fakultasId, fn ($q) => $q->where('fakultas_id', $fakultasId))
            ->whereNotNull('visi')->where('visi', '!=', '')
            ->exists();

        // A.4 Visi & Misi Prodi
        $visiMisiProdi = VisiMisi::where('tipe', 'Prodi')
            ->whereNotNull('visi')->where('visi', '!=', '')
            ->exists();

        // A.5 Identitas Mata Kuliah
        $identitasMk = false;
        if ($rps->mataKuliah) {
            $identitasMk = ! empty($rps->mataKuliah->kode_mk) && ! empty($rps->mataKuliah->nama_mk) && $rps->mataKuliah->sks > 0 && $rps->mataKuliah->smt > 0;
        }

        // A.6 Pengesahan (will be set below)
        $pengesahan = false;

        // A.7.a CPL
        $cpl = CplMk::where('kode_mk', $rps->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->exists();

        // A.7.b CPMK
        $cpmk = PemetaanMkCplCpmk::where('kode_mk', $rps->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->exists()
            || RelasiCapaian::where('kode_mk', $rps->kode_mk)
                ->whereNotNull('kode_cpmk')->where('kode_cpmk', '!=', '')
                ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                ->exists()
            || MetodePenilaian::where('kode_mk', $rps->kode_mk)
                ->whereNotNull('kode_cpmk')->where('kode_cpmk', '!=', '')
                ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                ->exists();

        // A.7.c Sub-CPMK
        $subCpmk = RelasiCapaian::where('kode_mk', $rps->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->exists();

        // A.7.d Korelasi CPMK terhadap CPL
        $korelasi = PemetaanMkCplCpmk::where('kode_mk', $rps->kode_mk)
            ->whereNotNull('kode_cpl')->where('kode_cpl', '!=', '')
            ->whereNotNull('kode_cpmk')->where('kode_cpmk', '!=', '')
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->exists()
            || RelasiCapaian::where('kode_mk', $rps->kode_mk)
                ->whereNotNull('kode_cpl')->where('kode_cpl', '!=', '')
                ->whereNotNull('kode_cpmk')->where('kode_cpmk', '!=', '')
                ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                ->exists();

        // A.8 Penilaian
        $penilaian = MetodePenilaian::where('kode_mk', $rps->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->exists();

        // A.9 Deskripsi Mata Kuliah
        $deskripsi = ! empty($rps->deskripsi) || ! empty($rps->mataKuliah?->deskripsi);

        // A.10 Uraian Bahan Kajian
        $hasBahanKajianArray = is_array($rps->bahan_kajian) && count(array_filter($rps->bahan_kajian, fn ($bk) => ! empty(trim(strip_tags((string) $bk))))) > 0;
        $hasDetailsMaterials = $rps->details()->whereNotNull('pustaka')->where('pustaka', '!=', '')->exists();
        $hasBkMk = BkMk::where('kode_mk', $rps->kode_mk)->exists();

        $bahanKajian = $hasBahanKajianArray || $hasDetailsMaterials || $hasBkMk;

        // A.11 Pustaka
        $pustaka = is_array($rps->pustaka) && count($rps->pustaka) > 0;

        // A.12 Daftar Dosen Pengampu
        $dosen = $rps->pengampu()->exists();

        // A.13 Rancangan Pembelajaran Semester
        $rancangan = $rps->details()->exists();

        // A.14 Rancangan Tugas
        $tugas = $rps->tugas()->exists();

        // A.15 Rancangan Soal Ujian
        $ujian = $rps->ujian()->exists();

        $isOthersComplete = $cover && $visiMisiUniv && $visiMisiFak && $visiMisiProdi && $identitasMk
            && $cpl && $cpmk && $subCpmk && $korelasi && $penilaian && $deskripsi
            && $bahanKajian && $pustaka && $dosen && $rancangan && $tugas && $ujian && (bool) $rps->distribusi_scalsa;

        $pengesahan = $isOthersComplete || (bool) $rps->konfirmasi_kaprodi;

        $details = [
            'cover' => $cover,
            'visiMisiUniv' => $visiMisiUniv,
            'visiMisiFak' => $visiMisiFak,
            'visiMisiProdi' => $visiMisiProdi,
            'identitasMk' => $identitasMk,
            'pengesahan' => $pengesahan,
            'cpl' => $cpl,
            'cpmk' => $cpmk,
            'subCpmk' => $subCpmk,
            'korelasi' => $korelasi,
            'penilaian' => $penilaian,
            'deskripsi' => $deskripsi,
            'bahanKajian' => $bahanKajian,
            'pustaka' => $pustaka,
            'dosen' => $dosen,
            'rancangan' => $rancangan,
            'tugas' => $tugas,
            'ujian' => $ujian,
        ];

        return compact(
            'rps',
            'prodi',
            'siteSetting',
            'visiUniv',
            'visiFakultas',
            'visiProdi',
            'relasiCapaian',
            'metodePenilaian',
            'kaprodiName',
            'kaprodiNidn',
            'verifierTitle',
            'tglPengesahan',
            'tglDibuat',
            'details'
        );
    }

    public function downloadOriginalDocx($id)
    {
        $rps = Rps::findOrFail($id);
        $this->authorize('view', $rps);

        if (empty($rps->docx_path) || ! Storage::disk('local')->exists($rps->docx_path)) {
            abort(404, 'Lampiran berkas RPS (.docx) asli tidak ditemukan.');
        }

        $downloadName = $rps->docx_original_name ?: ('RPS_'.$rps->kode_mk.'.docx');

        return Storage::disk('local')->download($rps->docx_path, $downloadName);
    }

    public function generateDocx($id)
    {
        $rps = Rps::with([
            'mataKuliah',
            'koordinator.profil',
            'pengampu.profil',
            'details',
            'details.pengampu.profil',
            'tugas',
            'ujian.pembuat.profil',
        ])->findOrFail($id);

        $this->authorize('view', $rps);

        $kurikulumId = $rps->mataKuliah?->kurikulum_id;
        $prodi = Prodi::current();
        $prodiName = $prodi?->nama_prodi ?? 'S1 Informatika';
        $prodiKode = $prodi?->kode_prodi ?? 'INF-S1';

        $cplConstraint = function ($q) use ($kurikulumId, $prodiName, $prodiKode) {
            $q->when($kurikulumId, fn ($k) => $k->where('kurikulum_id', $kurikulumId))
                ->when($prodiName, function ($p) use ($prodiName, $prodiKode) {
                    $p->where(function ($subP) use ($prodiName, $prodiKode) {
                        $subP->where('prodi', $prodiName);
                        if ($prodiKode) {
                            $subP->orWhere('prodi', $prodiKode);
                        }
                    });
                });
        };

        $cpmkConstraint = function ($q) use ($kurikulumId, $prodiName, $prodiKode) {
            $q->when($kurikulumId, fn ($k) => $k->where('kurikulum_id', $kurikulumId))
                ->when($prodiName, function ($p) use ($prodiName, $prodiKode) {
                    $p->where(function ($subP) use ($prodiName, $prodiKode) {
                        $subP->where('prodi', $prodiName);
                        if ($prodiKode) {
                            $subP->orWhere('prodi', $prodiKode);
                        }
                    });
                });
        };

        $subCpmkConstraint = function ($q) use ($kurikulumId, $prodiName, $prodiKode) {
            $q->when($kurikulumId, fn ($k) => $k->where('kurikulum_id', $kurikulumId))
                ->when($prodiName, function ($p) use ($prodiName, $prodiKode) {
                    $p->where(function ($subQ) use ($prodiName, $prodiKode) {
                        $subQ->where('prodi', $prodiName);
                        if ($prodiKode) {
                            $subQ->orWhere('prodi', $prodiKode);
                        }
                    });
                });
        };

        $rps->load([
            'details.subCpmkModel' => $subCpmkConstraint,
        ]);

        $siteSetting = SiteSetting::get();

        $visiUniv = VisiMisi::where('tipe', 'Universitas')->first();
        $fakultasId = $prodi?->fakultas_id ?? Fakultas::current()?->id;
        $visiFakultas = VisiMisi::where('tipe', 'Fakultas')
            ->when($fakultasId, fn ($q) => $q->where('fakultas_id', $fakultasId))
            ->first();
        $visiProdi = VisiMisi::where('tipe', 'Prodi')->first();

        $relasiCapaian = RelasiCapaian::with([
            'cpl' => $cplConstraint,
            'cpmk' => $cpmkConstraint,
            'subCpmk' => $subCpmkConstraint,
        ])
            ->where('kode_mk', $rps->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->when($prodiName, function ($q) use ($prodiName, $prodiKode) {
                $q->where(function ($subQ) use ($prodiName, $prodiKode) {
                    $subQ->where('prodi', $prodiName);
                    if ($prodiKode) {
                        $subQ->orWhere('prodi', $prodiKode);
                    }
                });
            })
            ->get();

        $metodePenilaian = MetodePenilaian::with([
            'cpmk' => $cpmkConstraint,
            'subCpmk' => $subCpmkConstraint,
        ])
            ->where('kode_mk', $rps->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->when($prodiName, function ($q) use ($prodiName, $prodiKode) {
                $q->where(function ($subQ) use ($prodiName, $prodiKode) {
                    $subQ->where('prodi', $prodiName);
                    if ($prodiKode) {
                        $subQ->orWhere('prodi', $prodiKode);
                    }
                });
            })
            ->get();

        $kaprodiUser = User::where('role', 'Kaprodi')
            ->whereHas('profil', function ($query) use ($prodiName, $prodiKode) {
                $query->where('prodi', $prodiName)
                    ->orWhere('prodi', $prodiKode);
            })->first()
            ?? User::where('role', 'Kaprodi')->first();

        $kaprodiName = $kaprodiUser ? trim(($kaprodiUser->profil?->gelar_depan ? $kaprodiUser->profil->gelar_depan.' ' : '').$kaprodiUser->name.($kaprodiUser->profil?->gelar_belakang ? ', '.$kaprodiUser->profil->gelar_belakang : '')) : null;
        $kaprodiNidn = $kaprodiUser?->profil?->nidn;

        // Approval log date
        $approvalLog = $rps->reviewLogs()->where('status', 'Disetujui')->latest()->first();
        $tglPengesahan = $approvalLog ? $approvalLog->created_at->translatedFormat('d F Y') : date('d F Y');
        $tglDibuat = $rps->created_at ? $rps->created_at->translatedFormat('d F Y') : date('d F Y');

        $kurikulumId = $rps->mataKuliah?->kurikulum_id;
        $cover = true;
        $visiMisiUniv = VisiMisi::where('tipe', 'Universitas')
            ->whereNotNull('visi')->where('visi', '!=', '')
            ->exists();
        $visiMisiFak = VisiMisi::where('tipe', 'Fakultas')
            ->when($fakultasId, fn ($q) => $q->where('fakultas_id', $fakultasId))
            ->whereNotNull('visi')->where('visi', '!=', '')
            ->exists();
        $visiMisiProdi = VisiMisi::where('tipe', 'Prodi')
            ->whereNotNull('visi')->where('visi', '!=', '')
            ->exists();
        $identitasMk = false;
        if ($rps->mataKuliah) {
            $identitasMk = ! empty($rps->mataKuliah->kode_mk) && ! empty($rps->mataKuliah->nama_mk) && $rps->mataKuliah->sks > 0 && $rps->mataKuliah->smt > 0;
        }
        $cpl = CplMk::where('kode_mk', $rps->kode_mk)->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))->exists();
        $cpmk = PemetaanMkCplCpmk::where('kode_mk', $rps->kode_mk)->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))->exists()
            || RelasiCapaian::where('kode_mk', $rps->kode_mk)->whereNotNull('kode_cpmk')->where('kode_cpmk', '!=', '')->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))->exists()
            || MetodePenilaian::where('kode_mk', $rps->kode_mk)->whereNotNull('kode_cpmk')->where('kode_cpmk', '!=', '')->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))->exists();
        $subCpmk = RelasiCapaian::where('kode_mk', $rps->kode_mk)->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))->exists();
        $korelasi = PemetaanMkCplCpmk::where('kode_mk', $rps->kode_mk)->whereNotNull('kode_cpl')->where('kode_cpl', '!=', '')->whereNotNull('kode_cpmk')->where('kode_cpmk', '!=', '')->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))->exists()
            || RelasiCapaian::where('kode_mk', $rps->kode_mk)->whereNotNull('kode_cpl')->where('kode_cpl', '!=', '')->whereNotNull('kode_cpmk')->where('kode_cpmk', '!=', '')->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))->exists();
        $penilaian = MetodePenilaian::where('kode_mk', $rps->kode_mk)->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))->exists();
        $deskripsi = ! empty($rps->deskripsi) || ! empty($rps->mataKuliah?->deskripsi);
        $hasBahanKajianArray = is_array($rps->bahan_kajian) && count(array_filter($rps->bahan_kajian, fn ($bk) => ! empty(trim(strip_tags((string) $bk))))) > 0;
        $hasDetailsMaterials = $rps->details()->whereNotNull('pustaka')->where('pustaka', '!=', '')->exists();
        $hasBkMk = BkMk::where('kode_mk', $rps->kode_mk)->exists();
        $bahanKajian = $hasBahanKajianArray || $hasDetailsMaterials || $hasBkMk;
        $pustaka = is_array($rps->pustaka) && count($rps->pustaka) > 0;
        $dosen = $rps->pengampu()->exists();
        $rancangan = $rps->details()->exists();
        $tugas = $rps->tugas()->exists();
        $ujian = $rps->ujian()->exists();

        $isOthersComplete = $cover && $visiMisiUniv && $visiMisiFak && $visiMisiProdi && $identitasMk && $cpl && $cpmk && $subCpmk && $korelasi && $penilaian && $deskripsi && $bahanKajian && $pustaka && $dosen && $rancangan && $tugas && $ujian && (bool) $rps->distribusi_scalsa;
        $pengesahan = $isOthersComplete || (bool) $rps->konfirmasi_kaprodi;

        $details = [
            'cover' => $cover,
            'visiMisiUniv' => $visiMisiUniv,
            'visiMisiFak' => $visiMisiFak,
            'visiMisiProdi' => $visiMisiProdi,
            'identitasMk' => $identitasMk,
            'pengesahan' => $pengesahan,
            'cpl' => $cpl,
            'cpmk' => $cpmk,
            'subCpmk' => $subCpmk,
            'korelasi' => $korelasi,
            'penilaian' => $penilaian,
            'deskripsi' => $deskripsi,
            'bahanKajian' => $bahanKajian,
            'pustaka' => $pustaka,
            'dosen' => $dosen,
            'rancangan' => $rancangan,
            'tugas' => $tugas,
            'ujian' => $ujian,
        ];

        // Render HTML view
        $html = view('pdf.rps-pdf', compact(
            'rps',
            'prodi',
            'siteSetting',
            'visiUniv',
            'visiFakultas',
            'visiProdi',
            'relasiCapaian',
            'metodePenilaian',
            'kaprodiName',
            'kaprodiNidn',
            'tglPengesahan',
            'tglDibuat',
            'details'
        ) + ['isDocx' => true])->render();

        $filename = 'RPS_'.$rps->kode_mk.'.doc';

        return response($html)
            ->header('Content-Type', 'application/vnd.ms-word')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"')
            ->header('Cache-Control', 'max-age=0');
    }

    public function generateMbz($id)
    {
        $rps = Rps::with([
            'mataKuliah',
            'details' => function ($q) {
                $q->with(['subCpmkModel', 'pengampu'])->orderBy('minggu')->orderBy('pertemuan');
            },
            'koordinator.profil',
            'pengampu.profil',
        ])->findOrFail($id);

        $this->authorize('view', $rps);

        $version = request()->query('version', 'lama');
        $templateFile = ($version === 'baru') ? 'Course Moodle Baru.mbz' : 'Course Moodle Lama.mbz';
        $templatePath = base_path($templateFile);

        if (! file_exists($templatePath)) {
            if (file_exists(base_path('Course Moodle.mbz'))) {
                $templatePath = base_path('Course Moodle.mbz');
            } elseif (file_exists(storage_path('app/'.$templateFile))) {
                $templatePath = storage_path('app/'.$templateFile);
            } elseif (file_exists(storage_path('app/Course Moodle.mbz'))) {
                $templatePath = storage_path('app/Course Moodle.mbz');
            } else {
                $mbzFiles = glob(base_path('*.mbz')) ?: [];
                if (empty($mbzFiles)) {
                    $mbzFiles = glob(storage_path('app/*.mbz')) ?: [];
                }
                if (! empty($mbzFiles)) {
                    $templatePath = $mbzFiles[0];
                }
            }
        }

        if (! $templatePath || ! file_exists($templatePath)) {
            return redirect()->back()->with('error', 'Template Moodle (.mbz) tidak ditemukan. Silakan simpan file "'.$templateFile.'" atau "Course Moodle.mbz" di folder root project ('.$templatePath.').');
        }

        $kurikulumId = $rps->mataKuliah?->kurikulum_id;
        $prodi = Prodi::current();
        $prodiName = $prodi?->nama_prodi ?? 'S1 Informatika';
        $prodiKode = $prodi?->kode_prodi ?? 'INF-S1';

        $cplConstraint = function ($q) use ($kurikulumId, $prodiName, $prodiKode) {
            $q->when($kurikulumId, fn ($k) => $k->where('kurikulum_id', $kurikulumId))
                ->when($prodiName, function ($p) use ($prodiName, $prodiKode) {
                    $p->where(function ($subP) use ($prodiName, $prodiKode) {
                        $subP->where('prodi', $prodiName);
                        if ($prodiKode) {
                            $subP->orWhere('prodi', $prodiKode);
                        }
                    });
                });
        };

        $cpmkConstraint = function ($q) use ($kurikulumId, $prodiName, $prodiKode) {
            $q->when($kurikulumId, fn ($k) => $k->where('kurikulum_id', $kurikulumId))
                ->when($prodiName, function ($p) use ($prodiName, $prodiKode) {
                    $p->where(function ($subP) use ($prodiName, $prodiKode) {
                        $subP->where('prodi', $prodiName);
                        if ($prodiKode) {
                            $subP->orWhere('prodi', $prodiKode);
                        }
                    });
                });
        };

        $subCpmkConstraint = function ($q) use ($kurikulumId, $prodiName, $prodiKode) {
            $q->when($kurikulumId, fn ($k) => $k->where('kurikulum_id', $kurikulumId))
                ->when($prodiName, function ($p) use ($prodiName, $prodiKode) {
                    $p->where(function ($subQ) use ($prodiName, $prodiKode) {
                        $subQ->where('prodi', $prodiName);
                        if ($prodiKode) {
                            $subQ->orWhere('prodi', $prodiKode);
                        }
                    });
                });
        };

        $tempDir = storage_path('app/temp_moodle_backup_'.uniqid());
        if (! file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        // Extract template using PHP's native PharData
        $pharExtract = new \PharData($templatePath);
        $pharExtract->extractTo($tempDir);
        unset($pharExtract);

        $tmpFile = tempnam(sys_get_temp_dir(), 'mbz_').'.mbz';

        try {
            $moodleBackupXmlPath = $tempDir.'/moodle_backup.xml';
            if (! file_exists($moodleBackupXmlPath)) {
                throw new \Exception('moodle_backup.xml tidak ditemukan setelah ekstraksi.');
            }

            $doc = new \DOMDocument;
            libxml_use_internal_errors(true);
            $doc->loadXML(file_get_contents($moodleBackupXmlPath));
            $xpath = new \DOMXPath($doc);

            // Fetch CPL & CPMK information from RelasiCapaian, PemetaanMkCplCpmk, CplMk, MetodePenilaian
            $relasiCapaianList = RelasiCapaian::with([
                'cpl' => $cplConstraint,
                'cpmk' => $cpmkConstraint,
                'subCpmk' => $subCpmkConstraint,
            ])
                ->where('kode_mk', $rps->kode_mk)
                ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                ->when($prodiName, function ($q) use ($prodiName, $prodiKode) {
                    $q->where(function ($subQ) use ($prodiName, $prodiKode) {
                        $subQ->where('prodi', $prodiName);
                        if ($prodiKode) {
                            $subQ->orWhere('prodi', $prodiKode);
                        }
                    });
                })
                ->get();

            $cpls = collect();
            $cpmks = collect();

            foreach ($relasiCapaianList as $rel) {
                if (! empty(trim((string) $rel->kode_cpl))) {
                    $desc = $rel->cpl?->deskripsi_cpl;
                    if (! $desc) {
                        $cplModel = Cpl::where('kode_cpl', $rel->kode_cpl)->first();
                        $desc = $cplModel?->deskripsi_cpl ?: $rel->kode_cpl;
                    }
                    $cpls->put($rel->kode_cpl, $desc);
                }
                if (! empty(trim((string) $rel->kode_cpmk))) {
                    $desc = $rel->cpmk?->deskripsi_cpmk;
                    if (! $desc) {
                        $cpmkModel = Cpmk::where('kode_cpmk', $rel->kode_cpmk)->first();
                        $desc = $cpmkModel?->deskripsi_cpmk ?: $rel->kode_cpmk;
                    }
                    $cpmks->put($rel->kode_cpmk, $desc);
                }
            }

            // Fallback to PemetaanMkCplCpmk
            if ($cpls->isEmpty() || $cpmks->isEmpty()) {
                $pemetaanList = PemetaanMkCplCpmk::with(['cpl', 'cpmk'])
                    ->where('kode_mk', $rps->kode_mk)
                    ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                    ->get();

                foreach ($pemetaanList as $p) {
                    if ($cpls->isEmpty() && ! empty(trim((string) $p->kode_cpl))) {
                        $desc = $p->cpl?->deskripsi_cpl;
                        if (! $desc) {
                            $cplModel = Cpl::where('kode_cpl', $p->kode_cpl)->first();
                            $desc = $cplModel?->deskripsi_cpl ?: $p->kode_cpl;
                        }
                        $cpls->put($p->kode_cpl, $desc);
                    }
                    if ($cpmks->isEmpty() && ! empty(trim((string) $p->kode_cpmk))) {
                        $desc = $p->cpmk?->deskripsi_cpmk;
                        if (! $desc) {
                            $cpmkModel = Cpmk::where('kode_cpmk', $p->kode_cpmk)->first();
                            $desc = $cpmkModel?->deskripsi_cpmk ?: $p->kode_cpmk;
                        }
                        $cpmks->put($p->kode_cpmk, $desc);
                    }
                }
            }

            // Fallback to CplMk if CPL is still empty
            if ($cpls->isEmpty()) {
                $cplMks = CplMk::with('cpl')
                    ->where('kode_mk', $rps->kode_mk)
                    ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                    ->get();

                foreach ($cplMks as $cm) {
                    if (! empty(trim((string) $cm->kode_cpl))) {
                        $desc = $cm->cpl?->deskripsi_cpl;
                        if (! $desc) {
                            $cplModel = Cpl::where('kode_cpl', $cm->kode_cpl)->first();
                            $desc = $cplModel?->deskripsi_cpl ?: $cm->kode_cpl;
                        }
                        $cpls->put($cm->kode_cpl, $desc);
                    }
                }
            }

            // Fallback to MetodePenilaian if CPMK is still empty
            if ($cpmks->isEmpty()) {
                $mpCpmks = MetodePenilaian::with('cpmk')
                    ->where('kode_mk', $rps->kode_mk)
                    ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                    ->get();

                foreach ($mpCpmks as $mp) {
                    if (! empty(trim((string) $mp->kode_cpmk))) {
                        $desc = $mp->cpmk?->deskripsi_cpmk;
                        if (! $desc) {
                            $cpmkModel = Cpmk::where('kode_cpmk', $mp->kode_cpmk)->first();
                            $desc = $cpmkModel?->deskripsi_cpmk ?: $mp->kode_cpmk;
                        }
                        $cpmks->put($mp->kode_cpmk, $desc);
                    }
                }
            }

            // Extract classes from Rps Details waktu field
            $classes = [];
            foreach ($rps->details as $detail) {
                if ($detail->waktu) {
                    preg_match_all('/Kelas\s+([A-Za-z0-9\-\/]+)/i', $detail->waktu, $matches);
                    if (! empty($matches[1])) {
                        foreach ($matches[1] as $c) {
                            $classes[] = trim($c);
                        }
                    }
                }
            }
            $classes = array_unique($classes);
            sort($classes);
            $kelasString = count($classes) > 0 ? implode(', ', $classes) : 'A';

            // Custom Course Names
            $courseName = $rps->mataKuliah?->nama_mk ?? 'Mata Kuliah';
            $tahunAjaran = $rps->tahun_ajaran ?: '2025/2026';
            $fullname = $courseName.' - '.$tahunAjaran.' - '.$kelasString;
            $shortname = $rps->kode_mk.' - '.$kelasString;

            // Extract starting year to dynamically configure startdate and enddate
            preg_match('/(\d{4})/', $tahunAjaran, $yrMatches);
            $startYear = ! empty($yrMatches[1]) ? (int) $yrMatches[1] : date('Y');
            $startdate = mktime(8, 0, 0, 9, 1, $startYear);
            $enddate = mktime(17, 0, 0, 8, 31, $startYear + 1);

            $prodiName = $prodi ? $prodi->nama_prodi : 'S1 Informatika';
            $categoryName = 'Program Studi '.$prodiName.' - TA '.$tahunAjaran;

            // Construct general course outline for Section 0 (General information)
            $koordinatorName = $rps->koordinator
                ? trim(($rps->koordinator->profil?->gelar_depan ? $rps->koordinator->profil->gelar_depan.' ' : '').$rps->koordinator->name.($rps->koordinator->profil?->gelar_belakang ? ', '.$rps->koordinator->profil->gelar_belakang : ''))
                : '-';

            $kaprodiUser = User::where('role', 'Kaprodi')
                ->whereHas('profil', function ($query) use ($prodiName, $prodiKode) {
                    $query->where('prodi', $prodiName)
                        ->orWhere('prodi', $prodiKode);
                })->first()
                ?? User::where('role', 'Kaprodi')->first();

            $kaprodiName = $kaprodiUser
                ? trim(($kaprodiUser->profil?->gelar_depan ? $kaprodiUser->profil->gelar_depan.' ' : '').$kaprodiUser->name.($kaprodiUser->profil?->gelar_belakang ? ', '.$kaprodiUser->profil->gelar_belakang : ''))
                : '-';

            $siteSetting = SiteSetting::first();
            $logoUrl = '';
            if ($siteSetting && $siteSetting->university_logo) {
                $logoUrl = request()->getSchemeAndHttpHost().'/img/'.$siteSetting->university_logo;
            }

            $fakultasName = $prodi && $prodi->fakultas ? $prodi->fakultas->nama_fakultas : Fakultas::currentName();
            $tglPenyusunan = $rps->created_at ? $rps->created_at->translatedFormat('d M Y') : date('d M Y');

            // Render cover table matching layout in screenshot
            $summaryHtml = '<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; font-family: Arial, sans-serif; font-size: 10pt; margin-bottom: 20px;">';
            $summaryHtml .= '<tr>';
            $summaryHtml .= '<td style="width: 20%; text-align: center; vertical-align: middle; padding: 10px; border: 1px solid #000;">';
            if ($logoUrl) {
                $summaryHtml .= '<img src="'.$logoUrl.'" style="max-height: 80px; max-width: 100%;" alt="Logo">';
            }
            $summaryHtml .= '</td>';
            $summaryHtml .= '<td colspan="5" style="text-align: center; vertical-align: middle; padding: 10px; border: 1px solid #000;">';
            $summaryHtml .= '<h2 style="margin: 0 0 5px 0; font-size: 14pt; font-weight: bold;">'.e(strtoupper((string) config('simpobe.institution.university_name', 'Universitas Darwan Ali'))).'</h2>';
            $summaryHtml .= '<h3 style="margin: 0 0 5px 0; font-size: 11pt; font-weight: bold; text-transform: uppercase;">'.htmlspecialchars($fakultasName).'</h3>';
            $programLabel = $prodi ? $prodi->program_label : 'Program Sarjana';
            $summaryHtml .= '<h3 style="margin: 0 0 5px 0; font-size: 10pt; font-weight: bold; text-transform: uppercase;">PROGRAM STUDI '.htmlspecialchars($prodiName).' '.htmlspecialchars(strtoupper($programLabel)).'</h3>';
            $summaryHtml .= '<h4 style="margin: 0; font-size: 9pt; font-weight: bold;">TA. '.htmlspecialchars($tahunAjaran).'</h4>';
            $summaryHtml .= '</td>';
            $summaryHtml .= '</tr>';

            $summaryHtml .= '<tr style="background-color: #895D36; color: white; font-weight: bold; text-align: center;">';
            $summaryHtml .= '<td style="padding: 8px; border: 1px solid #000; font-size: 9pt;">MATA KULIAH (MK)</td>';
            $summaryHtml .= '<td style="padding: 8px; border: 1px solid #000; font-size: 9pt;">KODE</td>';
            $summaryHtml .= '<td style="padding: 8px; border: 1px solid #000; font-size: 9pt;">Rumpun MK</td>';
            $summaryHtml .= '<td style="padding: 8px; border: 1px solid #000; font-size: 9pt;">BOBOT (sks)</td>';
            $summaryHtml .= '<td style="padding: 8px; border: 1px solid #000; font-size: 9pt;">SEMESTER</td>';
            $summaryHtml .= '<td style="padding: 8px; border: 1px solid #000; font-size: 9pt;">Tgl Penyusunan</td>';
            $summaryHtml .= '</tr>';

            $sksTeori = $rps->mataKuliah ? $rps->mataKuliah->sks_teori : 0;
            $sksPraktik = $rps->mataKuliah ? $rps->mataKuliah->sks_praktik : 0;
            $semester = $rps->mataKuliah ? $rps->mataKuliah->smt : '-';

            $summaryHtml .= '<tr style="text-align: center; vertical-align: middle;">';
            $summaryHtml .= '<td style="padding: 8px; border: 1px solid #000; text-align: left;">'.htmlspecialchars($courseName).'</td>';
            $summaryHtml .= '<td style="padding: 8px; border: 1px solid #000;">'.htmlspecialchars($rps->kode_mk).'</td>';
            $summaryHtml .= '<td style="padding: 8px; border: 1px solid #000;">-</td>';
            $summaryHtml .= '<td style="padding: 8px; border: 1px solid #000;">T: '.$sksTeori.' P: '.$sksPraktik.'</td>';
            $summaryHtml .= '<td style="padding: 8px; border: 1px solid #000;">'.htmlspecialchars($semester).'</td>';
            $summaryHtml .= '<td style="padding: 8px; border: 1px solid #000;">'.htmlspecialchars($tglPenyusunan).'</td>';
            $summaryHtml .= '</tr>';

            // Add Dosen Pengampu Row
            $dosenPengampuNames = [];
            foreach ($rps->pengampu as $dosen) {
                $dosenName = trim(($dosen->profil?->gelar_depan ? $dosen->profil->gelar_depan.' ' : '').$dosen->name.($dosen->profil?->gelar_belakang ? ', '.$dosen->profil->gelar_belakang : ''));
                if ($dosenName) {
                    $dosenPengampuNames[] = $dosenName;
                }
            }

            $dosenHtml = '<strong>Dosen Pengampu:</strong>';
            if (count($dosenPengampuNames) > 0) {
                $dosenHtml .= '<ol style="margin: 5px 0 0 0; padding-left: 20px;">';
                foreach ($dosenPengampuNames as $name) {
                    $dosenHtml .= '<li>'.htmlspecialchars($name).'</li>';
                }
                $dosenHtml .= '</ol>';
            } else {
                $dosenHtml .= ' -';
            }

            $summaryHtml .= '<tr>';
            $summaryHtml .= '<td colspan="6" style="padding: 10px; border: 1px solid #000; text-align: left; vertical-align: top;">';
            $summaryHtml .= $dosenHtml;
            $summaryHtml .= '</td>';
            $summaryHtml .= '</tr>';

            $summaryHtml .= '<tr>';
            $summaryHtml .= '<td colspan="2" style="background-color: #2e3e5b; color: white; font-weight: bold; text-align: center; vertical-align: middle; padding: 15px; border: 1px solid #000;">Pengesahan</td>';
            $summaryHtml .= '<td colspan="2" style="text-align: center; vertical-align: top; padding: 8px; border: 1px solid #000;">';
            $summaryHtml .= '<div style="font-size: 8.5pt; font-weight: bold; margin-bottom: 10px;">Dosen Pengembang RPS</div>';
            $summaryHtml .= '<div style="color: #22c55e; font-size: 16pt; font-weight: bold; margin-bottom: 5px;">&#10003;</div>';
            $summaryHtml .= '<div style="font-size: 9pt; font-weight: bold;">'.htmlspecialchars($koordinatorName).'</div>';
            $summaryHtml .= '</td>';
            $summaryHtml .= '<td colspan="2" style="text-align: center; vertical-align: top; padding: 8px; border: 1px solid #000;">';
            $summaryHtml .= '<div style="font-size: 8.5pt; font-weight: bold; margin-bottom: 10px;">Ka Prodi</div>';
            $summaryHtml .= '<div style="color: #22c55e; font-size: 16pt; font-weight: bold; margin-bottom: 5px;">&#10003;</div>';
            $summaryHtml .= '<div style="font-size: 9pt; font-weight: bold;">'.htmlspecialchars($kaprodiName).'</div>';
            $summaryHtml .= '</td>';
            $summaryHtml .= '</tr>';
            $summaryHtml .= '</table><br>';

            $rpsUrlPdf = request()->getSchemeAndHttpHost()."/rps/{$rps->id}/pdf";
            $summaryHtml .= '<p>Silakan klik link di bawah ini untuk mengunduh dokumen RPS resmi mata kuliah ini:</p>';
            $summaryHtml .= '<p>&raquo; <strong><a href="'.$rpsUrlPdf.'" target="_blank">Unduh RPS (Format PDF)</a></strong></p><br>';

            $summaryHtml .= '<h3>A. Deskripsi Mata Ajar</h3>';
            $summaryHtml .= '<p>'.nl2br(htmlspecialchars($rps->deskripsi ?? 'Tidak ada deskripsi')).'</p>';

            $summaryHtml .= '<h3>B. Capaian Pembelajaran Lulusan (CPL)</h3>';
            if ($cpls->count() > 0) {
                $summaryHtml .= '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #ddd; font-family: Arial, sans-serif; font-size: 9.5pt; margin-bottom: 15px;">';
                $summaryHtml .= '<tr style="background-color: #895D36; color: white; font-weight: bold;">';
                $summaryHtml .= '<th style="width: 15%; padding: 8px; border: 1px solid #ddd; text-align: center;">Kode CPL</th>';
                $summaryHtml .= '<th style="padding: 8px; border: 1px solid #ddd; text-align: left;">Deskripsi CPL</th>';
                $summaryHtml .= '</tr>';
                foreach ($cpls as $code => $desc) {
                    if ($desc) {
                        $summaryHtml .= '<tr>';
                        $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd; text-align: center; font-weight: bold;">'.htmlspecialchars($code).'</td>';
                        $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd; text-align: left;">'.htmlspecialchars($desc).'</td>';
                        $summaryHtml .= '</tr>';
                    }
                }
                $summaryHtml .= '</table><br>';
            } else {
                $summaryHtml .= '<p>-</p><br>';
            }

            $summaryHtml .= '<h3>C. Capaian Pembelajaran Mata Kuliah (CPMK)</h3>';
            if ($cpmks->count() > 0) {
                $summaryHtml .= '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #ddd; font-family: Arial, sans-serif; font-size: 9.5pt; margin-bottom: 15px;">';
                $summaryHtml .= '<tr style="background-color: #895D36; color: white; font-weight: bold;">';
                $summaryHtml .= '<th style="width: 15%; padding: 8px; border: 1px solid #ddd; text-align: center;">Kode CPMK</th>';
                $summaryHtml .= '<th style="padding: 8px; border: 1px solid #ddd; text-align: left;">Deskripsi CPMK</th>';
                $summaryHtml .= '</tr>';
                foreach ($cpmks as $code => $desc) {
                    if ($desc) {
                        $summaryHtml .= '<tr>';
                        $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd; text-align: center; font-weight: bold;">'.htmlspecialchars($code).'</td>';
                        $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd; text-align: left;">'.htmlspecialchars($desc).'</td>';
                        $summaryHtml .= '</tr>';
                    }
                }
                $summaryHtml .= '</table><br>';
            } else {
                $summaryHtml .= '<p>-</p><br>';
            }

            // Shared SubCpmk lookup cache: code => SubCpmk model
            $subCpmkModelCache = [];
            $resolveSubCpmkCodes = function (string $rawValue) use (&$subCpmkModelCache, $kurikulumId, $prodiName, $prodiKode): array {
                // Returns array of ['code' => ..., 'uraian' => ..., 'materi' => ...]
                $results = [];
                $items = [];
                if (str_starts_with(trim($rawValue), '[')) {
                    $decoded = json_decode($rawValue, true);
                    if (is_array($decoded)) {
                        $items = $decoded;
                    }
                } else {
                    $items = [$rawValue];
                }

                $cleanText = function (?string $str): string {
                    if ($str === null) {
                        return '';
                    }
                    $decoded = html_entity_decode(strip_tags($str), ENT_QUOTES, 'UTF-8');
                    $decoded = str_replace(["\xc2\xa0", '&nbsp;'], ' ', $decoded);

                    return trim(preg_replace('/\s+/', ' ', $decoded));
                };

                foreach ($items as $item) {
                    $item = trim((string) $item);
                    if (! $item) {
                        continue;
                    }
                    // Try to split "Code - description" inline
                    if (preg_match('/^(Sub-CPMK\S+)\s+-\s+(.+)$/i', $item, $m)) {
                        $results[] = [
                            'code' => $m[1],
                            'uraian' => $cleanText($m[2]),
                            'materi' => '',
                        ];
                    } elseif (str_starts_with($item, 'Sub-CPMK')) {
                        $code = explode(' ', $item)[0];
                        if (! isset($subCpmkModelCache[$code])) {
                            $subCpmkModelCache[$code] = SubCpmk::where('kode_sub_cpmk', $code)
                                ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                                ->when($prodiName, function ($q) use ($prodiName, $prodiKode) {
                                    $q->where(function ($subQ) use ($prodiName, $prodiKode) {
                                        $subQ->where('prodi', $prodiName);
                                        if ($prodiKode) {
                                            $subQ->orWhere('prodi', $prodiKode);
                                        }
                                    });
                                })
                                ->first() ?? SubCpmk::where('kode_sub_cpmk', $code)->first();
                        }
                        $record = $subCpmkModelCache[$code];
                        $results[] = [
                            'code' => $code,
                            'uraian' => $record ? $cleanText($record->uraian_sub_cpmk ?: $code) : $code,
                            'materi' => $record ? $cleanText($record->materi_pembelajaran ?? '') : '',
                        ];
                    } else {
                        $results[] = [
                            'code' => '',
                            'uraian' => $cleanText($item),
                            'materi' => '',
                        ];
                    }
                }

                return $results;
            };

            // D. Sub CPMK
            $subCpmkList = [];
            foreach ($rps->details as $detail) {
                if ($detail->subCpmkModel) {
                    $subCpmkList[$detail->subCpmkModel->kode_sub_cpmk] = $detail->subCpmkModel->uraian_sub_cpmk;
                } elseif ($detail->sub_cpmk) {
                    foreach ($resolveSubCpmkCodes($detail->sub_cpmk) as $entry) {
                        $key = $entry['code'] ?: $entry['uraian'];
                        $subCpmkList[$key] = $entry['uraian'];
                    }
                }
            }
            ksort($subCpmkList);

            $summaryHtml .= '<h3>D. Sub CPMK</h3>';
            if (count($subCpmkList) > 0) {
                $summaryHtml .= '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #ddd; font-family: Arial, sans-serif; font-size: 9.5pt; margin-bottom: 15px;">';
                $summaryHtml .= '<tr style="background-color: #895D36; color: white; font-weight: bold;">';
                $summaryHtml .= '<th style="width: 15%; padding: 8px; border: 1px solid #ddd; text-align: center;">Kode Sub-CPMK</th>';
                $summaryHtml .= '<th style="padding: 8px; border: 1px solid #ddd; text-align: left;">Deskripsi Sub-CPMK</th>';
                $summaryHtml .= '</tr>';
                foreach ($subCpmkList as $code => $desc) {
                    $summaryHtml .= '<tr>';
                    $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd; text-align: center; font-weight: bold;">'.htmlspecialchars($code).'</td>';
                    $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd; text-align: left;">'.htmlspecialchars($desc).'</td>';
                    $summaryHtml .= '</tr>';
                }
                $summaryHtml .= '</table><br>';
            } else {
                $summaryHtml .= '<p>-</p><br>';
            }

            // E. Penilaian
            $metodePenilaian = MetodePenilaian::with([
                'cpmk' => $cpmkConstraint,
                'subCpmk' => $subCpmkConstraint,
            ])
                ->where('kode_mk', $rps->kode_mk)
                ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                ->when($prodiName, function ($q) use ($prodiName, $prodiKode) {
                    $q->where(function ($subQ) use ($prodiName, $prodiKode) {
                        $subQ->where('prodi', $prodiName);
                        if ($prodiKode) {
                            $subQ->orWhere('prodi', $prodiKode);
                        }
                    });
                })
                ->get();

            if ($metodePenilaian->isEmpty()) {
                $metodePenilaian = MetodePenilaian::with(['cpmk', 'subCpmk'])
                    ->where('kode_mk', $rps->kode_mk)
                    ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                    ->get();
            }

            if ($prodiName === 'S1 Farmasi' || $prodiName === 'Profesi Apoteker') {
                $labels = [
                    'kehadiran' => 'Partisipasi',
                    'tugas' => 'Tugas',
                    'quiz' => 'Quiz',
                    'praktik' => 'Ujian Praktik',
                    'uts' => 'Ujian Teori',
                    'uas' => 'Unjuk Kerja Praktik',
                ];
            } elseif ($prodiName === 'S1 Hukum') {
                $labels = [
                    'kehadiran' => 'Partisipasi',
                    'tugas' => 'Observasi',
                    'quiz' => 'Unjuk Kerja',
                    'praktik' => 'Tes Lisan',
                    'uts' => 'UTS',
                    'uas' => 'UAS',
                ];
            } elseif ($prodiName === 'Profesi Ners') {
                $labels = [
                    'kehadiran' => 'Partisipasi - Analisis',
                    'tugas' => 'Observasi',
                    'quiz' => 'Quiz',
                    'praktik' => 'Praktik/ Unjuk Kerja',
                    'uts' => 'UTS',
                    'uas' => 'UAS',
                ];
            } else {
                $labels = [
                    'kehadiran' => 'Kehadiran',
                    'tugas' => 'Tugas',
                    'quiz' => 'Quiz',
                    'praktik' => 'Praktik',
                    'uts' => 'UTS',
                    'uas' => 'UAS',
                ];
            }

            $summaryHtml .= '<h3>E. Penilaian</h3>';
            if ($metodePenilaian->isNotEmpty()) {
                $summaryHtml .= '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #ddd; text-align: center;">';
                $summaryHtml .= '<tr style="background-color: #895D36; color: white; font-weight: bold;">';
                $summaryHtml .= '<th style="padding: 8px; border: 1px solid #ddd;">CPMK</th>';
                $summaryHtml .= '<th style="padding: 8px; border: 1px solid #ddd;">Sub CPMK</th>';
                $summaryHtml .= '<th style="padding: 8px; border: 1px solid #ddd;">'.htmlspecialchars($labels['kehadiran']).'</th>';
                $summaryHtml .= '<th style="padding: 8px; border: 1px solid #ddd;">'.htmlspecialchars($labels['tugas']).'</th>';
                $summaryHtml .= '<th style="padding: 8px; border: 1px solid #ddd;">'.htmlspecialchars($labels['quiz']).'</th>';
                $summaryHtml .= '<th style="padding: 8px; border: 1px solid #ddd;">'.htmlspecialchars($labels['praktik']).'</th>';
                $summaryHtml .= '<th style="padding: 8px; border: 1px solid #ddd;">'.htmlspecialchars($labels['uts']).'</th>';
                $summaryHtml .= '<th style="padding: 8px; border: 1px solid #ddd;">'.htmlspecialchars($labels['uas']).'</th>';
                $summaryHtml .= '</tr>';

                foreach ($metodePenilaian as $mp) {
                    $summaryHtml .= '<tr>';
                    $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd;">'.htmlspecialchars($mp->kode_cpmk ?? '').'</td>';
                    $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd;">'.htmlspecialchars($mp->kode_sub_cpmk ?? '-').'</td>';
                    $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd;">'.(int) ($mp->kehadiran ?? 0).'%</td>';
                    $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd;">'.(int) ($mp->tugas ?? 0).'%</td>';
                    $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd;">'.(int) ($mp->quiz ?? 0).'%</td>';
                    $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd;">'.(int) ($mp->praktik ?? 0).'%</td>';
                    $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd;">'.(int) ($mp->uts ?? 0).'%</td>';
                    $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd;">'.(int) ($mp->uas ?? 0).'%</td>';
                    $summaryHtml .= '</tr>';
                }

                $grandTotal = (int) $metodePenilaian->sum('kehadiran')
                            + (int) $metodePenilaian->sum('tugas')
                            + (int) $metodePenilaian->sum('quiz')
                            + (int) $metodePenilaian->sum('praktik')
                            + (int) $metodePenilaian->sum('uts')
                            + (int) $metodePenilaian->sum('uas');

                $summaryHtml .= '<tr style="font-weight: bold; background-color: #f2f2f2;">';
                $summaryHtml .= '<td colspan="2" style="padding: 8px; border: 1px solid #ddd;">TOTAL ('.$grandTotal.'%)</td>';
                $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd;">'.(int) $metodePenilaian->sum('kehadiran').'%</td>';
                $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd;">'.(int) $metodePenilaian->sum('tugas').'%</td>';
                $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd;">'.(int) $metodePenilaian->sum('quiz').'%</td>';
                $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd;">'.(int) $metodePenilaian->sum('praktik').'%</td>';
                $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd;">'.(int) $metodePenilaian->sum('uts').'%</td>';
                $summaryHtml .= '<td style="padding: 8px; border: 1px solid #ddd;">'.(int) $metodePenilaian->sum('uas').'%</td>';
                $summaryHtml .= '</tr>';
                $summaryHtml .= '</table><br>';
            } else {
                $summaryHtml .= '<p>-</p><br>';
            }

            // F. Referensi / Pustaka
            $pustakaList = $rps->pustaka;
            if (is_string($pustakaList) && trim($pustakaList) !== '') {
                $decoded = json_decode($pustakaList, true);
                $pustakaList = is_array($decoded) ? $decoded : [$pustakaList];
            }
            if (! is_array($pustakaList)) {
                $pustakaList = [];
            }

            if (count($pustakaList) > 0) {
                $summaryHtml .= '<h3>F. Referensi / Pustaka</h3><ol>';
                foreach ($pustakaList as $ref) {
                    $refText = is_array($ref) ? trim($ref['text'] ?? '') : trim((string) $ref);
                    if ($refText !== '') {
                        $summaryHtml .= '<li>'.htmlspecialchars($refText).'</li>';
                    }
                }
                $summaryHtml .= '</ol>';
            }

            // Update Course metadata in moodle_backup.xml
            $fullnameNode = $xpath->query('//original_course_fullname')->item(0);
            if ($fullnameNode) {
                $fullnameNode->nodeValue = $this->xmlEscape($fullname);
            }
            $shortnameNode = $xpath->query('//original_course_shortname')->item(0);
            if ($shortnameNode) {
                $shortnameNode->nodeValue = $this->xmlEscape($shortname);
            }
            $courseTitleNode = $xpath->query('//contents/course/title')->item(0);
            if ($courseTitleNode) {
                $courseTitleNode->nodeValue = $this->xmlEscape($fullname);
            }
            $startdateNode = $xpath->query('//original_course_startdate')->item(0);
            if ($startdateNode) {
                $startdateNode->nodeValue = $startdate;
            }
            $enddateNode = $xpath->query('//original_course_enddate')->item(0);
            if ($enddateNode) {
                $enddateNode->nodeValue = $enddate;
            }
            $categoryNameNode = $xpath->query('//category/name')->item(0);
            if ($categoryNameNode) {
                $categoryNameNode->nodeValue = $this->xmlEscape($categoryName);
            }

            // Maps to track changes in activities
            $activityNamesMap = [];
            $activitiesToRemove = [];

            // Load all section XML files from temp directory into memory
            $sectionFiles = [];
            $directoryIterator = new \RecursiveDirectoryIterator($tempDir);
            foreach (new \RecursiveIteratorIterator($directoryIterator) as $fileInfo) {
                if ($fileInfo->isFile() && $fileInfo->getFilename() === 'section.xml') {
                    $path = $fileInfo->getPathname();
                    $xml = new \SimpleXMLElement(file_get_contents($path));
                    $weekNumber = (int) $xml->number;
                    $relativePath = str_replace([$tempDir.'/', $tempDir.'\\'], '', $path);
                    $relativePath = str_replace('\\', '/', $relativePath);
                    $sectionFiles[$weekNumber] = [
                        'path' => $path,
                        'relativePath' => $relativePath,
                        'xml' => $xml,
                    ];
                }
            }

            // Clear Section 0 activities if version is lama
            if ($version === 'lama' && isset($sectionFiles[0])) {
                $sec0Xml = $sectionFiles[0]['xml'];
                $moduleIds0 = array_filter(explode(',', (string) $sec0Xml->sequence));
                foreach ($moduleIds0 as $mid) {
                    $activitiesToRemove[] = $mid;
                }
                $sec0Xml->sequence = '';
            }

            // Calculate max week/pertemuan from RPS details (minimum 16)
            $maxWeek = max(
                16,
                (int) ($rps->details->max('minggu') ?? 0),
                (int) ($rps->details->max('pertemuan') ?? 0)
            );

            // Process Weeks 1 to maxWeek
            for ($weekNumber = 1; $weekNumber <= $maxWeek; $weekNumber++) {
                if (! isset($sectionFiles[$weekNumber])) {
                    // Dynamically create missing section structure (for week > 16)
                    $secId = 98000 + $weekNumber;
                    $secDirRel = 'sections/section_'.$secId;
                    $secDirPath = $tempDir.'/'.$secDirRel;
                    if (! file_exists($secDirPath)) {
                        mkdir($secDirPath, 0755, true);
                    }
                    $attId = 99000 + $weekNumber;
                    $attDirRel = 'activities/attendance_'.$attId;
                    $attDirPath = $tempDir.'/'.$attDirRel;

                    $baseAtt = glob($tempDir.'/activities/attendance_*');
                    $sequenceId = '';
                    if (! empty($baseAtt)) {
                        $sourceAtt = $baseAtt[0];
                        $this->copyDirectory($sourceAtt, $attDirPath);

                        $modXmlPath = $attDirPath.'/module.xml';
                        if (file_exists($modXmlPath)) {
                            $modXml = new \SimpleXMLElement(file_get_contents($modXmlPath));
                            $modXml->id = $attId;
                            $modXml->sectionid = $secId;
                            $modXml->sectionnumber = $weekNumber;
                            $modXml->moduleid = $attId;
                            $modXml->idnumber = 'H'.$weekNumber;
                            file_put_contents($modXmlPath, $modXml->asXML());
                        }

                        $attXmlPath = $attDirPath.'/attendance.xml';
                        if (file_exists($attXmlPath)) {
                            $attXml = new \SimpleXMLElement(file_get_contents($attXmlPath));
                            if (isset($attXml->attendance)) {
                                $attXml->attendance['id'] = $attId;
                                $attXml->attendance->name = 'Daftar Hadir '.$weekNumber;
                                if (isset($attXml->attendance->sessions)) {
                                    unset($attXml->attendance->sessions);
                                    $attXml->attendance->addChild('sessions', '');
                                }
                            }
                            file_put_contents($attXmlPath, $attXml->asXML());
                        }

                        // Reset calendar.xml events to empty to prevent orphaned calendar event restore contextid errors
                        $calXmlPath = $attDirPath.'/calendar.xml';
                        file_put_contents($calXmlPath, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<events>\n</events>");

                        // Reset inforef.xml references
                        $infoRefXmlPath = $attDirPath.'/inforef.xml';
                        file_put_contents($infoRefXmlPath, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<inforef>\n</inforef>");

                        // Reset grades.xml item metadata
                        $gradesXmlPath = $attDirPath.'/grades.xml';
                        if (file_exists($gradesXmlPath)) {
                            $gradesXml = new \SimpleXMLElement(file_get_contents($gradesXmlPath));
                            if (isset($gradesXml->grade_items->grade_item)) {
                                $gradesXml->grade_items->grade_item['id'] = $attId;
                                $gradesXml->grade_items->grade_item->itemname = 'Daftar Hadir '.$weekNumber;
                                $gradesXml->grade_items->grade_item->iteminstance = $attId;
                                $gradesXml->grade_items->grade_item->idnumber = 'H'.$weekNumber;
                            }
                            file_put_contents($gradesXmlPath, $gradesXml->asXML());
                        }

                        $contentsNode = $xpath->query('//contents/activities')->item(0);
                        if ($contentsNode) {
                            $actElem = $doc->createElement('activity');
                            $actElem->appendChild($doc->createElement('moduleid', $attId));
                            $actElem->appendChild($doc->createElement('sectionid', $secId));
                            $actElem->appendChild($doc->createElement('modulename', 'attendance'));
                            $actElem->appendChild($doc->createElement('title', 'Daftar Hadir '.$weekNumber));
                            $actElem->appendChild($doc->createElement('directory', $attDirRel));
                            $contentsNode->appendChild($actElem);
                        }
                        $sequenceId = (string) $attId;
                    }

                    $secXmlContent = '<?xml version="1.0" encoding="UTF-8"?>
<section id="'.$secId.'">
  <number>'.$weekNumber.'</number>
  <name>Pertemuan '.$weekNumber.': Topik Pembelajaran</name>
  <summary>&lt;p style="text-align: center;"&gt;&lt;br&gt;&lt;/p&gt;</summary>
  <summaryformat>1</summaryformat>
  <sequence>'.$sequenceId.'</sequence>
  <visible>1</visible>
  <availabilityjson>$@NULL@$</availabilityjson>
</section>';
                    $secXmlPath = $secDirPath.'/section.xml';
                    file_put_contents($secXmlPath, $secXmlContent);

                    $sectionsNode = $xpath->query('//contents/sections')->item(0);
                    if ($sectionsNode) {
                        $secElem = $doc->createElement('section');
                        $secElem->appendChild($doc->createElement('sectionid', $secId));
                        $secElem->appendChild($doc->createElement('title', 'Pertemuan '.$weekNumber.': Topik Pembelajaran'));
                        $secElem->appendChild($doc->createElement('directory', $secDirRel));
                        $sectionsNode->appendChild($secElem);
                    }

                    // Add section & activity settings under //information/settings to prevent Moodle restore notices
                    $settingsNode = $xpath->query('//information/settings')->item(0);
                    if ($settingsNode) {
                        $sInc = $doc->createElement('setting');
                        $sInc->appendChild($doc->createElement('level', 'section'));
                        $sInc->appendChild($doc->createElement('section', 'section_'.$secId));
                        $sInc->appendChild($doc->createElement('name', 'section_'.$secId.'_included'));
                        $sInc->appendChild($doc->createElement('value', '1'));
                        $settingsNode->appendChild($sInc);

                        $sUser = $doc->createElement('setting');
                        $sUser->appendChild($doc->createElement('level', 'section'));
                        $sUser->appendChild($doc->createElement('section', 'section_'.$secId));
                        $sUser->appendChild($doc->createElement('name', 'section_'.$secId.'_userinfo'));
                        $sUser->appendChild($doc->createElement('value', '0'));
                        $settingsNode->appendChild($sUser);

                        if (! empty($baseAtt)) {
                            $aInc = $doc->createElement('setting');
                            $aInc->appendChild($doc->createElement('level', 'activity'));
                            $aInc->appendChild($doc->createElement('activity', 'attendance_'.$attId));
                            $aInc->appendChild($doc->createElement('name', 'attendance_'.$attId.'_included'));
                            $aInc->appendChild($doc->createElement('value', '1'));
                            $settingsNode->appendChild($aInc);

                            $aUser = $doc->createElement('setting');
                            $aUser->appendChild($doc->createElement('level', 'activity'));
                            $aUser->appendChild($doc->createElement('activity', 'attendance_'.$attId));
                            $aUser->appendChild($doc->createElement('name', 'attendance_'.$attId.'_userinfo'));
                            $aUser->appendChild($doc->createElement('value', '0'));
                            $settingsNode->appendChild($aUser);
                        }
                    }

                    $sectionFiles[$weekNumber] = [
                        'path' => $secXmlPath,
                        'relativePath' => $secDirRel.'/section.xml',
                        'xml' => new \SimpleXMLElement($secXmlContent),
                    ];
                }

                $secXml = $sectionFiles[$weekNumber]['xml'];
                $sequenceStr = (string) $secXml->sequence;
                $moduleIds = array_filter(explode(',', $sequenceStr));

                $weeklyPlans = $rps->details->where('minggu', $weekNumber);

                // Set custom formatted section title
                if ($weeklyPlans->count() > 0) {
                    $firstPlan = $weeklyPlans->first();
                    $teachers = [];
                    $subCpmkParts = []; // Each: "Code - Materi"

                    $cleanTitleText = function (?string $str): string {
                        if ($str === null) {
                            return '';
                        }
                        $decoded = html_entity_decode(strip_tags($str), ENT_QUOTES, 'UTF-8');
                        $decoded = str_replace(["\xc2\xa0", '&nbsp;'], ' ', $decoded);

                        return trim(preg_replace('/\s+/', ' ', $decoded));
                    };

                    $decodePustaka = function ($raw) use ($cleanTitleText): string {
                        if (is_string($raw)) {
                            $decoded = json_decode($raw, true);
                            $raw = is_array($decoded) ? $decoded : null;
                        }
                        if (is_array($raw) && isset($raw['materi'])) {
                            return $cleanTitleText($raw['materi']);
                        }

                        return '';
                    };

                    foreach ($weeklyPlans as $plan) {
                        // Prefer pustaka['materi'] from RPS detail as the canonical materi
                        $materiFromPustaka = $decodePustaka($plan->pustaka);

                        if ($plan->subCpmkModel) {
                            $code = $plan->subCpmkModel->kode_sub_cpmk;
                            $materi = $materiFromPustaka;
                            if (! $materi) {
                                $materi = $cleanTitleText($plan->subCpmkModel->materi_pembelajaran ?? '');
                            }
                            if (! $materi) {
                                $materi = $cleanTitleText($plan->subCpmkModel->uraian_sub_cpmk ?? '');
                            }
                            $subCpmkParts[] = $code.' - '.($materi ?: 'Materi Pembelajaran');
                        } elseif ($plan->sub_cpmk) {
                            $resolvedCodes = $resolveSubCpmkCodes($plan->sub_cpmk);
                            foreach ($resolvedCodes as $entry) {
                                $materi = $materiFromPustaka ?: ($entry['materi'] ?: $entry['uraian']);
                                if ($entry['code']) {
                                    $subCpmkParts[] = $entry['code'].' - '.($materi ?: 'Materi Pembelajaran');
                                } else {
                                    $subCpmkParts[] = $materi ?: 'Materi Pembelajaran';
                                }
                            }
                        }

                        if ($plan->pengampu) {
                            $teachers[] = $plan->pengampu->name;
                        }
                    }

                    $pengampuName = count($teachers) > 0 ? implode(', ', array_unique($teachers)) : 'Dosen Pengampu';

                    $subCpmkParts = array_unique($subCpmkParts);
                    $subCpmkLabel = count($subCpmkParts) > 0
                        ? '['.implode('] [', $subCpmkParts).'] '
                        : '';

                    // Date parsing from waktu
                    $tanggal = '';
                    if ($firstPlan->waktu) {
                        if (preg_match('/\d{2}-[\w]{3}-\d{4}/i', $firstPlan->waktu, $matches)) {
                            $tanggal = $matches[0];
                        } elseif (preg_match('/\d{2}[\/\-]\d{2}[\/\-]\d{4}/', $firstPlan->waktu, $matches)) {
                            $tanggal = $matches[0];
                        } else {
                            $parts = explode(',', $firstPlan->waktu);
                            if (count($parts) > 1) {
                                $tanggal = trim(explode('(', $parts[1])[0]);
                            } else {
                                $tanggal = $firstPlan->waktu;
                            }
                        }
                    }
                    $dateString = $tanggal ? '('.$tanggal.') ' : '';

                    $meetings = $weeklyPlans->pluck('pertemuan')->unique();
                    $meetingPrefix = 'Pertemuan '.$meetings->implode(', ').': ';

                    $sectionName = $meetingPrefix.$subCpmkLabel.$dateString.'by '.$pengampuName;
                    if (mb_strlen($sectionName) > 240) {
                        $sectionName = mb_substr($sectionName, 0, 237).'...';
                    }

                    // Section Summary HTML — no labels, use pustaka['materi'] as canonical materi
                    $meetingSummaries = [];
                    foreach ($weeklyPlans as $plan) {
                        $subCpmkLines = [];
                        $materiFromPustaka = $decodePustaka($plan->pustaka);

                        if ($plan->subCpmkModel) {
                            $kode = $plan->subCpmkModel->kode_sub_cpmk ?? '';
                            $uraian = $plan->subCpmkModel->uraian_sub_cpmk ?? '';
                            if ($kode || $uraian) {
                                $subCpmkLines[] = trim($kode.($kode && $uraian ? ' - ' : '').$uraian);
                            }
                        } elseif ($plan->sub_cpmk) {
                            foreach ($resolveSubCpmkCodes($plan->sub_cpmk) as $entry) {
                                $displayCode = $entry['code'];
                                $displayUraian = trim(strip_tags($entry['uraian']));
                                $subCpmkLines[] = trim(($displayCode ? $displayCode.' - ' : '').$displayUraian);
                            }
                        }

                        $subCpmkDisplay = implode('; ', $subCpmkLines);

                        // Decode metode pembelajaran to human-readable
                        $metodePemb = $plan->metode_pembelajaran;
                        if (is_string($metodePemb)) {
                            $decodedMetode = json_decode($metodePemb, true);
                            if (is_array($decodedMetode)) {
                                $metodePemb = $decodedMetode;
                            }
                        }
                        $metodeDisplay = '';
                        if (is_array($metodePemb)) {
                            $parts = [];
                            if (! empty($metodePemb['teknik'])) {
                                $parts[] = $metodePemb['teknik'];
                            }
                            if (! empty($metodePemb['metode'])) {
                                $parts[] = $metodePemb['metode'];
                            }
                            $metodeDisplay = implode(', ', $parts);
                        } elseif (is_string($metodePemb) && $metodePemb) {
                            $metodeDisplay = $metodePemb;
                        }

                        $mSummary = '';
                        if ($subCpmkDisplay) {
                            $mSummary .= htmlspecialchars($subCpmkDisplay).'<br>';
                        }
                        if ($materiFromPustaka) {
                            $mSummary .= htmlspecialchars($materiFromPustaka).'<br>';
                        }
                        if ($plan->waktu) {
                            $mSummary .= htmlspecialchars($plan->waktu).'<br>';
                        }
                        if ($plan->indikator) {
                            $mSummary .= htmlspecialchars($plan->indikator).'<br>';
                        }
                        if ($metodeDisplay) {
                            $mSummary .= htmlspecialchars($metodeDisplay).'<br>';
                        }
                        if ($plan->pengalaman_belajar) {
                            $mSummary .= htmlspecialchars($plan->pengalaman_belajar).'<br>';
                        }
                        $meetingSummaries[] = $mSummary;
                    }
                    $secXml->summary = implode('<br><br>', $meetingSummaries);
                } else {
                    if ($weekNumber === 8) {
                        $sectionName = 'Pertemuan 8: Ujian Tengah Semester (UTS)';
                        $secXml->summary = 'Pelaksanaan Ujian Tengah Semester (UTS).';
                    } elseif ($weekNumber === 16) {
                        $sectionName = 'Pertemuan 16: Ujian Akhir Semester (UAS)';
                        $secXml->summary = 'Pelaksanaan Ujian Akhir Semester (UAS).';
                    } else {
                        $sectionName = 'Pertemuan '.$weekNumber.': Materi Pembelajaran';
                    }
                }

                $secXml->name = $this->xmlEscape($sectionName);

                // Collect assignment/assessment specs from RPS details for this week
                $assignSpecs = [];
                foreach ($weeklyPlans as $plan) {
                    $metodeList = $plan->metode_penilaian;
                    if (is_string($metodeList)) {
                        $decoded = json_decode($metodeList, true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            $metodeList = $decoded;
                        }
                    }
                    if (is_array($metodeList)) {
                        foreach ($metodeList as $mp) {
                            $lbl = trim($mp['label'] ?? '');
                            if (strtolower($lbl) === 'lainnya' && ! empty($mp['custom'])) {
                                $lbl = trim($mp['custom']);
                            }
                            $bbt = (float) ($mp['bobot'] ?? 0);

                            $lblLower = strtolower($lbl);
                            $isKehadiranOnly = (
                                $lblLower === 'hadir' ||
                                $lblLower === 'kehadiran' ||
                                $lblLower === 'presensi'
                            );

                            if (! $isKehadiranOnly && $bbt > 0) {
                                $assignSpecs[] = [
                                    'title' => $lbl.' ('.$bbt.'%)',
                                ];
                            }
                        }
                    }
                }

                if ($version === 'lama') {
                    // For Scalsa Lama: separate attendance, assign, and others to completely remove unused
                    $attendanceIds = [];
                    $assignIds = [];
                    $otherIds = [];

                    foreach ($moduleIds as $mid) {
                        $actNode = $xpath->query("//activity[moduleid='$mid']")->item(0);
                        if ($actNode) {
                            $modname = $xpath->query('modulename', $actNode)->item(0)->nodeValue;
                            if ($modname === 'attendance') {
                                $attendanceIds[] = $mid;
                            } elseif ($modname === 'assign') {
                                $assignIds[] = $mid;
                            } else {
                                $otherIds[] = $mid;
                            }
                        }
                    }

                    // Rename attendance activity
                    if (count($attendanceIds) > 0) {
                        $attId = $attendanceIds[0];
                        $attTitle = 'Daftar Hadir '.$weekNumber;
                        if ($weekNumber === 8 && str_contains(strtolower($sectionName), 'uts')) {
                            $attTitle = 'Daftar Hadir UTS';
                        } elseif ($weekNumber === 16 && str_contains(strtolower($sectionName), 'uas')) {
                            $attTitle = 'Daftar Hadir UAS';
                        }
                        $activityNamesMap[$attId] = $attTitle;

                        for ($i = 1; $i < count($attendanceIds); $i++) {
                            $activitiesToRemove[] = $attendanceIds[$i];
                        }
                    }

                    $keptAssignIds = [];
                    for ($i = 0; $i < count($assignIds); $i++) {
                        $mid = $assignIds[$i];
                        if (isset($assignSpecs[$i])) {
                            $activityNamesMap[$mid] = $assignSpecs[$i]['title'];
                            $keptAssignIds[] = $mid;
                        } else {
                            $activitiesToRemove[] = $mid;
                        }
                    }

                    foreach ($otherIds as $mid) {
                        $activitiesToRemove[] = $mid;
                    }

                    // Update section sequence
                    $newSequenceIds = [];
                    if (count($attendanceIds) > 0) {
                        $newSequenceIds[] = $attendanceIds[0];
                    }
                    foreach ($keptAssignIds as $kaid) {
                        $newSequenceIds[] = $kaid;
                    }
                    $secXml->sequence = implode(',', $newSequenceIds);

                } else {
                    // For Scalsa Baru: keep the hiding logic
                    $attendanceCount = 0;
                    $assignCount = 0;

                    foreach ($moduleIds as $mid) {
                        $actNode = $xpath->query("//activity[moduleid='$mid']")->item(0);
                        if ($actNode) {
                            $modname = $xpath->query('modulename', $actNode)->item(0)->nodeValue;

                            if ($modname === 'attendance') {
                                $attTitle = 'Daftar Hadir '.$weekNumber;
                                if ($weekNumber === 8 && str_contains(strtolower($sectionName), 'uts')) {
                                    $attTitle = 'Daftar Hadir UTS';
                                } elseif ($weekNumber === 16 && str_contains(strtolower($sectionName), 'uas')) {
                                    $attTitle = 'Daftar Hadir UAS';
                                }

                                if ($attendanceCount > 0) {
                                    $attTitle .= ' - Part '.($attendanceCount + 1);
                                }
                                $attendanceCount++;

                                $activityNamesMap[$mid] = $attTitle;
                            } elseif ($modname === 'assign') {
                                if (isset($assignSpecs[$assignCount])) {
                                    $newName = $assignSpecs[$assignCount]['title'];
                                    $activityNamesMap[$mid] = $newName;

                                    // Make visible
                                    $moduleXmlPath = $tempDir."/activities/{$modname}_{$mid}/module.xml";
                                    if (file_exists($moduleXmlPath)) {
                                        $modXmlContent = file_get_contents($moduleXmlPath);
                                        $modXml = new \SimpleXMLElement($modXmlContent);
                                        $modXml->visible = 1;
                                        if (isset($modXml->visibleoncoursepage)) {
                                            $modXml->visibleoncoursepage = 1;
                                        }
                                        if (isset($modXml->visibleold)) {
                                            $modXml->visibleold = 1;
                                        }
                                        file_put_contents($moduleXmlPath, $modXml->asXML());
                                    }
                                } else {
                                    // Hide unused assignment activity
                                    $activityNamesMap[$mid] = (string) $xpath->query("//activity[moduleid='$mid']/title")->item(0)->nodeValue;

                                    $moduleXmlPath = $tempDir."/activities/{$modname}_{$mid}/module.xml";
                                    if (file_exists($moduleXmlPath)) {
                                        $modXmlContent = file_get_contents($moduleXmlPath);
                                        $modXml = new \SimpleXMLElement($modXmlContent);
                                        $modXml->visible = 0;
                                        if (isset($modXml->visibleoncoursepage)) {
                                            $modXml->visibleoncoursepage = 0;
                                        }
                                        if (isset($modXml->visibleold)) {
                                            $modXml->visibleold = 0;
                                        }
                                        file_put_contents($moduleXmlPath, $modXml->asXML());
                                    }
                                }
                                $assignCount++;
                            }
                        }
                    }
                }
            }

            // Write back all modified section XML files and update moodle_backup.xml section titles
            foreach ($sectionFiles as $weekNumber => $secData) {
                file_put_contents($secData['path'], $secData['xml']->asXML());

                $dirPath = dirname($secData['relativePath']);
                $dirPath = str_replace('\\', '/', $dirPath);

                $name = (string) $secData['xml']->name;
                if (! empty($name)) {
                    $moodleSecTitleNode = $xpath->query("//section[directory='$dirPath']/title")->item(0);
                    if ($moodleSecTitleNode) {
                        $moodleSecTitleNode->nodeValue = $this->xmlEscape($name);
                    }
                }
            }

            // Section 0 Specific Summary
            if (isset($sectionFiles[0])) {
                $sec0 = $sectionFiles[0];
                $sec0['xml']->summary = $summaryHtml;
                file_put_contents($sec0['path'], $sec0['xml']->asXML());
            }

            // If version is lama, remove unwanted activities and their corresponding settings from moodle_backup.xml DOM
            if ($version === 'lama') {
                foreach ($activitiesToRemove as $mid) {
                    $nodes = $xpath->query("//activity[moduleid='$mid']");
                    foreach ($nodes as $node) {
                        $node->parentNode->removeChild($node);
                    }

                    $settingNodes = $xpath->query("//setting[contains(name, '$mid')]");
                    foreach ($settingNodes as $snode) {
                        $snode->parentNode->removeChild($snode);
                    }
                }
            }

            // Rename activities in moodle_backup.xml DOM & activity XML files
            foreach ($activityNamesMap as $mid => $newName) {
                $escapedNewName = $this->xmlEscape($newName);
                $nodes = $xpath->query("//activity[moduleid='$mid']/title");
                foreach ($nodes as $node) {
                    $node->nodeValue = $escapedNewName;
                }

                $actNode = $xpath->query("//activity[moduleid='$mid']")->item(0);
                if ($actNode) {
                    $modname = $xpath->query('modulename', $actNode)->item(0)->nodeValue;
                    $xmlFilePath = $tempDir."/activities/{$modname}_{$mid}/{$modname}.xml";

                    if (file_exists($xmlFilePath)) {
                        $actXmlContent = file_get_contents($xmlFilePath);
                        $actXml = new \SimpleXMLElement($actXmlContent);
                        if (isset($actXml->{$modname})) {
                            $actXml->{$modname}->name = $escapedNewName;
                            file_put_contents($xmlFilePath, $actXml->asXML());
                        }
                    }
                }
            }

            // Save modified moodle_backup.xml back
            file_put_contents($moodleBackupXmlPath, $doc->saveXML());

            // Update course/course.xml name, shortname, idnumber, dates, and category
            $courseXmlPath = $tempDir.'/course/course.xml';
            if (file_exists($courseXmlPath)) {
                $courseXml = new \SimpleXMLElement(file_get_contents($courseXmlPath));
                $courseXml->fullname = $this->xmlEscape($fullname);
                $courseXml->shortname = $this->xmlEscape($shortname);
                $courseXml->idnumber = $this->xmlEscape($rps->kode_mk);
                $courseXml->summary = $this->xmlEscape($rps->deskripsi ?? '');
                $courseXml->startdate = $startdate;
                $courseXml->enddate = $enddate;
                if (isset($courseXml->category)) {
                    $courseXml->category->name = $this->xmlEscape($categoryName);
                }
                file_put_contents($courseXmlPath, $courseXml->asXML());
            }

            // Compress using PHP's native PharData
            $tmpTar = storage_path('app/temp_compress_'.uniqid().'.tar');
            if (file_exists($tmpTar)) {
                unlink($tmpTar);
            }
            $tmpGz = $tmpTar.'.gz';
            if (file_exists($tmpGz)) {
                unlink($tmpGz);
            }

            $pharCompress = new \PharData($tmpTar);

            $dirIter = new \RecursiveDirectoryIterator($tempDir, \RecursiveDirectoryIterator::SKIP_DOTS);
            foreach (new \RecursiveIteratorIterator($dirIter) as $fileInfo) {
                $filePath = $fileInfo->getPathname();
                $relativePath = str_replace([$tempDir.'/', $tempDir.'\\'], '', $filePath);
                $relativePath = str_replace('\\', '/', $relativePath);

                $shouldSkip = false;
                if ($version === 'lama') {
                    foreach ($activitiesToRemove as $mid) {
                        if (str_contains($relativePath, 'activities/') && (str_contains($relativePath, '_'.$mid.'/') || str_contains($relativePath, '_'.$mid.'\\') || str_ends_with($relativePath, '_'.$mid))) {
                            $shouldSkip = true;
                            break;
                        }
                    }
                }

                if (! $shouldSkip) {
                    $pharCompress->addFile($filePath, $relativePath);
                }
            }
            unset($pharCompress);

            // Re-open to compress
            $pharCompress = new \PharData($tmpTar);
            $pharCompress->compress(\Phar::GZ);
            unset($pharCompress);

            // Clean up temporary directory and uncompressed tar
            File::deleteDirectory($tempDir);
            if (file_exists($tmpTar)) {
                unlink($tmpTar);
            }

            // Rename the generated gz to the target $tmpFile
            if (file_exists($tmpFile)) {
                unlink($tmpFile);
            }
            rename($tmpGz, $tmpFile);

            $downloadName = 'Backup_Moodle_'.str_replace('/', '_', $rps->kode_mk).'.mbz';

            return response()->download($tmpFile, $downloadName)->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            if (file_exists($tempDir)) {
                File::deleteDirectory($tempDir);
            }
            if (file_exists($tmpFile)) {
                unlink($tmpFile);
            }

            return redirect()->back()->with('error', 'Gagal memproses file backup: '.$e->getMessage());
        }
    }

    public function generateExcelNilaiPanjang(Request $request, $id)
    {
        $rps = Rps::with([
            'mataKuliah',
            'details' => function ($q) {
                $q->orderBy('minggu')->orderBy('pertemuan');
            },
        ])->findOrFail($id);

        $this->authorize('view', $rps);

        $prodi = Prodi::current();
        $prodiName = $prodi?->nama_prodi ?? 'S1 Informatika';
        $prodiKode = $prodi?->kode_prodi ?? 'INF-S1';

        $angkatan = $request->query('angkatan');
        $mahasiswaList = collect();
        if ($angkatan) {
            $mahasiswaList = Mahasiswa::query()
                ->where('angkatan', $angkatan)
                ->where(function ($sub) use ($prodiName, $prodiKode) {
                    $sub->where('prodi', $prodiName)
                        ->orWhere('prodi', $prodiKode)
                        ->orWhere('prodi', 'like', '%'.$prodiName.'%');
                })
                ->orderBy('nim')
                ->get();
        }
        if ($mahasiswaList->isEmpty()) {
            $records = [
                (object) [
                    'nim' => '230101001',
                    'nama' => 'Budi Santoso',
                    'prodi' => $prodiName,
                ],
            ];
        } else {
            $records = $mahasiswaList;
        }

        $headers = [
            'No',
            'Nim',
            'Nama Lengkap',
            'Jurusan',
        ];

        $getExcelColumnLetter = function ($colNumber) {
            $letter = '';
            while ($colNumber > 0) {
                $modulo = ($colNumber - 1) % 26;
                $letter = chr(65 + $modulo).$letter;
                $colNumber = (int) (($colNumber - $modulo) / 26);
            }

            return $letter;
        };

        $getGradeCategory = function ($label) use ($prodiName) {
            $lbl = strtolower(trim($label));
            if ($prodiName === 'S1 Farmasi' || $prodiName === 'Profesi Apoteker') {
                if (preg_match('/partisipasi/i', $lbl)) {
                    return 'Kehadiran';
                }
                if (preg_match('/ujian teori/i', $lbl)) {
                    return 'UTS';
                }
                if (preg_match('/unjuk kerja/i', $lbl)) {
                    return 'UAS';
                }
                if (preg_match('/ujian praktik/i', $lbl)) {
                    return 'Praktik';
                }
            }
            if (preg_match('/hadir|kehadiran|partisipasi|keaktifan/i', $lbl)) {
                return 'Kehadiran';
            }
            if (preg_match('/tugas|mandiri|kelompok|studi kasus/i', $lbl)) {
                return 'Tugas';
            }
            if (preg_match('/quiz|kuis|kuiz/i', $lbl)) {
                return 'Quiz';
            }
            if (preg_match('/praktik|praktikum|unjuk kerja|tes lisan/i', $lbl)) {
                return 'Praktik';
            }
            if (preg_match('/uts|tengah semester|evaluasi 1/i', $lbl)) {
                return 'UTS';
            }
            if (preg_match('/uas|akhir semester|evaluasi 2/i', $lbl)) {
                return 'UAS';
            }
            if (str_contains($lbl, 'tugas')) {
                return 'Tugas';
            }
            if (str_contains($lbl, 'prakt')) {
                return 'Praktik';
            }
            if (str_contains($lbl, 'quiz') || str_contains($lbl, 'kuis')) {
                return 'Quiz';
            }

            return 'Tugas';
        };

        $dynamicColumns = [];
        $colIndex = 5; // dynamic columns start at Column E
        foreach ($rps->details as $detail) {
            $metodeList = $detail->metode_penilaian;
            if (is_string($metodeList)) {
                $metodeList = json_decode($metodeList, true) ?: [];
            }
            if (is_array($metodeList)) {
                foreach ($metodeList as $mp) {
                    $bobot = (float) ($mp['bobot'] ?? 0);
                    if ($bobot > 0) {
                        $label = trim($mp['custom'] ?: ($mp['label'] ?? ''));
                        if (empty($label)) {
                            continue;
                        }
                        $pertemuanVal = trim($detail->pertemuan ?? '');
                        if ($pertemuanVal !== '') {
                            $pLabel = is_numeric($pertemuanVal) ? 'P'.$pertemuanVal : preg_replace('/pertemuan\s*/i', 'P', $pertemuanVal);
                            $colHeader = "{$label} ({$bobot}%) - {$pLabel}";
                        } else {
                            $colHeader = "{$label} ({$bobot}%)";
                        }

                        $letter = $getExcelColumnLetter($colIndex);
                        $category = $getGradeCategory($label);

                        $dynamicColumns[] = [
                            'header' => $colHeader,
                            'bobot' => $bobot,
                            'letter' => $letter,
                            'category' => $category,
                        ];

                        $colIndex++;
                    }
                }
            }
        }

        foreach ($dynamicColumns as $col) {
            $headers[] = $col['header'];
        }

        // Group by category to find column letters and their weights (bobot)
        $categoryCols = [
            'Kehadiran' => [],
            'Tugas' => [],
            'Quiz' => [],
            'Praktik' => [],
            'UTS' => [],
            'UAS' => [],
        ];

        foreach ($dynamicColumns as $col) {
            $cat = $col['category'];
            if (isset($categoryCols[$cat])) {
                $categoryCols[$cat][] = [
                    'letter' => $col['letter'],
                    'bobot' => $col['bobot'],
                ];
            }
        }

        // Recap headers placed at the end of the sheet
        $headers[] = 'Kehadiran';
        $headers[] = 'Tugas';
        $headers[] = 'Quiz';
        $headers[] = 'Praktik';
        $headers[] = 'Uts';
        $headers[] = 'Uas';
        $headers[] = 'Nilai Akhir';
        $headers[] = 'Nilai Huruf';

        // Create style objects for column categories
        $styleIdentity = (new Style)
            ->setBackgroundColor('FFE2E8F0') // Soft Gray (tailwind slate-200)
            ->setFontBold();

        $styleKehadiran = (new Style)
            ->setBackgroundColor('FFE9D8FD') // Soft Purple (tailwind purple-100)
            ->setFontBold();

        $styleTugas = (new Style)
            ->setBackgroundColor('FFE0F2FE') // Soft Blue (tailwind sky-100)
            ->setFontBold();

        $styleQuiz = (new Style)
            ->setBackgroundColor('FFFEF3C7') // Soft Amber (tailwind amber-100)
            ->setFontBold();

        $stylePraktik = (new Style)
            ->setBackgroundColor('FFD1FAE5') // Soft Green (tailwind emerald-100)
            ->setFontBold();

        $styleUTS = (new Style)
            ->setBackgroundColor('FFE0E7FF') // Soft Indigo (tailwind indigo-100)
            ->setFontBold();

        $styleUAS = (new Style)
            ->setBackgroundColor('FFFCE7F3') // Soft Pink (tailwind pink-100)
            ->setFontBold();

        $styleFinal = (new Style)
            ->setBackgroundColor('FFFEF08A') // Soft Yellow (tailwind yellow-100)
            ->setFontBold();

        $columnStyles = [];

        // Apply identity style to first 4 columns (index 0 to 3)
        for ($i = 0; $i < 4; $i++) {
            $columnStyles[$i] = $styleIdentity;
        }

        // Apply style to dynamic columns (from index 4 to 4 + count($dynamicColumns) - 1)
        foreach ($dynamicColumns as $idx => $col) {
            $cat = $col['category'];
            $colStyle = $styleIdentity;
            if ($cat === 'Kehadiran') {
                $colStyle = $styleKehadiran;
            } elseif ($cat === 'Tugas') {
                $colStyle = $styleTugas;
            } elseif ($cat === 'Quiz') {
                $colStyle = $styleQuiz;
            } elseif ($cat === 'Praktik') {
                $colStyle = $stylePraktik;
            } elseif ($cat === 'UTS') {
                $colStyle = $styleUTS;
            } elseif ($cat === 'UAS') {
                $colStyle = $styleUAS;
            }
            $columnStyles[4 + $idx] = $colStyle;
        }

        // Apply style to recap columns (starting at index 4 + count($dynamicColumns))
        $dynamicCount = count($dynamicColumns);
        $startRecap = 4 + $dynamicCount;
        $columnStyles[$startRecap] = $styleKehadiran;
        $columnStyles[$startRecap + 1] = $styleTugas;
        $columnStyles[$startRecap + 2] = $styleQuiz;
        $columnStyles[$startRecap + 3] = $stylePraktik;
        $columnStyles[$startRecap + 4] = $styleUTS;
        $columnStyles[$startRecap + 5] = $styleUAS;
        $columnStyles[$startRecap + 6] = $styleFinal;
        $columnStyles[$startRecap + 7] = $styleFinal;

        $tempFile = tempnam(sys_get_temp_dir(), 'export_').'.xlsx';
        $writer = new Writer;

        // Configure column widths
        $options = $writer->getOptions();
        $options->setColumnWidth(8, 1);   // No
        $options->setColumnWidth(15, 2);  // Nim
        $options->setColumnWidth(30, 3);  // Nama Lengkap
        $options->setColumnWidth(25, 4);  // Jurusan

        if ($dynamicCount > 0) {
            $options->setColumnWidthForRange(25, 5, 4 + $dynamicCount);
        }

        // 8 recap columns (Kehadiran to Nilai Huruf)
        $options->setColumnWidthForRange(15, 5 + $dynamicCount, 12 + $dynamicCount);

        $writer->openToFile($tempFile);

        $writer->addRow(Row::fromValuesWithStyles($headers, null, $columnStyles));

        $getCategoryFormula = function ($category, $rowNum) use ($categoryCols) {
            $cols = $categoryCols[$category] ?? [];
            if (empty($cols)) {
                return '=0';
            }
            if (count($cols) === 1) {
                return '='.$cols[0]['letter'].$rowNum;
            }
            $sumParts = [];
            $totalWeight = 0;
            foreach ($cols as $c) {
                $sumParts[] = $c['letter'].$rowNum.'*'.$c['bobot'];
                $totalWeight += $c['bobot'];
            }
            $weightedSum = implode('+', $sumParts);
            $denom = $totalWeight > 0 ? $totalWeight : 1;

            return '=('.$weightedSum.')/'.$denom;
        };

        $getNilaiAkhirFormula = function ($rowNum) use ($dynamicColumns) {
            if (empty($dynamicColumns)) {
                return '=0';
            }
            $sumParts = [];
            $totalWeight = 0;
            foreach ($dynamicColumns as $col) {
                $sumParts[] = $col['letter'].$rowNum.'*'.$col['bobot'];
                $totalWeight += $col['bobot'];
            }
            $weightedSum = implode('+', $sumParts);
            $denom = $totalWeight > 0 ? $totalWeight : 100;

            return '=('.$weightedSum.')/'.$denom;
        };

        $getNilaiHurufFormula = function ($rowNum) use ($getExcelColumnLetter, $dynamicCount) {
            $nilaiAkhirLetter = $getExcelColumnLetter(11 + $dynamicCount);
            $colRef = $nilaiAkhirLetter.$rowNum;

            return '=IF('.$colRef.'>=80,"A",IF('.$colRef.'>=75,"A-",IF('.$colRef.'>=70,"B+",IF('.$colRef.'>=65,"B",IF('.$colRef.'>=60,"B-",IF('.$colRef.'>=55,"C+",IF('.$colRef.'>=50,"C",IF('.$colRef.'>=45,"C-",IF('.$colRef.'>=40,"D+",IF('.$colRef.'>=30,"D","E"))))))))))';
        };

        foreach ($records as $index => $mhs) {
            $currentRowNum = 2 + $index;
            $rowValues = [
                $index + 1,
                $mhs->nim,
                $mhs->nama,
                $mhs->prodi ?? '',
            ];

            foreach ($dynamicColumns as $col) {
                if ($index === 0) {
                    $cat = $col['category'];
                    if ($cat === 'Kehadiran') {
                        $rowValues[] = 85;
                    } elseif ($cat === 'Tugas') {
                        $rowValues[] = 80;
                    } elseif ($cat === 'Quiz') {
                        $rowValues[] = 75;
                    } elseif ($cat === 'Praktik') {
                        $rowValues[] = 90;
                    } elseif ($cat === 'UTS') {
                        $rowValues[] = 80;
                    } elseif ($cat === 'UAS') {
                        $rowValues[] = 85;
                    } else {
                        $rowValues[] = 80;
                    }
                } else {
                    $rowValues[] = '';
                }
            }

            $rowValues[] = $getCategoryFormula('Kehadiran', $currentRowNum);
            $rowValues[] = $getCategoryFormula('Tugas', $currentRowNum);
            $rowValues[] = $getCategoryFormula('Quiz', $currentRowNum);
            $rowValues[] = $getCategoryFormula('Praktik', $currentRowNum);
            $rowValues[] = $getCategoryFormula('UTS', $currentRowNum);
            $rowValues[] = $getCategoryFormula('UAS', $currentRowNum);
            $rowValues[] = $getNilaiAkhirFormula($currentRowNum);
            $rowValues[] = $getNilaiHurufFormula($currentRowNum);

            $writer->addRow(Row::fromValues($rowValues));
        }
        $writer->close();

        $fileName = 'Format_Nilai_Panjang_'.str_replace('/', '_', $rps->kode_mk).'.xlsx';

        return response()->download($tempFile, $fileName)->deleteFileAfterSend(true);
    }

    public function generateKelengkapanPdf($id)
    {
        $rps = Rps::with([
            'mataKuliah',
            'koordinator.profil',
            'pengampu.profil',
        ])->findOrFail($id);

        $this->authorize('view', $rps);

        $kurikulumId = $rps->mataKuliah?->kurikulum_id;
        $prodi = Prodi::current();
        $fakultasId = $prodi?->fakultas_id ?? Fakultas::current()?->id;
        $prodiName = $prodi?->nama_prodi ?? 'S1 Informatika';
        $prodiKode = $prodi?->kode_prodi ?? 'INF-S1';

        // A.1 Cover
        $cover = true;

        // A.2 Visi & Misi Univ
        $visiMisiUniv = VisiMisi::where('tipe', 'Universitas')
            ->whereNotNull('visi')->where('visi', '!=', '')
            ->exists();

        // A.3 Visi & Misi Fak
        $visiMisiFak = VisiMisi::where('tipe', 'Fakultas')
            ->when($fakultasId, fn ($q) => $q->where('fakultas_id', $fakultasId))
            ->whereNotNull('visi')->where('visi', '!=', '')
            ->exists();

        // A.4 Visi & Misi Prodi
        $visiMisiProdi = VisiMisi::where('tipe', 'Prodi')
            ->whereNotNull('visi')->where('visi', '!=', '')
            ->exists();

        // A.5 Identitas Mata Kuliah
        $identitasMk = false;
        if ($rps->mataKuliah) {
            $identitasMk = ! empty($rps->mataKuliah->kode_mk) && ! empty($rps->mataKuliah->nama_mk) && $rps->mataKuliah->sks > 0 && $rps->mataKuliah->smt > 0;
        }

        // A.6 Pengesahan (will be set below)
        $pengesahan = false;

        // A.7.a CPL
        $cpl = CplMk::where('kode_mk', $rps->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->exists();

        // A.7.b CPMK
        $cpmk = PemetaanMkCplCpmk::where('kode_mk', $rps->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->exists()
            || RelasiCapaian::where('kode_mk', $rps->kode_mk)
                ->whereNotNull('kode_cpmk')->where('kode_cpmk', '!=', '')
                ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                ->exists()
            || MetodePenilaian::where('kode_mk', $rps->kode_mk)
                ->whereNotNull('kode_cpmk')->where('kode_cpmk', '!=', '')
                ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                ->exists();

        // A.7.c Sub-CPMK
        $subCpmk = RelasiCapaian::where('kode_mk', $rps->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->exists();

        // A.7.d Korelasi CPMK terhadap CPL
        $korelasi = PemetaanMkCplCpmk::where('kode_mk', $rps->kode_mk)
            ->whereNotNull('kode_cpl')->where('kode_cpl', '!=', '')
            ->whereNotNull('kode_cpmk')->where('kode_cpmk', '!=', '')
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->exists()
            || RelasiCapaian::where('kode_mk', $rps->kode_mk)
                ->whereNotNull('kode_cpl')->where('kode_cpl', '!=', '')
                ->whereNotNull('kode_cpmk')->where('kode_cpmk', '!=', '')
                ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                ->exists();

        // A.8 Penilaian
        $penilaian = MetodePenilaian::where('kode_mk', $rps->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->exists();

        // A.9 Deskripsi Mata Kuliah
        $deskripsi = ! empty($rps->deskripsi) || ! empty($rps->mataKuliah?->deskripsi);

        // A.10 Uraian Bahan Kajian
        $hasBahanKajianArray = is_array($rps->bahan_kajian) && count(array_filter($rps->bahan_kajian, fn ($bk) => ! empty(trim(strip_tags((string) $bk))))) > 0;
        $hasDetailsMaterials = $rps->details()->whereNotNull('pustaka')->where('pustaka', '!=', '')->exists();
        $hasBkMk = BkMk::where('kode_mk', $rps->kode_mk)->exists();

        $bahanKajian = $hasBahanKajianArray || $hasDetailsMaterials || $hasBkMk;

        // A.11 Pustaka
        $pustaka = is_array($rps->pustaka) && count($rps->pustaka) > 0;

        // A.12 Daftar Dosen Pengampu
        $dosen = $rps->pengampu()->exists();

        // A.13 Rancangan Pembelajaran Semester
        $rancangan = $rps->details()->exists();

        // A.14 Rancangan Tugas
        $tugas = $rps->tugas()->exists();

        // A.15 Rancangan Soal Ujian
        $ujian = $rps->ujian()->exists();

        $isOthersComplete = $cover && $visiMisiUniv && $visiMisiFak && $visiMisiProdi && $identitasMk
            && $cpl && $cpmk && $subCpmk && $korelasi && $penilaian && $deskripsi
            && $bahanKajian && $pustaka && $dosen && $rancangan && $tugas && $ujian && (bool) $rps->distribusi_scalsa;

        $pengesahan = $isOthersComplete || (bool) $rps->konfirmasi_kaprodi;

        $details = [
            'cover' => $cover,
            'visiMisiUniv' => $visiMisiUniv,
            'visiMisiFak' => $visiMisiFak,
            'visiMisiProdi' => $visiMisiProdi,
            'identitasMk' => $identitasMk,
            'pengesahan' => $pengesahan,
            'cpl' => $cpl,
            'cpmk' => $cpmk,
            'subCpmk' => $subCpmk,
            'korelasi' => $korelasi,
            'penilaian' => $penilaian,
            'deskripsi' => $deskripsi,
            'bahanKajian' => $bahanKajian,
            'pustaka' => $pustaka,
            'dosen' => $dosen,
            'rancangan' => $rancangan,
            'tugas' => $tugas,
            'ujian' => $ujian,
        ];

        // Fetch Kaprodi for single prodi
        $kaprodiUser = User::where('role', 'Kaprodi')
            ->whereHas('profil', function ($query) use ($prodiName, $prodiKode) {
                $query->where('prodi', $prodiName)
                    ->orWhere('prodi', $prodiKode);
            })->first()
            ?? User::where('role', 'Kaprodi')->first();

        $kaprodiName = $kaprodiUser ? trim(($kaprodiUser->profil?->gelar_depan ? $kaprodiUser->profil->gelar_depan.' ' : '').$kaprodiUser->name.($kaprodiUser->profil?->gelar_belakang ? ', '.$kaprodiUser->profil->gelar_belakang : '')) : null;
        $kaprodiNidn = $kaprodiUser?->profil?->nidn;

        // Approval log date
        $approvalLog = $rps->reviewLogs()->where('status', 'Disetujui')->latest()->first();
        $tglPengesahan = $approvalLog ? $approvalLog->created_at->translatedFormat('d F Y') : date('d F Y');

        $tglDibuat = $rps->created_at ? $rps->created_at->translatedFormat('d F Y') : date('d F Y');

        $pdf = Pdf::loadView('pdf.kelengkapan-pdf', compact('rps', 'prodi', 'details', 'kaprodiName', 'kaprodiNidn', 'tglPengesahan', 'tglDibuat'));
        $pdf->setPaper('a4', 'portrait');

        return $pdf->download('Kelengkapan_RPS_'.str_replace('/', '_', $rps->kode_mk).'.pdf');
    }

    /**
     * Safely sanitize and encode text for XML node/property assignment in Moodle MBZ.
     */
    private function xmlEscape(?string $str): string
    {
        if ($str === null || $str === '') {
            return '';
        }

        // 1. Decode any legacy HTML entities to UTF-8 to prevent double-encoding (&amp;amp;)
        $decoded = html_entity_decode($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // 2. Escape XML special characters (& -> &amp;, < -> &lt;, > -> &gt;, " -> &quot;, ' -> &apos;)
        return htmlspecialchars($decoded, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /**
     * Helper method to recursively copy a directory.
     */
    private function copyDirectory(string $src, string $dst): void
    {
        $dir = opendir($src);
        @mkdir($dst, 0755, true);
        while (false !== ($file = readdir($dir))) {
            if ($file !== '.' && $file !== '..') {
                if (is_dir($src.'/'.$file)) {
                    $this->copyDirectory($src.'/'.$file, $dst.'/'.$file);
                } else {
                    copy($src.'/'.$file, $dst.'/'.$file);
                }
            }
        }
        closedir($dir);
    }
}
