<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithKurikulumFilter;
use App\Models\MataKuliah;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use OpenSpout\Reader\XLSX\Reader;

class MataKuliahManager extends Component
{
    use WithFileUploads;
    use WithKurikulumFilter;

    public $mata_kuliahs;

    public $kode_mk;

    public $nama_mk;

    public $deskripsi;

    public $sks;

    public $smt;

    public $sks_teori;

    public $sks_praktik;

    public $selected_id;

    public $confirmingItemDeletion = false;

    public $confirmingItemAddEdit = false;

    public $confirmingImport = false;

    public $search = '';

    #[Locked]
    public $prodi;

    public $is_pilihan = false;

    public $file_import;

    protected $rules = [
        'kode_mk' => 'required|string|max:20',
        'nama_mk' => 'required|string|max:255',
        'deskripsi' => 'nullable|string',
        'sks' => 'required|numeric|min:1',
        'smt' => 'required|numeric|min:1|max:8',
        'sks_teori' => 'nullable|numeric',
        'sks_praktik' => 'nullable|numeric',
        'is_pilihan' => 'nullable|boolean',
    ];

    public function getModelClass(): string
    {
        return MataKuliah::class;
    }

    public function getSearchableFields(): array
    {
        return ['kode_mk', 'nama_mk'];
    }

    public function mount()
    {
        $this->prodi = Auth::user()->profil->prodi ?? null;
        $this->initKurikulumFilter();
    }

    public function render()
    {
        $query = MataKuliah::where('kurikulum_id', $this->kurikulumId);

        $this->mata_kuliahs = $query->when($this->search, function ($query) {
            $query->where(function ($q) {
                $q->where('kode_mk', 'like', '%'.$this->search.'%')
                    ->orWhere('nama_mk', 'like', '%'.$this->search.'%')
                    ->orWhere('smt', 'like', '%'.$this->search.'%');
            });
        })
            ->orderBy('smt', 'asc')
            ->orderBy('kode_mk', 'asc')
            ->get();

        return view('livewire.mata-kuliah-manager');
    }

    public function showImportModal()
    {
        $this->file_import = null;
        $this->confirmingImport = true;
    }

    public function downloadTemplate()
    {
        return \App\Helpers\ExcelExportHelper::exportTable('mata_kuliah', $this->prodi, $this->kurikulumId);
    }

    public function importProses()
    {
        $this->validate([
            'file_import' => 'required|mimes:xlsx,xls|max:10240',
        ]);

        $reader = new Reader;
        $successCount = 0;

        try {
            $reader->open($this->file_import->getRealPath());
            DB::beginTransaction();

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $index => $row) {
                    if ($index === 1) {
                        continue;
                    } // Skip Header

                    $cells = $row->toArray();

                    $kode = isset($cells[1]) ? trim((string) $cells[1]) : null;
                    $nama = isset($cells[2]) ? trim((string) $cells[2]) : null;
                    $deskripsi = isset($cells[3]) ? trim((string) $cells[3]) : null;
                    $sksTotal = isset($cells[4]) ? (int) $cells[4] : 0;
                    $teori = isset($cells[5]) ? (int) $cells[5] : 0;
                    $praktik = isset($cells[6]) ? (int) $cells[6] : 0;
                    $smt = isset($cells[7]) ? (int) $cells[7] : 1;
                    $prodiFile = isset($cells[8]) ? trim((string) $cells[8]) : null;

                    if (! $kode || ! $nama || ! $prodiFile) {
                        continue;
                    }

                    // Hapus mata kuliah lama jika kodenya sama di kurikulum yang sama
                    MataKuliah::where('kurikulum_id', $this->kurikulumId)
                        ->where('kode_mk', $kode)
                        ->delete();

                    MataKuliah::create([
                        'prodi' => $prodiFile,
                        'kode_mk' => $kode,
                        'kurikulum_id' => $this->kurikulumId,
                        'nama_mk' => $nama,
                        'deskripsi' => $deskripsi,
                        'sks' => $sksTotal,
                        'sks_teori' => $teori,
                        'sks_praktik' => $praktik,
                        'smt' => $smt,
                    ]);
                    $successCount++;
                }
            }

