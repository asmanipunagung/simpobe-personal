<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithKurikulumFilter;
use App\Models\Cpl;
use App\Models\CplMk;
use App\Models\MataKuliah;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use OpenSpout\Reader\XLSX\Reader;

class CplMkManager extends Component
{
    use WithFileUploads;
    use WithKurikulumFilter;

    public $kode_cpl;

    public $kode_mk;

    public $selected_id;

    public $confirmingItemDeletion = false;

    public $confirmingItemAddEdit = false;

    public $confirmingImport = false;

    public $search_mk = '';

    public $search_table = '';

    #[Locked]
    public $prodi;

    public $file_import;

    protected $rules = [
        'kode_cpl' => 'required',
        'kode_mk' => 'required',
    ];

    public function getModelClass(): string
    {
        return CplMk::class;
    }

    public function getSearchableFields(): array
    {
        return ['kode_cpl', 'kode_mk'];
    }

    public function mount()
    {
        $this->prodi = Auth::user()->profil->prodi ?? null;
        if (! $this->prodi) {
            session()->flash('error', 'Data Prodi tidak ditemukan. Pastikan profil Anda sudah terisi.');
        }
        $this->initKurikulumFilter();
    }

    public function render()
    {
        $filtered_mk = MataKuliah::where('prodi', $this->prodi)
            ->where('kurikulum_id', $this->kurikulumId)
            ->where(function ($query) {
                $query->where('nama_mk', 'like', '%'.$this->search_mk.'%')
                    ->orWhere('kode_mk', 'like', '%'.$this->search_mk.'%');
            })
            ->orderBy('smt', 'asc')
            ->orderBy('kode_mk', 'asc')
            ->get();

        $cpl_mks_query = CplMk::with([
            'cpl' => function ($q) {
                $q->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId);
            },
            'mataKuliah' => function ($q) {
                $q->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId);
            },
        ])
            ->where('prodi', $this->prodi)
            ->where('kurikulum_id', $this->kurikulumId)
            ->when($this->search_table, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('kode_cpl', 'like', '%'.$this->search_table.'%')
                        ->orWhere('kode_mk', 'like', '%'.$this->search_table.'%')
                        ->orWhereHas('mataKuliah', function ($mk) {
                            $mk->where('nama_mk', 'like', '%'.$this->search_table.'%');
                        })
                        ->orWhereHas('cpl', function ($c) {
                            $c->where('deskripsi_cpl', 'like', '%'.$this->search_table.'%');
                        });
                });
            })
            ->get();

        return view('livewire.cpl-mk-manager', [
            'cpl_mks' => $cpl_mks_query->sortBy('kode_cpl')->groupBy('kode_cpl'),
            'list_cpl' => Cpl::where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId)->orderBy('kode_cpl', 'asc')->get(),
            'list_mk' => $filtered_mk,
        ]);
    }

    public function showImportModal()
    {
        $this->file_import = null;
        $this->confirmingImport = true;
    }

    public function downloadTemplate()
    {
        return \App\Helpers\ExcelExportHelper::exportTable('cpl_mk', $this->prodi, $this->kurikulumId);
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

                    $cplKode = isset($cells[1]) ? trim((string) $cells[1]) : null;
                    $mkKode = isset($cells[2]) ? trim((string) $cells[2]) : null;
                    $prodiFile = isset($cells[3]) ? trim((string) $cells[3]) : null;

                    if (! $cplKode || ! $mkKode || ! $prodiFile) {
                        continue;
                    }

                    CplMk::updateOrCreate(
                        [
                            'kode_cpl' => $cplKode,
                            'kode_mk' => $mkKode,
                            'prodi' => $prodiFile,
                            'kurikulum_id' => $this->kurikulumId,
                        ],
                        ['prodi' => $prodiFile]
                    );
                    $successCount++;
                }
            }
            DB::commit();
            $this->confirmingImport = false;
            session()->flash('message', "Berhasil mengimport $successCount data pemetaan CPL-MK.");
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
        $this->reset(['kode_cpl', 'kode_mk', 'selected_id', 'search_mk']);
        $this->confirmingItemAddEdit = true;
    }

    public function edit($id)
    {
        $item = CplMk::where('prodi', $this->prodi)
            ->where('kurikulum_id', $this->kurikulumId)
            ->findOrFail($id);
        $this->selected_id = $id;
        $this->kode_cpl = $item->kode_cpl;
        $this->kode_mk = $item->kode_mk;
        $this->confirmingItemAddEdit = true;
    }

    public function save()
    {
        $this->validate();
        CplMk::updateOrCreate(
            ['id' => $this->selected_id],
            [
                'kurikulum_id' => $this->kurikulumId,
                'kode_cpl' => $this->kode_cpl,
                'kode_mk' => $this->kode_mk,
                'prodi' => $this->prodi,
            ]
        );
        $this->confirmingItemAddEdit = false;
        session()->flash('message', 'Data berhasil disimpan.');
    }

    public function confirmDelete($id)
    {
        $this->selected_id = $id;
        $this->confirmingItemDeletion = true;
    }

    public function delete()
    {
        CplMk::where('prodi', $this->prodi)
            ->where('kurikulum_id', $this->kurikulumId)
            ->findOrFail($this->selected_id)
            ->delete();
        $this->confirmingItemDeletion = false;
        session()->flash('message', 'Data berhasil dihapus.');
    }
}
