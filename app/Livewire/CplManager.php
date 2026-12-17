<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithKurikulumFilter;
use App\Models\Cpl;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use OpenSpout\Reader\XLSX\Reader;

class CplManager extends Component
{
    use WithFileUploads;
    use WithKurikulumFilter;

    public $cpls;

    public $kode_cpl;

    public $deskripsi_cpl;

    public $selected_id;

    public $confirmingItemDeletion = false;

    public $confirmingItemAddEdit = false;

    public $confirmingImport = false;

    public $search = '';

    #[Locked]
    public $prodi;

    public $file_import;

    protected $rules = [
        'kode_cpl' => 'required|string|max:10',
        'deskripsi_cpl' => 'required|string',
    ];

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
        $this->prodi = Auth::user()->profil->prodi ?? null;
        $this->initKurikulumFilter();
    }

    public function render()
    {
        $query = Cpl::where('kurikulum_id', $this->kurikulumId);

        $this->cpls = $query->when($this->search, function ($query) {
            $query->where(function ($q) {
                $q->where('kode_cpl', 'like', '%'.$this->search.'%')
                    ->orWhere('deskripsi_cpl', 'like', '%'.$this->search.'%');
            });
        })
            ->orderBy('kode_cpl', 'asc')
            ->get();

        return view('livewire.cpl-manager');
    }

    public function downloadTemplate()
    {
        return \App\Helpers\ExcelExportHelper::exportTable('cpl_prodi', $this->prodi, $this->kurikulumId);
    }

    public function showImportModal()
    {
        $this->file_import = null;
        $this->confirmingImport = true;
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
                    $deskripsi = isset($cells[2]) ? trim((string) $cells[2]) : null;
                    $prodiFile = isset($cells[3]) ? trim((string) $cells[3]) : null;

                    if (! $kode || ! $deskripsi || ! $prodiFile) {
                        continue;
                    }

                    Cpl::updateOrCreate(
                        [
                            'kode_cpl' => $kode,
                            'kurikulum_id' => $this->kurikulumId,
                        ],
                        [
                            'prodi' => $prodiFile,
                            'deskripsi_cpl' => $deskripsi,
                        ]
                    );
                    $successCount++;
                }
            }
            DB::commit();
            $this->confirmingImport = false;
            $this->reset(['file_import']);

            session()->flash('message', "Berhasil! $successCount data CPL telah diimport.");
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
        $this->kode_cpl = '';
        $this->deskripsi_cpl = '';
        $this->selected_id = null;
    }

    public function save()
    {
        $this->validate();

        $existing = Cpl::where('kurikulum_id', $this->kurikulumId)
            ->where('kode_cpl', $this->kode_cpl)
            ->first();

        $targetId = $existing?->id ?: $this->selected_id;

        $match = $targetId
            ? ['id' => $targetId]
            : ['kurikulum_id' => $this->kurikulumId, 'kode_cpl' => $this->kode_cpl];

        Cpl::updateOrCreate($match, [
            'kurikulum_id' => $this->kurikulumId,
            'prodi' => $this->prodi,
            'kode_cpl' => $this->kode_cpl,
            'deskripsi_cpl' => $this->deskripsi_cpl,
        ]);
        $this->confirmingItemAddEdit = false;
        session()->flash('message', 'Data berhasil disimpan.');
    }

    public function edit($id)
    {
        $item = Cpl::where('kurikulum_id', $this->kurikulumId)->findOrFail($id);
        $this->selected_id = $id;
        $this->kode_cpl = $item->kode_cpl;
        $this->deskripsi_cpl = $item->deskripsi_cpl;
        $this->confirmingItemAddEdit = true;
    }

    public function confirmDelete($id)
    {
        $this->selected_id = $id;
        $this->confirmingItemDeletion = true;
    }

    public function delete()
    {
        Cpl::where('kurikulum_id', $this->kurikulumId)
            ->findOrFail($this->selected_id)
            ->delete();
        $this->confirmingItemDeletion = false;
        session()->flash('message', 'Data berhasil dihapus.');
    }
}