            DB::commit();
            $this->confirmingImport = false;
            session()->flash('message', "Berhasil! $successCount data Mata Kuliah diproses.");
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            session()->flash('error', 'Gagal Import: '.$e->getMessage());
        } finally {
            $reader->close();
        }
    }

    public function showModal()
    {
        $this->resetInputFields();
        $this->confirmingItemAddEdit = true;
    }

    private function resetInputFields()
    {
        $this->kode_mk = '';
        $this->nama_mk = '';
        $this->deskripsi = '';
        $this->sks = '';
        $this->smt = '';
        $this->sks_teori = 0;
        $this->sks_praktik = 0;
        $this->is_pilihan = false;
        $this->selected_id = null;
    }

    public function save()
    {
        if (! Auth::user()->isKaprodiOrSetara() && strtolower(Auth::user()->role) !== 'dosen') {
            abort(403, 'Unauthorized');
        }

        $this->validate();

        if (Auth::user()->isKaprodiOrSetara()) {
            $existing = MataKuliah::where('kurikulum_id', $this->kurikulumId)
                ->where('kode_mk', $this->kode_mk)
                ->first();

            $targetId = $existing?->id ?: $this->selected_id;

            $match = $targetId
                ? ['id' => $targetId]
                : ['kurikulum_id' => $this->kurikulumId, 'kode_mk' => $this->kode_mk];

            MataKuliah::updateOrCreate($match, [
                'kurikulum_id' => $this->kurikulumId,
                'prodi' => $this->prodi,
                'kode_mk' => $this->kode_mk,
                'nama_mk' => $this->nama_mk,
                'deskripsi' => $this->deskripsi,
                'sks' => $this->sks,
                'smt' => $this->smt,
                'sks_teori' => $this->sks_teori ?? 0,
                'sks_praktik' => $this->sks_praktik ?? 0,
                'is_pilihan' => $this->is_pilihan ?? false,
            ]);
        } else {
            // Dosen only allowed to update description of existing Mata Kuliah
            if ($this->selected_id) {
                $mk = MataKuliah::where('prodi', $this->prodi)
                    ->where('kurikulum_id', $this->kurikulumId)
                    ->findOrFail($this->selected_id);
                $mk->update([
                    'deskripsi' => $this->deskripsi,
                ]);
            } else {
                abort(403, 'Unauthorized to add new course');
            }
        }

        $this->confirmingItemAddEdit = false;
        session()->flash('message', 'Data berhasil disimpan.');
    }

    public function edit($id)
    {
        $item = MataKuliah::where('kurikulum_id', $this->kurikulumId)->findOrFail($id);
        $this->selected_id = $id;
        $this->kode_mk = $item->kode_mk;
        $this->nama_mk = $item->nama_mk;
        $this->deskripsi = $item->deskripsi;
        $this->sks = $item->sks;
        $this->smt = $item->smt;
        $this->sks_teori = $item->sks_teori;
        $this->sks_praktik = $item->sks_praktik;
        $this->is_pilihan = (bool) $item->is_pilihan;
        $this->confirmingItemAddEdit = true;
    }

    public function togglePilihan($id)
    {
        if (! Auth::user()->isKaprodiOrSetara()) {
            abort(403, 'Unauthorized');
        }

        $item = MataKuliah::where('kurikulum_id', $this->kurikulumId)->findOrFail($id);

        $item->is_pilihan = ! $item->is_pilihan;
        $item->save();

        session()->flash('message', 'Status mata kuliah pilihan berhasil diperbarui.');
    }

    public function confirmDelete($id)
    {
        if (! Auth::user()->isKaprodiOrSetara()) {
            abort(403, 'Unauthorized');
        }
        $this->selected_id = $id;
        $this->confirmingItemDeletion = true;
    }

    public function delete()
    {
        if (! Auth::user()->isKaprodiOrSetara()) {
            abort(403, 'Unauthorized');
        }
        MataKuliah::where('kurikulum_id', $this->kurikulumId)
            ->findOrFail($this->selected_id)
            ->delete();
        $this->confirmingItemDeletion = false;
        session()->flash('message', 'Data berhasil dihapus.');
    }
}
