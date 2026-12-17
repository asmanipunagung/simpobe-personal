<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithKurikulumFilter;
use App\Models\Cpl;
use App\Models\CplPl;
use App\Models\ProfilLulusan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use OpenSpout\Reader\XLSX\Reader;

class CplPlManager extends Component
{
    use WithFileUploads;
    use WithKurikulumFilter;

    public $cpl_pls;

    public $kode_cpl;

    public $kode_pl;

    public $selected_id;

    public $confirmingItemDeletion = false;

    public $confirmingItemAddEdit = false;

    public $confirmingImport = false;

    public $file_import;

    public $search = '';

    #[Locked]
    public $prodi;

    protected $rules = [
        'kode_cpl' => 'required',
        'kode_pl' => 'required',
    ];

    public function getModelClass(): string
    {
        return CplPl::class;
    }

    public function getSearchableFields(): array
    {
        return ['kode_cpl', 'kode_pl'];
    }

    public function mount()
    {
        $this->prodi = Auth::user()->profil->prodi ?? null;
        if (! $this->prodi) {
            session()->flash('error', 'Akses ditolak: Data Prodi tidak ditemukan pada profil Anda.');
        }
        $this->initKurikulumFilter();
    }

    public function render()
    {
        $this->cpl_pls = CplPl::with([
            'cpl' => function ($q) {
                $q->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId);
            },
            'pl' => function ($q) {
                $q->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId);
            },
        ])
            ->where('prodi', $this->prodi)
            ->where('kurikulum_id', $this->kurikulumId)
            ->whereHas('cpl', function ($q) {
                $q->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId);
            })
            ->whereHas('pl', function ($q) {
                $q->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId);
            })
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('kode_cpl', 'like', '%'.$this->search.'%')
                        ->orWhere('kode_pl', 'like', '%'.$this->search.'%')
                        ->orWhereHas('cpl', function ($sub) {
                            $sub->where('deskripsi_cpl', 'like', '%'.$this->search.'%');
                        })
                        ->orWhereHas('pl', function ($sub) {
                            $sub->where('profesi', 'like', '%'.$this->search.'%');
                        });
                });
            })
            ->orderBy('kode_cpl')
            ->get();

        return view('livewire.cpl-pl-manager', [
            'list_cpl' => Cpl::where('prodi', $this->prodi)
                ->where('kurikulum_id', $this->kurikulumId)
                ->orderBy('kode_cpl')
                ->get(),

            'list_pl' => ProfilLulusan::where('prodi', $this->prodi)
                ->where('kurikulum_id', $this->kurikulumId)
                ->orderBy('kode_pl')
                ->get(),
        ]);
    }

    public function showModal()
    {
        abort_if(! Auth::user()->isKaprodiOrSetara(), 403);
        $this->reset(['kode_cpl', 'kode_pl', 'selected_id']);
        $this->confirmingItemAddEdit = true;
    }

    public function save()
    {
        abort_if(! Auth::user()->isKaprodiOrSetara(), 403);
        $this->validate();

        CplPl::updateOrCreate(['id' => $this->selected_id], [
            'kurikulum_id' => $this->kurikulumId,
            'kode_cpl' => $this->kode_cpl,
            'kode_pl' => $this->kode_pl,
            'prodi' => $this->prodi,
        ]);

        $this->confirmingItemAddEdit = false;
        session()->flash('message', 'Data relasi berhasil disimpan.');
    }

    public function edit($id)
    {
        abort_if(! Auth::user()->isKaprodiOrSetara(), 403);
        $item = CplPl::where('prodi', $this->prodi)
            ->where('kurikulum_id', $this->kurikulumId)
            ->findOrFail($id);

        $this->selected_id = $id;
        $this->kode_cpl = $item->kode_cpl;
        $this->kode_pl = $item->kode_pl;
        $this->confirmingItemAddEdit = true;
    }

    public function confirmDelete($id)
    {
        abort_if(! Auth::user()->isKaprodiOrSetara(), 403);
        $item = CplPl::where('prodi', $this->prodi)
            ->where('kurikulum_id', $this->kurikulumId)
            ->findOrFail($id);
        $this->selected_id = $id;
        $this->confirmingItemDeletion = true;
    }

    public function delete()
    {
        abort_if(! Auth::user()->isKaprodiOrSetara(), 403);
        CplPl::where('prodi', $this->prodi)
            ->where('kurikulum_id', $this->kurikulumId)
            ->findOrFail($this->selected_id)
            ->delete();
        $this->confirmingItemDeletion = false;
        session()->flash('message', 'Data relasi berhasil dihapus.');
    }

    public function showImportModal()
    {
        abort_if(! Auth::user()->isKaprodiOrSetara(), 403);
        $this->file_import = null;
        $this->confirmingImport = true;
    }

    public function downloadTemplate()
    {
        return \App\Helpers\ExcelExportHelper::exportTable('cpl_pl', $this->prodi, $this->kurikulumId);
    }

    public function importProses()
    {
        abort_if(! Auth::user()->isKaprodiOrSetara(), 403);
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

                    $kode_cpl = isset($cells[1]) ? trim((string) $cells[1]) : null;
                    $kode_pl = isset($cells[2]) ? trim((string) $cells[2]) : null;
                    $prodi_file = isset($cells[3]) ? trim((string) $cells[3]) : null;

                    if ($kode_cpl && $kode_pl && $prodi_file) {
                        CplPl::updateOrCreate(
                            [
                                'kode_cpl' => $kode_cpl,
                                'kode_pl' => $kode_pl,
                                'prodi' => $prodi_file,
                                'kurikulum_id' => $this->kurikulumId,
                            ],
                            [
                                'prodi' => $prodi_file,
                            ]
                        );
                        $successCount++;
                    }
                }
            }
            DB::commit();
            $this->confirmingImport = false;
            session()->flash('message', "Berhasil mengimport $successCount data dari excel.");
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Gagal: '.$e->getMessage());
        } finally {
            $reader->close();
        }
    }
}
