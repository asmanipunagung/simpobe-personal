<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithKurikulumFilter;
use App\Models\BahanKajian;
use App\Models\Cpl;
use App\Models\CplBk;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use OpenSpout\Reader\XLSX\Reader;

class CplBkManager extends Component
{
    use WithFileUploads;
    use WithKurikulumFilter;

    public $kode_bk;

    public $kode_cpl;

    public $selected_id;

    public $confirmingItemDeletion = false;

    public $confirmingItemAddEdit = false;

    public $confirmingImport = false;

    public $search = '';

    #[Locked]
    public $prodi;

    public $file_import;

    protected $rules = [
        'kode_bk' => 'required',
        'kode_cpl' => 'required',
    ];

    public function getModelClass(): string
    {
        return CplBk::class;
    }

    public function getSearchableFields(): array
    {
        return ['kode_bk', 'kode_cpl'];
    }

    public function mount()
    {
        $this->prodi = Auth::user()->profil->prodi ?? null;
        if (! $this->prodi) {
            session()->flash('error', 'Data Prodi tidak ditemukan pada profil Anda.');
        }
        $this->initKurikulumFilter();
    }

    public function render()
    {
        $query = CplBk::with([
            'bahanKajian' => function ($q) {
                $q->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId);
            },
            'cpl' => function ($q) {
                $q->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId);
            },
        ])
            ->where('prodi', $this->prodi)
            ->where('kurikulum_id', $this->kurikulumId)
            ->whereHas('bahanKajian', function ($q) {
                $q->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId);
            })
            ->whereHas('cpl', function ($q) {
                $q->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId);
            })
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('kode_bk', 'like', '%'.$this->search.'%')
                        ->orWhere('kode_cpl', 'like', '%'.$this->search.'%')
                        ->orWhereHas('bahanKajian', function ($bk) {
                            $bk->where('bahan_kajian', 'like', '%'.$this->search.'%');
                        })
                        ->orWhereHas('cpl', function ($cpl) {
                            $cpl->where('deskripsi_cpl', 'like', '%'.$this->search.'%');
                        });
                });
            });

        return view('livewire.cpl-bk-manager', [
            'cpl_bks' => $query->get()->groupBy('kode_bk'),

            'list_bk' => BahanKajian::where('prodi', $this->prodi)
                ->where('kurikulum_id', $this->kurikulumId)
                ->orderBy('kode_bk')
                ->get(),

            'list_cpl' => Cpl::where('prodi', $this->prodi)
                ->where('kurikulum_id', $this->kurikulumId)
                ->orderBy('kode_cpl')
                ->get(),
        ]);
    }

    public function downloadTemplate()
    {
        return \App\Helpers\ExcelExportHelper::exportTable('cpl_bk', $this->prodi, $this->kurikulumId);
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

                    $bkKode = isset($cells[1]) ? trim((string) $cells[1]) : null;
                    $cplKode = isset($cells[2]) ? trim((string) $cells[2]) : null;
                    $prodiFile = isset($cells[3]) ? trim((string) $cells[3]) : null;

                    if (! $bkKode || ! $cplKode || ! $prodiFile) {
                        continue;
                    }

                    CplBk::updateOrCreate(
                        [
                            'kode_bk' => $bkKode,
                            'kode_cpl' => $cplKode,
                            'prodi' => $prodiFile,
                            'kurikulum_id' => $this->kurikulumId,
                        ],
                        [
                            'prodi' => $prodiFile,
                        ]
                    );
                    $successCount++;
                }
            }

            DB::commit();
            $this->confirmingImport = false;
            session()->flash('message', "Berhasil mengimport $successCount data pemetaan.");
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
        $this->reset(['kode_bk', 'kode_cpl', 'selected_id']);
        $this->confirmingItemAddEdit = true;
    }

    public function save()
    {
        $this->validate();
        CplBk::updateOrCreate(['id' => $this->selected_id], [
            'kurikulum_id' => $this->kurikulumId,
            'kode_bk' => $this->kode_bk,
            'kode_cpl' => $this->kode_cpl,
            'prodi' => $this->prodi,
        ]);
        $this->confirmingItemAddEdit = false;
        session()->flash('message', 'Data berhasil disimpan.');
    }

    public function edit($id)
    {
        $item = CplBk::where('prodi', $this->prodi)
            ->where('kurikulum_id', $this->kurikulumId)
            ->findOrFail($id);
        $this->selected_id = $id;
        $this->kode_bk = $item->kode_bk;
        $this->kode_cpl = $item->kode_cpl;
        $this->confirmingItemAddEdit = true;
    }

    public function confirmDelete($id)
    {
        $this->selected_id = $id;
        $this->confirmingItemDeletion = true;
    }

    public function delete()
    {
        CplBk::where('prodi', $this->prodi)
            ->where('kurikulum_id', $this->kurikulumId)
            ->findOrFail($this->selected_id)
            ->delete();
        $this->confirmingItemDeletion = false;
        session()->flash('message', 'Data berhasil dihapus.');
    }
}
