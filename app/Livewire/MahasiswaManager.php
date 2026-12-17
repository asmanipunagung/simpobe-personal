<?php

namespace App\Livewire;

use App\Models\Mahasiswa;
use App\Models\Prodi;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use OpenSpout\Reader\XLSX\Reader;

class MahasiswaManager extends Component
{
    use WithFileUploads, WithPagination;

    public $search = '';

    public $filterProdi = '';

    public function mount(): void
    {
        $this->authorizeManagement();
        $this->filterProdi = auth()->user()->profil->prodi ?? '';
    }

    public $confirmingMahasiswaDeletion = false;

    public $confirmingMahasiswaAddition = false;

    public $confirmingImport = false;

    public $file_import;

    // Properti Form
    public $mahasiswaId;

    public $nim;

    public $nama;

    public $angkatan;

    public $prodi;

    public $kelas;

    // Properti Hapus Banyak
    public array $selectedIds = [];

    public bool $selectAll = false;

    public bool $confirmingBulkDeletion = false;

    public function updatingSearch(): void
    {
        $this->resetPage();
        $this->selectedIds = [];
        $this->selectAll = false;
    }

    public function updatingFilterProdi(): void
    {
        $this->resetPage();
        $this->selectedIds = [];
        $this->selectAll = false;
    }

    public bool $showAll = false;

    public function toggleShowAll(): void
    {
        $this->showAll = ! $this->showAll;
        $this->resetPage();
        $this->selectedIds = [];
        $this->selectAll = false;
    }

    public function updatedSelectAll($value): void
    {
        if ($value) {
            $this->selectedIds = $this->getVisibleIds();
        } else {
            $this->selectedIds = [];
        }
    }

    public function updatedSelectedIds(): void
    {
        $visibleIds = $this->getVisibleIds();
        if (count($visibleIds) > 0 && count(array_intersect($visibleIds, $this->selectedIds)) === count($visibleIds)) {
            $this->selectAll = true;
        } else {
            $this->selectAll = false;
        }
    }

    public function confirmBulkDeletion(): void
    {
        $this->authorizeManagement();
        $this->confirmingBulkDeletion = true;
    }

    public function deleteSelected(): void
    {
        $this->authorizeManagement();
        if (! empty($this->selectedIds)) {
            Mahasiswa::whereIn('id', $this->selectedIds)->delete();
            $this->selectedIds = [];
            $this->selectAll = false;
            $this->confirmingBulkDeletion = false;
            session()->flash('message', 'Mahasiswa terpilih berhasil dihapus.');
        }
    }

    public function getVisibleIds(): array
    {
        $query = Mahasiswa::query();
        if (! empty($this->filterProdi)) {
            $query->where('prodi', $this->filterProdi);
        }
        if (! empty($this->search)) {
            $query->where(function ($q) {
                $q->where('nama', 'like', '%'.$this->search.'%')
                    ->orWhere('nim', 'like', '%'.$this->search.'%');
            });
        }

        return $query->pluck('id')->map(fn ($id) => (string) $id)->toArray();
    }

    protected $rules = [
        'nim' => 'required|string',
        'nama' => 'required|string|max:255',
        'angkatan' => 'required|string|max:4',
        'prodi' => 'required|string',
        'kelas' => 'nullable|string|max:50', // Tambahkan rule untuk kelas
    ];

    public function render()
    {
        $this->authorizeManagement();

        $list_prodi = Prodi::orderBy('nama_prodi')->get();

        $query = Mahasiswa::query();

        if (! empty($this->filterProdi)) {
            $query->where('prodi', $this->filterProdi);
        }

        $query->where(function ($q) {
            $q->where('nama', 'like', '%'.$this->search.'%')
                ->orWhere('nim', 'like', '%'.$this->search.'%');
        })
            ->orderBy('angkatan', 'desc');

        $mahasiswas = $this->showAll
            ? $query->paginate($query->count() ?: 1)
            : $query->paginate(10);

        return view('livewire.mahasiswa-manager', [
            'mahasiswas' => $mahasiswas,
            'list_prodi' => $list_prodi,
        ]);
    }

