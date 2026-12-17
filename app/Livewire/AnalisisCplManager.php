<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithKurikulumFilter;
use App\Models\Cpl;
use App\Models\Mahasiswa;
use App\Models\MetodePenilaian;
use App\Models\Prodi;
use App\Models\RelasiCapaian;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class AnalisisCplManager extends Component
{
    use WithKurikulumFilter;

    public $angkatan;

    public $prodi;

    public $selected_cpl;

    public $kelas = '';

    #[Locked]
    public $prodi_login;

    public $kaprodi; // Tambahkan variabel kaprodi

    public $options_angkatan = [];

    public $options_prodi = [];

    public $options_kelas = [];

    public $list_cpl = [];

    public $stats = ['Tinggi' => 0, 'Sedang' => 0, 'Rendah' => 0, 'Tidak Tercapai' => 0, 'Belum Ditempuh' => 0];

    public $mahasiswa_list = [];

    public $komponen_penilaian = [];

    public $total_skor_maks = 0;

    public $analisisData = [];

    public function getModelClass(): string
    {
        return Cpl::class;
    }

    public function getSearchableFields(): array
    {
        return ['kode_cpl', 'deskripsi_cpl'];
    }

    public function mount()
    {
        $this->authorizeAccess();

        // 1. Ambil prodi user login atau fallback prodi tunggal S1 Informatika
        $prodiUser = Auth::user()?->profil?->prodi ?: Prodi::currentName();
        $this->prodi_login = $prodiUser;
        $this->prodi = $this->prodi_login;

        // Initialize kurikulumId
        $this->initKurikulumFilter();
        $this->loadCplList();

        // 2. Opsi Angkatan filter berdasarkan prodi
        $this->options_angkatan = Mahasiswa::where('prodi', $this->prodi_login)
            ->distinct()
            ->orderBy('angkatan', 'desc')
            ->pluck('angkatan');

        // 3. Opsi Prodi dari Model Prodi (prodi tunggal)
        $options = Prodi::where('nama_prodi', $this->prodi_login)->pluck('nama_prodi');
        $this->options_prodi = $options->isNotEmpty() ? $options : collect([$this->prodi_login]);

        // 4. Opsi Kelas
        $this->loadKelasOptions();

        // 5. Data Kaprodi untuk tanda tangan
        $this->kaprodi = User::with('profil')
            ->whereHas('profil', function ($q) {
                $q->where('jabatan_struktural', 'Kaprodi')
                    ->where('prodi', $this->prodi_login);
            })->first();
    }

    private function authorizeAccess(): void
    {
        $user = Auth::user();

        abort_unless($user && ($user->isAdmin() || $user->isKaprodiOrSetara()), 403);
    }

    public function loadKelasOptions(): void
    {
        $query = Mahasiswa::where('prodi', $this->prodi_login)
            ->whereNotNull('kelas')
            ->where('kelas', '!=', '');

        if ($this->angkatan) {
            $query->where('angkatan', $this->angkatan);
        }

        $this->options_kelas = $query->distinct()
            ->orderBy('kelas', 'asc')
            ->pluck('kelas');
    }

    public function loadCplList()
    {
        $this->prodi_login = Auth::user()->profil->prodi ?? null;
        $this->list_cpl = Cpl::where('prodi', $this->prodi_login)
            ->where('kurikulum_id', $this->kurikulumId)
            ->orderBy('kode_cpl', 'asc')
            ->get();
    }

    public function updatedKurikulumId(): void
    {
        $this->loadCplList();
        $this->selected_cpl = null;
        $this->mahasiswa_list = [];
        $this->stats = ['Tinggi' => 0, 'Sedang' => 0, 'Rendah' => 0, 'Tidak Tercapai' => 0];
        $this->selectedIds = [];
        $this->selectAll = false;
    }

    public function updated($propertyName)
    {
        if ($propertyName === 'angkatan') {
            $this->loadKelasOptions();
        }

        if (in_array($propertyName, ['angkatan', 'prodi', 'selected_cpl', 'kelas'])) {
            $this->hitungAnalisis();
        }
    }

    public function hitungAnalisis()
    {
        $this->authorizeAccess();

        // Force prodi agar tidak bisa diubah via inspect element
        $this->prodi_login = Auth::user()->profil->prodi ?? null;
        $this->prodi = $this->prodi_login;

        if (! $this->angkatan || ! $this->prodi || ! $this->selected_cpl) {
            return;
        }

        $relasi = RelasiCapaian::where('kode_cpl', $this->selected_cpl)
            ->where('prodi', $this->prodi)
            ->where('kurikulum_id', $this->kurikulumId)
            ->with(['mataKuliah'])->get();

        $uniqueMk = $relasi->pluck('kode_mk')->unique();

        $this->komponen_penilaian = MetodePenilaian::whereIn('kode_mk', $uniqueMk)
            ->whereIn('kode_cpmk', $relasi->pluck('kode_cpmk'))
            ->with(['mataKuliah'])->get();

        $this->total_skor_maks = $this->komponen_penilaian->sum(function ($kp) {
            return $kp->mbkm + $kp->kehadiran + $kp->tugas + $kp->quiz + $kp->uts + $kp->uas + $kp->praktik;
        });

        $mahasiswas = Mahasiswa::where('angkatan', $this->angkatan)
            ->where('prodi', $this->prodi_login)
            ->when($this->kelas, fn ($q) => $q->where('kelas', $this->kelas))
            ->with(['penilaian'])->get();

        $this->resetStats();
        $this->mahasiswa_list = [];

        foreach ($mahasiswas as $mhs) {
            $nilai_per_cpmk = [];
            $total_nilai_kumulatif = 0;
            $count_cpmk_taken = 0;

            foreach ($this->komponen_penilaian as $kp) {
                $nilaiMhs = $mhs->penilaian->where('kode_mk', $kp->kode_mk)->first();
                $skor = $nilaiMhs ? (float) $nilaiMhs->nilai_akhir : 0;
                $nilai_per_cpmk[] = ['skor' => $skor];

                if ($skor > 0) {
                    $total_nilai_kumulatif += $skor;
                    $count_cpmk_taken++;
                }
            }

            $nilai_akhir_cpl = $count_cpmk_taken > 0 ? ($total_nilai_kumulatif / $count_cpmk_taken) : 0;
            $predikat = $this->getPredikat($nilai_akhir_cpl, $count_cpmk_taken);

            if (! isset($this->stats[$predikat])) {
                $this->stats[$predikat] = 0;
            }
            $this->stats[$predikat]++;

            $this->mahasiswa_list[] = [
                'nim' => $mhs->nim,
                'nama' => $mhs->nama,
                'items' => $nilai_per_cpmk,
                'nilai_akhir' => number_format($nilai_akhir_cpl, 2),
                'predikat' => $predikat,
            ];
        }

        // Hitung Analisis Terperinci CPL Terpilih
        $cplModel = Cpl::where('kode_cpl', $this->selected_cpl)
            ->where('prodi', $this->prodi)
            ->where('kurikulum_id', $this->kurikulumId)
            ->first();

        $service = new \App\Services\CplAnalysisService;
        $this->analisisData = $service->generateSingleCplAnalysis(
            $cplModel,
            $this->komponen_penilaian,
            $this->mahasiswa_list
        );

        $this->dispatch('updateCharts', data: array_values($this->stats));
    }

    private function getPredikat($nilai, $countTaken = 1)
    {
        if ($countTaken === 0 || $nilai == 0) {
            return 'Belum Ditempuh';
        }
        if ($nilai >= 80) {
            return 'Tinggi';
        }
        if ($nilai >= 60) {
            return 'Sedang';
        }
        if ($nilai >= 40) {
            return 'Rendah';
        }

        return 'Tidak Tercapai';
    }

    private function resetStats()
    {
        $this->stats = ['Tinggi' => 0, 'Sedang' => 0, 'Rendah' => 0, 'Tidak Tercapai' => 0, 'Belum Ditempuh' => 0];
    }

    public function render()
    {
        $this->authorizeAccess();

        return view('livewire.analisis-cpl-manager');
    }
}
