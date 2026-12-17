<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithKurikulumFilter;
use App\Models\Cpl;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\RelasiCapaian;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class KetercapaianCplManager extends Component
{
    use WithKurikulumFilter;

    public $angkatan;

    public $prodi;

    public $search;

    public $kelas = '';

    #[Locked]
    public $prodi_login;

    public $list_cpl = [];

    public $search_results = [];

    public $options_angkatan = [];

    public $options_prodi = [];

    public $options_kelas = [];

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

        $this->prodi_login = Auth::user()?->profil?->prodi ?: Prodi::currentName();

        // Kunci nilai properti prodi ke prodi_login
        $this->prodi = $this->prodi_login;

        $this->initKurikulumFilter();
        $this->loadCplList();

        $this->options_angkatan = Mahasiswa::where('prodi', $this->prodi_login)
            ->select('angkatan')
            ->distinct()
            ->orderBy('angkatan', 'desc')
            ->pluck('angkatan');

        // Untuk options prodi, gunakan prodi tunggal aktif
        $options = Prodi::where('nama_prodi', $this->prodi_login)->pluck('nama_prodi');
        $this->options_prodi = $options->isNotEmpty() ? $options : collect([$this->prodi_login]);

        $this->loadKelasOptions();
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

    public function updated($propertyName): void
    {
        if ($propertyName === 'angkatan') {
            $this->loadKelasOptions();
        }
    }

    public function loadCplList()
    {
        $this->list_cpl = Cpl::where('prodi', $this->prodi_login)
            ->where('kurikulum_id', $this->kurikulumId)
            ->orderBy('kode_cpl', 'asc')
            ->get();
    }

    public function updatedKurikulumId(): void
    {
        $this->loadCplList();
        $this->search_results = [];
        $this->selectedIds = [];
        $this->selectAll = false;
    }

    public function cari()
    {
        $this->authorizeAccess();
        $this->prodi = $this->prodi_login;

        $this->validate([
            'angkatan' => 'required',
            'prodi' => 'required',
        ]);

        $petaCpl = RelasiCapaian::where('prodi', $this->prodi_login)
            ->where('kurikulum_id', $this->kurikulumId)
            ->whereHas('cpl', function ($q) {
                $q->where('prodi', $this->prodi_login)
                    ->where('kurikulum_id', $this->kurikulumId);
            })->get()->groupBy('kode_cpl');

        $query = Mahasiswa::where('angkatan', $this->angkatan)
            ->where('prodi', $this->prodi_login)
            ->when($this->kelas, fn ($q) => $q->where('kelas', $this->kelas))
            ->with(['penilaian.mata_kuliah']);

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('nama', 'like', '%'.$this->search.'%')
                    ->orWhere('nim', 'like', '%'.$this->search.'%');
            });
        }

        $results = $query->get()->map(function ($mhs) use ($petaCpl) {
            $hasilCpl = [];
            foreach ($this->list_cpl as $cpl) {
                $listRelasi = $petaCpl->get($cpl->kode_cpl);
                if ($listRelasi) {
                    $uniqueMk = $listRelasi->pluck('kode_mk')->unique();
                    $avgNilai = $mhs->penilaian->whereIn('kode_mk', $uniqueMk)->avg('nilai_akhir');
                    $hasilCpl[$cpl->kode_cpl] = $avgNilai ? number_format($avgNilai, 2) : 0; // Set 0 jika null untuk grafik
                } else {
                    $hasilCpl[$cpl->kode_cpl] = 0;
                }
            }

            // Kumpulkan rincian Mata Kuliah & Komponen Penilaian Belum Tercapai (< 40)
            $failedMkDetails = [];
            foreach ($mhs->penilaian as $p) {
                $failedComponents = [];
                $componentLabels = [
                    'Kehadiran' => $p->kehadiran,
                    'Tugas' => $p->tugas,
                    'Kuiz' => $p->kuiz,
                    'Praktik' => $p->praktik,
                    'UTS' => $p->uts,
                    'UAS' => $p->uas,
                    'MBKM' => $p->nilai_mbkm,
                ];

                foreach ($componentLabels as $compName => $compVal) {
                    if ($compVal !== null && (float) $compVal > 0 && (float) $compVal < 40) {
                        $failedComponents[] = [
                            'komponen' => $compName,
                            'nilai' => round((float) $compVal, 1),
                        ];
                    }
                }

                if ((float) $p->nilai_akhir < 40 || count($failedComponents) > 0) {
                    $failedMkDetails[] = [
                        'kode_mk' => $p->kode_mk,
                        'nama_mk' => $p->mata_kuliah->nama_mk ?? $p->kode_mk,
                        'nilai_akhir' => round((float) $p->nilai_akhir, 2),
                        'failed_components' => $failedComponents,
                    ];
                }
            }

            return [
                'nim' => $mhs->nim,
                'nama' => $mhs->nama,
                'prodi' => $mhs->prodi,
                'cpl' => $hasilCpl,
                'failed_mk_details' => $failedMkDetails,
            ];
        });

        $this->search_results = $results->toArray();

        // Hitung Analisis Komprehensif CPL
        $service = new \App\Services\CplAnalysisService;
        $this->analisisData = $service->generateAnalysis($this->list_cpl, $this->search_results);

        // Hitung Rata-rata CPL Keseluruhan untuk Grafik
        $chartLabels = [];
        $chartData = [];

        foreach ($this->list_cpl as $cpl) {
            $chartLabels[] = $cpl->kode_cpl;
            // Ambil rata-rata dari seluruh mahasiswa untuk CPL ini
            $avgCpl = collect($this->search_results)->avg(function ($item) use ($cpl) {
                return (float) $item['cpl'][$cpl->kode_cpl];
            });
            $chartData[] = round($avgCpl, 2);
        }

        // Kirim data ke Browser
        $this->dispatch('update-charts', labels: $chartLabels, data: $chartData);
    }

    public function render()
    {
        $this->authorizeAccess();

        return view('livewire.ketercapaian-cpl-manager');
    }
}
