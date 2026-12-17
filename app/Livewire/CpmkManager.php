<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithKurikulumFilter;
use App\Models\Cpmk;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use OpenSpout\Reader\XLSX\Reader;

class CpmkManager extends Component
{
    use WithFileUploads;
    use WithKurikulumFilter;

    public $kode_cpmk;

    public $deskripsi_cpmk;

    public $selected_id;

    public $search = '';

    #[Locked]
    public $prodi;

    public $confirmingItemDeletion = false;

    public $confirmingItemAddEdit = false;

    public $confirmingImport = false;

    public $file_import;

    protected $rules = [
        'kode_cpmk' => 'required|string|max:20',
        'deskripsi_cpmk' => 'required|string',
    ];

    public function getModelClass(): string
    {
        return Cpmk::class;
    }

    public function getSearchableFields(): array
    {
        return ['kode_cpmk', 'deskripsi_cpmk'];
    }

    public function mount()
    {
        $this->prodi = Auth::user()->profil->prodi ?? null;
        $this->initKurikulumFilter();
    }

    public function render()
    {
        $query = Cpmk::where('kurikulum_id', $this->kurikulumId);

        $cpmks = $query->when($this->search, function ($query) {
            $query->where(function ($q) {
                $q->where('kode_cpmk', 'like', '%'.$this->search.'%')
                    ->orWhere('deskripsi_cpmk', 'like', '%'.$this->search.'%');
            });
        })
            ->orderBy('kode_cpmk', 'asc')
            ->get();

        return view('livewire.cpmk-manager', [
            'cpmks' => $cpmks,
        ]);
    }

    public function showImportModal()
    {
        $this->file_import = null;
        $this->confirmingImport = true;
    }

    public function downloadTemplate()
    {
        return \App\Helpers\ExcelExportHelper::exportTable('cpmk', $this->prodi, $this->kurikulumId);
    }

    public function importProses()
    {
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

                    $kode = isset($cells[1]) ? trim((string) $cells[1]) : null;
                    $deskripsi = isset($cells[2]) ? trim((string) $cells[2]) : null;
                    $prodiFile = isset($cells[3]) ? trim((string) $cells[3]) : null;

                    if (! $kode || ! $prodiFile) {
                        continue;
                    }

                    Cpmk::updateOrCreate(
                        [
                            'kode_cpmk' => $kode,
                            'kurikulum_id' => $this->kurikulumId,
                        ],
                        [
                            'prodi' => $prodiFile,
                            'deskripsi_cpmk' => $deskripsi,
                        ]
                    );
                    $successCount++;
                }
            }
            DB::commit();
            $this->confirmingImport = false;
            session()->flash('message', "Berhasil mengimport $successCount data CPMK.");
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
        $this->kode_cpmk = '';
        $this->deskripsi_cpmk = '';
        $this->selected_id = null;
    }

    public function save()
    {
        $this->validate();

        $existing = Cpmk::where('kurikulum_id', $this->kurikulumId)
            ->where('kode_cpmk', $this->kode_cpmk)
            ->first();

        $targetId = $existing?->id ?: $this->selected_id;

        $match = $targetId
            ? ['id' => $targetId]
            : ['kurikulum_id' => $this->kurikulumId, 'kode_cpmk' => $this->kode_cpmk];

        Cpmk::updateOrCreate($match, [
            'kurikulum_id' => $this->kurikulumId,
            'kode_cpmk' => $this->kode_cpmk,
            'deskripsi_cpmk' => $this->deskripsi_cpmk,
            'prodi' => $this->prodi,
        ]);

        $this->confirmingItemAddEdit = false;
        $this->resetInputFields();
        session()->flash('message', 'Data CPMK berhasil disimpan.');
    }

    public function edit($id)
    {
        $item = Cpmk::where('kurikulum_id', $this->kurikulumId)->findOrFail($id);
        $this->selected_id = $id;
        $this->kode_cpmk = $item->kode_cpmk;
        $this->deskripsi_cpmk = $item->deskripsi_cpmk;
        $this->confirmingItemAddEdit = true;
    }

    public function confirmDelete($id)
    {
        Cpmk::where('kurikulum_id', $this->kurikulumId)->findOrFail($id);
        $this->selected_id = $id;
        $this->confirmingItemDeletion = true;
    }

    public function delete()
    {
        Cpmk::where('kurikulum_id', $this->kurikulumId)
            ->where('id', $this->selected_id)
            ->delete();
        $this->confirmingItemDeletion = false;
        session()->flash('message', 'Data CPMK berhasil dihapus.');
    }
}
