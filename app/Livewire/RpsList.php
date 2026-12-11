<?php

namespace App\Livewire;

use App\Models\BkMk;
use App\Models\CplMk;
use App\Models\Fakultas;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\MetodePenilaian;
use App\Models\PemetaanMkCplCpmk;
use App\Models\Prodi;
use App\Models\RelasiCapaian;
use App\Models\Rps;
use App\Models\RpsReviewLog;
use App\Models\User;
use App\Models\VisiMisi;
use App\Services\RpsDocxImporter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Throwable;

class RpsList extends Component
{
    use WithFileUploads, WithPagination;

    public string $search = '';

    public string $sortBy = 'created_at';

    public string $sortDirection = 'desc';

    public string $perPage = '10';

    public string $filterTahunAjaran = '';

    public string $filterStatus = '';

    public bool $showDetailModal = false;

    public ?int $selectedRpsId = null;

    // Duplication properties
    public bool $showDuplicateModal = false;

    public ?int $duplicateSourceId = null;

    public string $duplicateTahunAjaran = '';

    public string $duplicateKodeMk = '';

    public ?int $duplicateKoordinatorId = null;

    // Rejection / Confirmation properties
    public bool $showKonfirmasiModal = false;

    public ?int $konfirmasiRpsId = null;

    public string $konfirmasiStatus = 'Pending';

    public string $konfirmasiCatatan = '';

    public bool $showHistoryModal = false;

    public $historyRps = null;

    public bool $showKelengkapanModal = false;

    public $kelengkapanRps = null;

    public array $kelengkapanDetails = [];

    public bool $isKelengkapanLengkap = false;

    // Download properties
    public bool $showDownloadModal = false;

    public ?int $downloadRpsId = null;

    public string $downloadAngkatan = '';

    public array $angkatanList = [];

    // Upload & Import RPS DOCX properties
    public bool $showUploadDocxModal = false;

    public $docxFile = null;

    public string $docxTahunAjaran = '2026/2027';

