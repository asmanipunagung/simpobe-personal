<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithKurikulumFilter;
use App\Models\BahanKajian;
use App\Models\BkMk;
use App\Models\MataKuliah;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use OpenSpout\Reader\XLSX\Reader;

class BkMkManager extends Component
{
    use WithFileUploads;
    use WithKurikulumFilter;

    public $kode_mk;

    public $kode_bk;

    public $selected_id;

    public $confirmingItemDeletion = false;

    public $confirmingItemAddEdit = false;

    public $confirmingImport = false;

    public $search = '';

    #[Locked]
    public $prodi;

    public $file_import;

    protected $rules = [
        'kode_mk' => 'required',
        'kode_bk' => 'required',
    ];

    public function getModelClass(): string
    {
        return BkMk::class;
    }

    public function getSearchableFields(): array
    {
        return ['kode_mk', 'kode_bk'];
    }

    public function mount()
    {
        $this->prodi = Auth::user()->profil->prodi ?? null;
        if (! $this->prodi) {
            session()->flash('error', 'Profil prodi tidak ditemukan. Silakan hubungi admin.');
        }
        $this->initKurikulumFilter();
    }

    public function render()
    {
        $query = BkMk::with([
            'mataKuliah' => function ($q) {
                $q->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId);
            },
            'bahanKajian' => function ($q) {
                $q->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId);
            },
        ])
            ->where('prodi', $this->prodi)
            ->where('kurikulum_id', $this->kurikulumId)
            ->whereHas('mataKuliah', function ($q) {
                $q->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId);
            })
            ->whereHas('bahanKajian', function ($q) {
                $q->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId);
            })
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('kode_mk', 'like', '%'.$this->search.'%')
                        ->orWhere('kode_bk', 'like', '%'.$this->search.'%');
                });
            });

        return view('livewire.bk-mk-manager', [
            'bk_mks' => $query->get()->sortBy(function ($item) {
                return $item->mataKuliah->smt ?? 0;
            })->groupBy('kode_mk'),

            'list_mk' => MataKuliah::where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId)->orderBy('smt')->get(),
            'list_bk' => BahanKajian::where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId)->orderBy('kode_bk')->get(),
        ]);
    }

    public function showModal()
    {
        $this->reset(['kode_mk', 'kode_bk', 'selected_id']);
        $this->confirmingItemAddEdit = true;
    }

    public function edit($id)
    {
        $item = BkMk::where('prodi', $this->prodi)
            ->where('kurikulum_id', $this->kurikulumId)
            ->findOrFail($id);
        $this->selected_id = $id;
        $this->kode_mk = $item->kode_mk;
        $this->kode_bk = $item->kode_bk;
        $this->confirmingItemAddEdit = true;
    }

    public function save()
    {
        $this->validate();

        $cekMk = MataKuliah::where('kode_mk', $this->kode_mk)->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId)->exists();
        $cekBk = BahanKajian::where('kode_bk', $this->kode_bk)->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId)->exists();

        if (! $cekMk || ! $cekBk) {
            session()->flash('error', 'Mata Kuliah atau Bahan Kajian tidak valid untuk prodi Anda.');

            return;
        }

        BkMk::updateOrCreate(['id' => $this->selected_id], [
            'kurikulum_id' => $this->kurikulumId,
            'kode_mk' => $this->kode_mk,
            'kode_bk' => $this->kode_bk,
            'prodi' => $this->prodi,
        ]);

        $this->confirmingItemAddEdit = false;
        session()->flash('message', 'Pemetaan berhasil disimpan.');
    }

    public function confirmDelete($id)
    {
        $this->selected_id = $id;
        $this->confirmingItemDeletion = true;
    }

    public function delete()
    {
        BkMk::where('prodi', $this->prodi)
            ->where('kurikulum_id', $this->kurikulumId)
            ->findOrFail($this->selected_id)
            ->delete();
        $this->confirmingItemDeletion = false;
        session()->flash('message', 'Pemetaan berhasil dihapus.');
    }

    public function showImportModal()
    {
        $this->file_import = null;
        $this->confirmingImport = true;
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
                    $mkKode = isset($cells[1]) ? trim((string) $cells[1]) : null;
                    $bkKode = isset($cells[2]) ? trim((string) $cells[2]) : null;

                    if (! $mkKode || ! $bkKode) {
                        continue;
                    }

                    $isValidMk = MataKuliah::where('kode_mk', $mkKode)->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId)->exists();
                    $isValidBk = BahanKajian::where('kode_bk', $bkKode)->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId)->exists();

                    if ($isValidMk && $isValidBk) {
                        BkMk::updateOrCreate(
                            [
                                'kode_mk' => $mkKode,
                                'kode_bk' => $bkKode,
                                'prodi' => $this->prodi,
                                'kurikulum_id' => $this->kurikulumId,
                            ],
                            ['prodi' => $this->prodi]
                        );
                        $successCount++;
                    }
                }
            }

            DB::commit();
            $this->confirmingImport = false;
            session()->flash('message', "Berhasil mengimport $successCount data yang sesuai dengan prodi Anda.");
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            session()->flash('error', 'Gagal Import: '.$e->getMessage());
        } finally {
            $reader->close();
        }
    }

    public function downloadTemplate()
    {
        return \App\Helpers\ExcelExportHelper::exportTable('bk_mk', $this->prodi, $this->kurikulumId);
    }
}
