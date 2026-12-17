<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithKurikulumFilter;
use App\Models\BahanKajian;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use OpenSpout\Reader\XLSX\Reader;

class BahanKajianManager extends Component
{
    use WithFileUploads;
    use WithKurikulumFilter;

    public $bks;

    public $selected_id;

    public $kode_bk;

    public $bahan_kajian;

    public $deskripsi;

    public $referensi;

    public $knowledge_area;

    public $confirmingItemDeletion = false;

    public $confirmingItemAddEdit = false;

    public $confirmingImport = false;

    public $search = '';

    #[Locked]
    public $prodi;

    public $file_import;

    protected $rules = [
        'kode_bk' => 'required|string|max:10',
        'bahan_kajian' => 'required|string',
        'deskripsi' => 'required|string',
        'knowledge_area' => 'required|string',
        'referensi' => 'nullable|string',
    ];

    public function getModelClass(): string
    {
        return BahanKajian::class;
    }

    public function getSearchableFields(): array
    {
        return ['kode_bk', 'bahan_kajian', 'knowledge_area', 'deskripsi'];
    }

    public function mount()
    {
        $this->prodi = Auth::user()->profil->prodi ?? null;
        $this->initKurikulumFilter();
    }

    public function render()
    {
        $query = BahanKajian::where('kurikulum_id', $this->kurikulumId);

        $this->bks = $query->when($this->search, function ($query) {
            $query->where(function ($q) {
                $q->where('kode_bk', 'like', '%'.$this->search.'%')
                    ->orWhere('bahan_kajian', 'like', '%'.$this->search.'%')
                    ->orWhere('knowledge_area', 'like', '%'.$this->search.'%')
                    ->orWhere('deskripsi', 'like', '%'.$this->search.'%');
            });
        })
            ->orderByRaw('LENGTH(kode_bk) ASC, kode_bk ASC')
            ->get();

        return view('livewire.bahan-kajian-manager');
    }

    public function downloadTemplate()
    {
        return \App\Helpers\ExcelExportHelper::exportTable('bahan_kajian', $this->prodi, $this->kurikulumId);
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

        if (! $this->kurikulumId) {
            $list = $this->getKurikulumList();
            $default = $list->where('is_aktif', true)->first() ?: $list->first();
            $this->kurikulumId = $default?->id;
        }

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
                    $desc = isset($cells[3]) ? trim((string) $cells[3]) : null;
                    $ref = isset($cells[4]) ? trim((string) $cells[4]) : null;
                    $area = isset($cells[5]) ? trim((string) $cells[5]) : null;
                    $prodiFile = isset($cells[6]) ? trim((string) $cells[6]) : null;

                    $prodiFile = $prodiFile ?: $this->prodi;

                    if (! $kode || ! $nama || ! $prodiFile) {
                        continue;
                    }

                    BahanKajian::updateOrCreate(
                        [
                            'kode_bk' => $kode,
                            'kurikulum_id' => $this->kurikulumId,
                        ],
                        [
                            'prodi' => $prodiFile,
                            'bahan_kajian' => $nama,
                            'deskripsi' => $desc,
                            'knowledge_area' => $area,
                            'referensi' => $ref,
                        ]
                    );
                    $successCount++;
                }
            }

            DB::commit();
            $this->confirmingImport = false;
            $this->reset(['file_import']);
            session()->flash('message', "Berhasil! $successCount data Bahan Kajian telah diimport.");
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
        $this->kode_bk = '';
        $this->bahan_kajian = '';
        $this->deskripsi = '';
        $this->referensi = '';
        $this->knowledge_area = '';
        $this->selected_id = null;
    }

    public function save()
    {
        $this->validate();

        $existing = BahanKajian::where('kurikulum_id', $this->kurikulumId)
            ->where('kode_bk', $this->kode_bk)
            ->first();

        $targetId = $existing?->id ?: $this->selected_id;

        $match = $targetId
            ? ['id' => $targetId]
            : ['kurikulum_id' => $this->kurikulumId, 'kode_bk' => $this->kode_bk];

        BahanKajian::updateOrCreate($match, [
            'kurikulum_id' => $this->kurikulumId,
            'prodi' => $this->prodi,
            'kode_bk' => $this->kode_bk,
            'bahan_kajian' => $this->bahan_kajian,
            'deskripsi' => $this->deskripsi,
            'referensi' => $this->referensi,
            'knowledge_area' => $this->knowledge_area,
        ]);
        $this->confirmingItemAddEdit = false;
        session()->flash('message', 'Data berhasil disimpan.');
    }

    public function edit($id)
    {
        $item = BahanKajian::where('kurikulum_id', $this->kurikulumId)->findOrFail($id);
        $this->selected_id = $id;
        $this->kode_bk = $item->kode_bk;
        $this->bahan_kajian = $item->bahan_kajian;
        $this->deskripsi = $item->deskripsi;
        $this->referensi = $item->referensi;
        $this->knowledge_area = $item->knowledge_area;
        $this->confirmingItemAddEdit = true;
    }

    public function confirmDelete($id)
    {
        $this->selected_id = $id;
        $this->confirmingItemDeletion = true;
    }

    public function delete()
    {
        BahanKajian::where('kurikulum_id', $this->kurikulumId)
            ->findOrFail($this->selected_id)
            ->delete();
        $this->confirmingItemDeletion = false;
        session()->flash('message', 'Data berhasil dihapus.');
    }
}