    public function confirmMahasiswaAddition()
    {
        $this->authorizeManagement();
        $this->reset(['nim', 'nama', 'angkatan', 'prodi', 'kelas', 'mahasiswaId']);
        $this->prodi = ! empty($this->filterProdi) ? $this->filterProdi : Prodi::currentName();
        $this->confirmingMahasiswaAddition = true;
    }

    public function editMahasiswa(Mahasiswa $mahasiswa)
    {
        $this->authorizeManagement();
        $this->mahasiswaId = $mahasiswa->id;
        $this->nim = $mahasiswa->nim;
        $this->nama = $mahasiswa->nama;
        $this->angkatan = $mahasiswa->angkatan;
        $this->prodi = $mahasiswa->prodi;
        $this->kelas = $mahasiswa->kelas; // Ambil data kelas
        $this->confirmingMahasiswaAddition = true;
    }

    public function saveMahasiswa()
    {
        $this->authorizeManagement();

        $rules = $this->rules;
        $rules['nim'] = 'required|string|unique:mahasiswas,nim,'.$this->mahasiswaId;
        $this->validate($rules);

        Mahasiswa::updateOrCreate(['id' => $this->mahasiswaId], [
            'nim' => $this->nim,
            'nama' => $this->nama,
            'angkatan' => $this->angkatan,
            'prodi' => $this->prodi,
            'kelas' => $this->kelas, // Pastikan tersimpan di sini
        ]);

        $this->confirmingMahasiswaAddition = false;
        session()->flash('message', 'Data Mahasiswa berhasil disimpan.');
    }

    public function confirmMahasiswaDeletion($id)
    {
        $this->authorizeManagement();
        $this->mahasiswaId = $id;
        $this->confirmingMahasiswaDeletion = true;
    }

    public function deleteMahasiswa()
    {
        $this->authorizeManagement();
        Mahasiswa::find($this->mahasiswaId)->delete();
        $this->confirmingMahasiswaDeletion = false;
        session()->flash('message', 'Mahasiswa berhasil dihapus.');
    }

    // --- FITUR IMPORT & TEMPLATE ---

    public function showImportModal()
    {
        $this->authorizeManagement();
        $this->confirmingImport = true;
    }

    public function downloadTemplate()
    {
        $this->authorizeManagement();
        $filePath = public_path('templates/mahasiswas.xlsx');
        if (file_exists($filePath)) {
            return response()->download($filePath, 'Template_Mahasiswa.xlsx');
        }
        session()->flash('error', 'File template tidak ditemukan.');
    }

    public function importProses()
    {
        $this->authorizeManagement();
        $this->validate(['file_import' => 'required|mimes:xlsx,xls|max:10240']);

        $reader = new Reader;
        $successCount = 0;

        try {
            $reader->open($this->file_import->getRealPath());
            DB::beginTransaction();

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $index => $row) {
                    if ($index === 1) {
                        continue;
                    }

                    $cells = $row->toArray();

                    $nim = isset($cells[1]) ? trim((string) $cells[1]) : null;
                    $nama = isset($cells[2]) ? trim((string) $cells[2]) : null;
                    $angkatan = isset($cells[3]) ? trim((string) $cells[3]) : null;
                    $prodi = isset($cells[4]) ? trim((string) $cells[4]) : null;
                    $kelas = isset($cells[5]) ? trim((string) $cells[5]) : null; // Mapping kolom ke-6 (F)

                    if ($nim && $nama) {
                        Mahasiswa::updateOrCreate(
                            ['nim' => $nim],
                            [
                                'nama' => $nama,
                                'angkatan' => $angkatan,
                                'prodi' => $prodi ?: Prodi::currentName(),
                                'kelas' => $kelas, // Simpan kelas dari Excel
                            ]
                        );
                        $successCount++;
                    }
                }
            }
            DB::commit();
            $this->confirmingImport = false;
            session()->flash('message', "Berhasil mengimport $successCount data mahasiswa.");
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            session()->flash('error', 'Gagal Import: '.$e->getMessage());
        } finally {
            $reader->close();
        }
    }

    private function authorizeManagement(): void
    {
        $user = auth()->user();

        abort_unless($user && ($user->isAdmin() || $user->isKaprodiOrSetara()), 403);
    }
}
