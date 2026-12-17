<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithKurikulumFilter;
use App\Models\SubCpmk;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use OpenSpout\Reader\XLSX\Reader;

class SubCpmkManager extends Component
{
    use WithFileUploads;
    use WithKurikulumFilter;

    public $kode_sub_cpmk;

    public $uraian_sub_cpmk;

    public $materi_pembelajaran;

    public $selected_id;

    public $search = '';

    #[Locked]
    public $prodi;

    public $confirmingItemDeletion = false;

    public $confirmingItemAddEdit = false;

    public $confirmingImport = false;

    public $file_import;

    protected $rules = [
        'kode_sub_cpmk' => 'required|string|max:50',
        'uraian_sub_cpmk' => 'required|string',
        'materi_pembelajaran' => 'required|string',
    ];

    public function getModelClass(): string
    {
        return SubCpmk::class;
    }

    public function getSearchableFields(): array
    {
        return ['kode_sub_cpmk', 'uraian_sub_cpmk', 'materi_pembelajaran'];
    }

    public function mount()
    {
        $this->prodi = Auth::user()->profil->prodi ?? null;
        $this->initKurikulumFilter();
    }

    public function render()
    {
        $query = SubCpmk::where('kurikulum_id', $this->kurikulumId);

        $sub_cpmks = $query->when($this->search, function ($query) {
            $query->where(function ($q) {
                $q->where('kode_sub_cpmk', 'like', '%'.$this->search.'%')
                    ->orWhere('uraian_sub_cpmk', 'like', '%'.$this->search.'%')
                    ->orWhere('materi_pembelajaran', 'like', '%'.$this->search.'%');
            });
        })
            ->orderBy('kode_sub_cpmk', 'asc')
            ->get();

        return view('livewire.sub-cpmk-manager', [
            'sub_cpmks' => $sub_cpmks,
        ]);
    }

    public function showImportModal()
    {
        $this->file_import = null;
        $this->confirmingImport = true;
    }

    public function downloadTemplate()
    {
        return \App\Helpers\ExcelExportHelper::exportTable('sub_cpmk', $this->prodi, $this->kurikulumId);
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
                    $uraian = isset($cells[2]) ? trim((string) $cells[2]) : null;
                    $materi = isset($cells[3]) ? trim((string) $cells[3]) : null;
                    $prodiFile = isset($cells[4]) ? trim((string) $cells[4]) : null;

                    if (! $kode || ! $prodiFile) {
                        continue;
                    }

                    SubCpmk::updateOrCreate(
                        [
                            'kode_sub_cpmk' => $kode,
                            'kurikulum_id' => $this->kurikulumId,
                        ],
                        [
                            'prodi' => $prodiFile,
                            'uraian_sub_cpmk' => $uraian,
                            'materi_pembelajaran' => $materi,
                        ]
                    );
                    $successCount++;
                }
            }
            DB::commit();
            $this->confirmingImport = false;
            session()->flash('message', "Berhasil mengimport $successCount data Sub-CPMK.");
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
        $this->dispatch('sub-cpmk-modal-opened');
    }

    private function resetInputFields()
    {
        $this->kode_sub_cpmk = '';
        $this->uraian_sub_cpmk = '';
        $this->materi_pembelajaran = '';
        $this->selected_id = null;
    }

    public function save()
    {
        if (! Auth::user()->isKaprodiOrSetara() && strtolower(Auth::user()->role) !== 'dosen') {
            abort(403, 'Unauthorized');
        }

        $this->validate();

        if (Auth::user()->isKaprodiOrSetara()) {
            $existing = SubCpmk::where('kurikulum_id', $this->kurikulumId)
                ->where('kode_sub_cpmk', $this->kode_sub_cpmk)
                ->first();

            $targetId = $existing?->id ?: $this->selected_id;

            $match = $targetId
                ? ['id' => $targetId]
                : ['kurikulum_id' => $this->kurikulumId, 'kode_sub_cpmk' => $this->kode_sub_cpmk];

            SubCpmk::updateOrCreate($match, [
                'kurikulum_id' => $this->kurikulumId,
                'kode_sub_cpmk' => $this->kode_sub_cpmk,
                'uraian_sub_cpmk' => $this->uraian_sub_cpmk,
                'materi_pembelajaran' => $this->materi_pembelajaran,
                'prodi' => $this->prodi,
            ]);
        } else {
            // Dosen only allowed to update materi_pembelajaran of existing SubCpmk
            if ($this->selected_id) {
                $sub = SubCpmk::where('prodi', $this->prodi)
                    ->where('kurikulum_id', $this->kurikulumId)
                    ->findOrFail($this->selected_id);
                $sub->update([
                    'materi_pembelajaran' => $this->materi_pembelajaran,
                ]);
            } else {
                abort(403, 'Unauthorized to add new Sub-CPMK');
            }
        }

        $this->confirmingItemAddEdit = false;
        $this->resetInputFields();
        session()->flash('message', 'Data Sub-CPMK berhasil disimpan.');
    }

    public function edit($id)
    {
        $item = SubCpmk::where('kurikulum_id', $this->kurikulumId)->findOrFail($id);
        $this->selected_id = $id;
        $this->kode_sub_cpmk = $item->kode_sub_cpmk;
        $this->uraian_sub_cpmk = $item->uraian_sub_cpmk;
        $this->materi_pembelajaran = $item->materi_pembelajaran;
        $this->confirmingItemAddEdit = true;
        $this->dispatch('sub-cpmk-modal-opened');
    }

    public function confirmDelete($id)
    {
        if (! Auth::user()->isKaprodiOrSetara()) {
            abort(403, 'Unauthorized');
        }
        SubCpmk::where('kurikulum_id', $this->kurikulumId)->findOrFail($id);
        $this->selected_id = $id;
        $this->confirmingItemDeletion = true;
    }

    public function delete()
    {
        if (! Auth::user()->isKaprodiOrSetara()) {
            abort(403, 'Unauthorized');
        }
        SubCpmk::where('kurikulum_id', $this->kurikulumId)
            ->where('id', $this->selected_id)
            ->delete();
        $this->confirmingItemDeletion = false;
        session()->flash('message', 'Data Sub-CPMK berhasil dihapus.');
    }
}