    public string $docxKodeMk = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'sortBy' => ['except' => 'created_at'],
        'sortDirection' => ['except' => 'desc'],
        'perPage' => ['except' => '10'],
        'filterTahunAjaran' => ['except' => ''],
        'filterStatus' => ['except' => ''],
    ];

    public function mount(): void {}

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingSortBy(): void
    {
        $this->resetPage();
    }

    public function updatingSortDirection(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function updatingFilterTahunAjaran(): void
    {
        $this->resetPage();
    }

    public function viewDetail(int $id): void
    {
        $this->selectedRpsId = $id;
        $this->showDetailModal = true;
    }

    public function closeDetailModal(): void
    {
        $this->showDetailModal = false;
        $this->selectedRpsId = null;
    }

    public function deleteRps(int $id): void
    {
        $rps = Rps::find($id);
        if ($rps) {
            if (! auth()->user()->canEditOrDeleteRps($rps)) {
                session()->flash('error', 'Aksi hapus RPS hanya bisa dilakukan oleh admin, dosen koordinator, kaprodi, sekprodi, dan dekan.');

                return;
            }
            $rps->delete();
            session()->flash('message', 'RPS berhasil dihapus.');
        }
    }

    public function showDuplicateForm(int $id): void
    {
        $rps = Rps::find($id);
        if (! $rps) {
            session()->flash('error', 'RPS tidak ditemukan.');

            return;
        }

        $this->duplicateSourceId = $id;
        $this->duplicateTahunAjaran = $rps->tahun_ajaran ?: '2025/2026';
        $this->duplicateKodeMk = $rps->kode_mk;
        $this->duplicateKoordinatorId = $rps->koordinator_id;
        $this->showDuplicateModal = true;
    }

    public function closeDuplicateModal(): void
    {
        $this->showDuplicateModal = false;
        $this->reset(['duplicateSourceId', 'duplicateTahunAjaran', 'duplicateKodeMk', 'duplicateKoordinatorId']);
    }

    public function saveDuplicate(): void
    {
        $this->validate([
            'duplicateTahunAjaran' => 'required|string',
            'duplicateKodeMk' => 'required|string',
            'duplicateKoordinatorId' => 'required|integer',
        ], [
            'duplicateTahunAjaran.required' => 'Tahun Ajaran wajib diisi.',
            'duplicateKodeMk.required' => 'Mata Kuliah wajib diisi.',
            'duplicateKoordinatorId.required' => 'Dosen Koordinator wajib diisi.',
        ]);

        $rps = Rps::with(['pengampu', 'details', 'tugas', 'ujian'])->find($this->duplicateSourceId);

        if (! $rps) {
            session()->flash('error', 'RPS sumber tidak ditemukan.');
            $this->showDuplicateModal = false;

            return;
        }

        try {
            DB::transaction(function () use ($rps) {
                // Replicate base RPS record
                $newRps = $rps->replicate();
                $newRps->tahun_ajaran = $this->duplicateTahunAjaran;
                $newRps->kode_mk = $this->duplicateKodeMk;
                $newRps->koordinator_id = $this->duplicateKoordinatorId;
                $newRps->save();

                // Duplicate many-to-many lecturers (pengampu)
                $newRps->pengampu()->sync($rps->pengampu->pluck('id'));

                // Duplicate weekly plans (details)
                foreach ($rps->details as $detail) {
                    $newDetail = $detail->replicate();
                    $newDetail->rps_id = $newRps->id;
                    $newDetail->save();
                }

                // Duplicate assignment plans (tugas)
                foreach ($rps->tugas as $tugas) {
                    $newTugas = $tugas->replicate();
                    $newTugas->rps_id = $newRps->id;
                    $newTugas->save();
                }

                // Duplicate exam designs (ujian)
                foreach ($rps->ujian as $ujian) {
                    $newUjian = $ujian->replicate();
                    $newUjian->rps_id = $newRps->id;
                    $newUjian->save();
                }
            });

            session()->flash('message', 'RPS berhasil disalin dengan data baru.');
            $this->showDuplicateModal = false;
            $this->reset(['duplicateSourceId', 'duplicateTahunAjaran', 'duplicateKodeMk', 'duplicateKoordinatorId']);
        } catch (\Exception $e) {
            session()->flash('error', 'Gagal menyalin RPS: '.$e->getMessage());
        }
    }

    private function canConfirmRps(Rps $rps): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if ((int) $user->level === 1) {
            return true;
        }

        $verifikatInfo = $rps->getVerifikatorInfo();
        if ($verifikatInfo['role'] === 'dekan') {
            return $user->isDekan();
        }

        return $user->isStrictKaprodi() || $user->isDekan();
    }

    public function toggleKonfirmasi(int $id): void
    {
        $rps = Rps::find($id);
        if (! $rps) {
            return;
        }

        if (! $this->canConfirmRps($rps)) {
            $verifikatInfo = $rps->getVerifikatorInfo();
            $label = $verifikatInfo['role'] === 'dekan' ? 'Dekan' : 'Kaprodi';
            session()->flash('error', "Hanya {$label} yang dapat melakukan konfirmasi RPS ini.");

            return;
        }

        $rps->konfirmasi_kaprodi = ! $rps->konfirmasi_kaprodi;
        $rps->status_konfirmasi = $rps->konfirmasi_kaprodi ? 'Disetujui' : 'Pending';
        $rps->catatan_revisi = null;
        $rps->save();

        // Log review history
        RpsReviewLog::create([
            'rps_id' => $rps->id,
            'user_id' => auth()->user()->id,
            'status' => $rps->status_konfirmasi,
            'catatan' => null,
        ]);

        session()->flash('message', $rps->konfirmasi_kaprodi ? 'RPS berhasil dikonfirmasi.' : 'Konfirmasi RPS dibatalkan.');
    }

    public function openKonfirmasiModal(int $id): void
    {
        $rps = Rps::find($id);
        if (! $rps) {
            return;
        }

        if (! $this->canConfirmRps($rps)) {
            $verifikatInfo = $rps->getVerifikatorInfo();
            $label = $verifikatInfo['role'] === 'dekan' ? 'Dekan' : 'Kaprodi';
            session()->flash('error', "Hanya {$label} yang dapat melakukan konfirmasi RPS ini.");

            return;
        }

        $this->konfirmasiRpsId = $id;
        $this->konfirmasiStatus = $rps->status_konfirmasi ?: ($rps->konfirmasi_kaprodi ? 'Disetujui' : 'Pending');
        $this->konfirmasiCatatan = $rps->catatan_revisi ?: '';
        $this->showKonfirmasiModal = true;
    }

    public function closeKonfirmasiModal(): void
    {
        $this->showKonfirmasiModal = false;
        $this->reset(['konfirmasiRpsId', 'konfirmasiStatus', 'konfirmasiCatatan']);
    }

    public function saveKonfirmasi(): void
    {
        $rps = Rps::find($this->konfirmasiRpsId);
        if (! $rps) {
            return;
        }

        if (! $this->canConfirmRps($rps)) {
            $verifikatInfo = $rps->getVerifikatorInfo();
            $label = $verifikatInfo['role'] === 'dekan' ? 'Dekan' : 'Kaprodi';
            session()->flash('error', "Hanya {$label} yang dapat melakukan konfirmasi RPS ini.");

            return;
        }

        $this->validate([
            'konfirmasiStatus' => 'required|in:Pending,Disetujui,Ditolak,Sudah Direvisi',
            'konfirmasiCatatan' => 'required_if:konfirmasiStatus,Ditolak|nullable|string',
        ], [
            'konfirmasiCatatan.required_if' => 'Catatan revisi wajib diisi jika status ditolak.',
        ]);

        $rps->status_konfirmasi = $this->konfirmasiStatus;
        $rps->catatan_revisi = $this->konfirmasiStatus === 'Ditolak' ? $this->konfirmasiCatatan : null;
        $rps->konfirmasi_kaprodi = $this->konfirmasiStatus === 'Disetujui';
        $rps->save();

        // Log review history
        RpsReviewLog::create([
            'rps_id' => $rps->id,
            'user_id' => auth()->user()->id,
            'status' => $this->konfirmasiStatus,
            'catatan' => $this->konfirmasiStatus === 'Ditolak' ? $this->konfirmasiCatatan : null,
        ]);

        session()->flash('message', 'Konfirmasi status RPS berhasil disimpan.');
        $this->closeKonfirmasiModal();
    }

    public function openDownloadModal(int $id): void
    {
        $this->downloadRpsId = $id;
        $this->showDownloadModal = true;
        $this->angkatanList = Mahasiswa::query()
            ->whereNotNull('angkatan')
            ->where('angkatan', '!=', '')
            ->distinct()
            ->orderBy('angkatan', 'desc')
            ->pluck('angkatan')
            ->toArray();

        if (count($this->angkatanList) > 0) {
            $this->downloadAngkatan = $this->angkatanList[0];
        } else {
            $this->downloadAngkatan = '';
        }
    }

    public function closeDownloadModal(): void
    {
        $this->showDownloadModal = false;
        $this->reset(['downloadRpsId', 'downloadAngkatan', 'angkatanList']);
    }

    public function downloadFormat()
    {
        $this->validate([
            'downloadAngkatan' => 'required',
        ]);

        $this->showDownloadModal = false;

        return redirect()->route('rps.excel-nilai-panjang', [
            'id' => $this->downloadRpsId,
            'angkatan' => $this->downloadAngkatan,
        ]);
    }

    public function openHistoryModal(int $rpsId): void
    {
        $this->historyRps = Rps::with(['reviewLogs.user.profil', 'mataKuliah'])->find($rpsId);
        $this->showHistoryModal = true;
    }

    public function closeHistoryModal(): void
    {
        $this->showHistoryModal = false;
        $this->historyRps = null;
    }

    public function openKelengkapanModal(int $rpsId): void
    {
        $this->kelengkapanRps = Rps::with(['mataKuliah', 'pengampu'])->findOrFail($rpsId);
        $this->calculateKelengkapan($this->kelengkapanRps);
        $this->showKelengkapanModal = true;
    }

    public function closeKelengkapanModal(): void
    {
        $this->showKelengkapanModal = false;
        $this->kelengkapanRps = null;
        $this->kelengkapanDetails = [];
    }

    public function toggleDistribusiScalsa(): void
    {
        if ((int) auth()->user()->level !== 1 && ! auth()->user()->isKaprodiOrSetara()) {
            session()->flash('error', 'Hanya Kaprodi yang dapat mengubah status distribusi SCALSA.');

            return;
        }

        if ($this->kelengkapanRps) {
            $this->kelengkapanRps->distribusi_scalsa = ! $this->kelengkapanRps->distribusi_scalsa;
            $this->kelengkapanRps->save();
            $this->calculateKelengkapan($this->kelengkapanRps);
        }
    }

    public function calculateKelengkapan(Rps $rps): void
    {
        $kurikulumId = $rps->mataKuliah?->kurikulum_id;

        // A.1 Cover
        $cover = true;

        // A.2 Visi & Misi Univ
        $visiMisiUniv = VisiMisi::where('tipe', 'Universitas')
            ->whereNotNull('visi')->where('visi', '!=', '')
            ->exists();

        // A.3 Visi & Misi Fak
        $prodi = Prodi::current();
        $fakultasId = $prodi?->fakultas_id ?? Fakultas::current()?->id;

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

        // A.6 Pengesahan
        $pengesahan = (bool) $rps->konfirmasi_kaprodi;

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

        if ($isOthersComplete && ! $rps->konfirmasi_kaprodi) {
            $rps->konfirmasi_kaprodi = true;
            $rps->status_konfirmasi = 'Disetujui';
            $rps->catatan_revisi = null;
            $rps->save();

            // Log review history
            RpsReviewLog::create([
                'rps_id' => $rps->id,
                'user_id' => auth()->user() ? auth()->user()->id : $rps->koordinator_id,
                'status' => 'Disetujui',
                'catatan' => 'Otomatis disetujui karena semua komponen RPS lengkap',
            ]);

            $pengesahan = true;
        }

        $this->kelengkapanDetails = [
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

        $this->isKelengkapanLengkap = ! in_array(false, $this->kelengkapanDetails, true) && (bool) $rps->distribusi_scalsa;
    }

    public function openUploadDocxModal(): void
    {
        $this->reset(['docxFile', 'docxKodeMk']);
        $this->docxTahunAjaran = $this->filterTahunAjaran !== '' ? $this->filterTahunAjaran : '2026/2027';
        $this->resetErrorBag();
        $this->showUploadDocxModal = true;
    }

    public function closeUploadDocxModal(): void
    {
        $this->showUploadDocxModal = false;
        $this->reset(['docxFile', 'docxKodeMk']);
    }

    public function importDocxRps(RpsDocxImporter $importer): void
    {
        $this->validate([
            'docxFile' => 'required|file|mimes:docx,zip|max:15360',
            'docxTahunAjaran' => 'required|string|max:20',
            'docxKodeMk' => 'nullable|string|max:50',
        ], [
            'docxFile.required' => 'Pilih berkas RPS (.docx) terlebih dahulu.',
            'docxFile.mimes' => 'Format berkas harus Word (.docx).',
            'docxFile.max' => 'Ukuran berkas maksimal 15 MB.',
        ]);

        try {
            $rps = $importer->importFromFile(
                $this->docxFile->getRealPath(),
                $this->docxKodeMk !== '' ? $this->docxKodeMk : null,
                trim($this->docxTahunAjaran),
                auth()->user(),
                $this->docxFile->getClientOriginalName()
            );

            $jumlahPertemuan = $rps->details()->count();
            $totalBobot = (float) $rps->details()->sum('bobot');

            session()->flash(
                'message',
                "RPS {$rps->kode_mk} ({$rps->tahun_ajaran}) berhasil diimpor dari DOCX ({$jumlahPertemuan} pertemuan, total bobot {$totalBobot}%) dan lampiran asli tersimpan."
            );
            $this->closeUploadDocxModal();
        } catch (Throwable $e) {
            session()->flash('error', 'Gagal mengimpor RPS DOCX: '.$e->getMessage());
            $this->closeUploadDocxModal();
        }
    }

    public function render(): View
    {
        // Programmatic schema update & data migration
        if (Schema::hasTable('rps')) {
            if (! Schema::hasColumn('rps', 'tahun_ajaran')) {
                Schema::table('rps', function (Blueprint $table) {
                    $table->string('tahun_ajaran')->nullable()->after('user_id');
                });
                DB::table('rps')->whereNull('tahun_ajaran')->update(['tahun_ajaran' => '2025/2026']);
            } else {
                DB::table('rps')
                    ->where(function ($q) {
                        $q->whereNull('tahun_ajaran')->orWhere('tahun_ajaran', '');
                    })
                    ->update(['tahun_ajaran' => '2025/2026']);
            }

            if (! Schema::hasColumn('rps', 'konfirmasi_kaprodi')) {
                Schema::table('rps', function (Blueprint $table) {
                    $table->boolean('konfirmasi_kaprodi')->default(false)->after('tahun_ajaran');
                });
            }

            if (! Schema::hasColumn('rps', 'status_konfirmasi')) {
                Schema::table('rps', function (Blueprint $table) {
                    $table->string('status_konfirmasi')->default('Pending')->after('konfirmasi_kaprodi');
                });
                DB::table('rps')->where('konfirmasi_kaprodi', true)->update(['status_konfirmasi' => 'Disetujui']);
                DB::table('rps')->where('konfirmasi_kaprodi', false)->update(['status_konfirmasi' => 'Pending']);
            }

            if (! Schema::hasColumn('rps', 'catatan_revisi')) {
                Schema::table('rps', function (Blueprint $table) {
                    $table->text('catatan_revisi')->nullable()->after('status_konfirmasi');
                });
            }

            if (! Schema::hasColumn('rps', 'integrasi_penelitian')) {
                Schema::table('rps', function (Blueprint $table) {
                    $table->boolean('integrasi_penelitian')->default(false)->after('pustaka');
                });
            }

            if (! Schema::hasColumn('rps', 'integrasi_pkm')) {
                Schema::table('rps', function (Blueprint $table) {
                    $table->boolean('integrasi_pkm')->default(false)->after('integrasi_penelitian');
                });
            }
        }

        $query = Rps::with(['mataKuliah', 'koordinator']);

        if (! empty($this->filterTahunAjaran)) {
            $query->where('tahun_ajaran', $this->filterTahunAjaran);
        }

        if (! empty($this->filterStatus)) {
            if ($this->filterStatus === 'Disetujui') {
                $query->where(function ($q) {
                    $q->where('status_konfirmasi', 'Disetujui')
                        ->orWhere('konfirmasi_kaprodi', true);
                });
            } else {
                $query->where('status_konfirmasi', $this->filterStatus);
            }
        }

        if (! empty($this->search)) {
            $query->where(function ($q) {
                $q->where('kode_mk', 'like', '%'.$this->search.'%')
                    ->orWhereHas('mataKuliah', function ($subQ) {
                        $subQ->where('nama_mk', 'like', '%'.$this->search.'%');
                    })
                    ->orWhereHas('koordinator', function ($subQ) {
                        $subQ->where('name', 'like', '%'.$this->search.'%');
                    });
            });
        }

        $rekapQuery = clone $query;

        $allowedSortBy = ['created_at', 'tahun_ajaran'];
        $allowedSortDirection = ['asc', 'desc'];

        $sortBy = in_array($this->sortBy, $allowedSortBy) ? $this->sortBy : 'created_at';
        $sortDirection = in_array($this->sortDirection, $allowedSortDirection) ? $this->sortDirection : 'desc';

        $query->orderBy($sortBy, $sortDirection);

        $perPageVal = $this->perPage === 'all' ? ($query->count() ?: 10) : (int) $this->perPage;
        $rpsList = $query->paginate($perPageVal);

        // Fetch selected RPS with detailed relations if modal is open
        $selectedRps = null;
        if ($this->showDetailModal && $this->selectedRpsId) {
            $selectedRps = Rps::with([
                'mataKuliah',
                'koordinator',
                'pengampu',
                'details' => function ($q) {
                    $q->orderBy('minggu')->orderBy('pertemuan');
                },
                'tugas',
                'ujian.pembuat',
            ])->find($this->selectedRpsId);
        }

        $listTahunAjaran = Rps::query()
            ->whereNotNull('tahun_ajaran')
            ->where('tahun_ajaran', '!=', '')
            ->distinct()
            ->orderBy('tahun_ajaran', 'desc')
            ->pluck('tahun_ajaran')
            ->toArray();

        return view('livewire.rps-list', [
            'rpsList' => $rpsList,
            'selectedRps' => $selectedRps,
            'allDosens' => User::validDosen()->get(),
            'singleProdi' => Prodi::current(),
            'allMataKuliahs' => MataKuliah::all(),
            'rekapPenelitian' => (clone $rekapQuery)->where('integrasi_penelitian', true)->count(),
            'rekapPkM' => (clone $rekapQuery)->where('integrasi_pkm', true)->count(),
            'rekapBoth' => (clone $rekapQuery)->where('integrasi_penelitian', true)->where('integrasi_pkm', true)->count(),
            'totalRps' => (clone $rekapQuery)->count(),
            'listTahunAjaran' => $listTahunAjaran,
        ])->layout('layouts.app');
    }
}
