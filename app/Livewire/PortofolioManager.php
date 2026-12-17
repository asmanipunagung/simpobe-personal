<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class PortofolioManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $filterTahun = '';

    protected $paginationTheme = 'tailwind';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterTahun(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $prodiUser = Auth::user()->profil->prodi ?? null;

        $list_tahun = DB::table('penilaian_komponens')
            ->join('mata_kuliah', 'mata_kuliah.kode_mk', '=', 'penilaian_komponens.kode_mk')
            ->where('mata_kuliah.prodi', $prodiUser)
            ->distinct()
            ->orderBy('penilaian_komponens.tahun_akademik', 'desc')
            ->pluck('penilaian_komponens.tahun_akademik');

        $query = DB::table('mata_kuliah')
            ->join('penilaian_komponens', 'mata_kuliah.kode_mk', '=', 'penilaian_komponens.kode_mk')
            ->leftJoin('portofolios', function ($join) {
                $join->on('portofolios.kode_mk', '=', 'penilaian_komponens.kode_mk')
                    ->on('portofolios.tahun_akademik', '=', 'penilaian_komponens.tahun_akademik')
                    ->on('portofolios.semester', '=', 'penilaian_komponens.smt');
            })
            ->where('mata_kuliah.prodi', $prodiUser)
            ->when($this->filterTahun, fn ($q) => $q->where('penilaian_komponens.tahun_akademik', $this->filterTahun))
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('mata_kuliah.nama_mk', 'like', '%'.$this->search.'%')
                        ->orWhere('mata_kuliah.kode_mk', 'like', '%'.$this->search.'%');
                });
            })
            ->select(
                'mata_kuliah.nama_mk',
                'mata_kuliah.kode_mk',
                'penilaian_komponens.tahun_akademik',
                'penilaian_komponens.smt as semester',
                'mata_kuliah.prodi',
                'portofolios.id as portofolio_id',
                'portofolios.angkatan',
                'portofolios.kelas',
                'portofolios.integrasi_penelitian',
                'portofolios.integrasi_pengabmas'
            )
            ->groupBy(
                'mata_kuliah.nama_mk',
                'mata_kuliah.kode_mk',
                'penilaian_komponens.tahun_akademik',
                'penilaian_komponens.smt',
                'mata_kuliah.prodi',
                'portofolios.id',
                'portofolios.angkatan',
                'portofolios.kelas',
                'portofolios.integrasi_penelitian',
                'portofolios.integrasi_pengabmas'
            )
            ->orderBy('penilaian_komponens.tahun_akademik', 'desc')
            ->orderBy('mata_kuliah.kode_mk', 'asc')
            ->orderBy('portofolios.angkatan', 'asc')
            ->orderBy('portofolios.kelas', 'asc');

        $data_portofolio = $query->paginate(15)->through(function ($row) {
            $row->semester = (string) $row->semester;
            $row->hasPortofolio = $row->portofolio_id !== null;
            $row->is_penelitian = ! empty($row->integrasi_penelitian);
            $row->is_pengabmas = ! empty($row->integrasi_pengabmas);

            return $row;
        });

        return view('livewire.portofolio-manager', [
            'data_portofolio' => $data_portofolio,
            'list_tahun' => $list_tahun,
        ]);
    }
}
