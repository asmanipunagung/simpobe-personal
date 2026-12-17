<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithKurikulumFilter;
use App\Models\Cpl;
use App\Models\Cpmk;
use App\Models\MataKuliah;
use App\Models\RelasiCapaian;
use App\Models\SubCpmk;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use OpenSpout\Reader\XLSX\Reader;

class RelasiCapaianManager extends Component
{
    use WithFileUploads;
    use WithKurikulumFilter;

    public $relasis;

    public $kode_mk;

    public $kode_cpl;

    public $selected_cpl_id;

    public $kode_cpmk;

    public $kode_sub_cpmk;

    public $selected_id;

    public $search = '';

    public $searchMK = '';

    #[Locked]
    public $prodi;

    // Preview & Inline Properties
    public $desc_cpl = '';

    public $desc_cpmk = '';

    public $desc_sub = '';

    public $is_creating_cpmk = false;

    public $is_creating_sub = false;

    public $new_deskripsi_cpmk = '';

    public $new_uraian_sub = '';

    public $new_materi_pembelajaran = '';

    public $confirmingItemDeletion = false;

    public $confirmingItemAddEdit = false;

    // Import Properties
    public $confirmingImport = false;

    public $file_import;

    protected $rules = [
        'kode_mk' => 'required',
        'kode_cpl' => 'required',
        'kode_cpmk' => 'required',
        'kode_sub_cpmk' => 'required',
    ];

    public function getModelClass(): string
    {
        return RelasiCapaian::class;
    }

    public function getSearchableFields(): array
    {
        return ['kode_mk', 'kode_cpl', 'kode_cpmk', 'kode_sub_cpmk'];
    }

    public function mount()
    {
        $user = Auth::user();
        $this->prodi = trim($user->profil->prodi ?? '');
        if (! $this->prodi) {
            session()->flash('error', 'Data Profil Prodi tidak ditemukan.');
        }
        $this->initKurikulumFilter();
    }

    public function syncData()
    {
        if (empty($this->prodi)) {
            session()->flash('error', 'Profil prodi tidak ditemukan.');

            return;
        }

        try {
            DB::transaction(function () {
                $prodi = $this->prodi;
                $kurikulumId = $this->kurikulumId;

                $pemetaans = DB::table('pemetaan_mk_cpl_cpmk')
                    ->where('prodi', $prodi)
                    ->where('kurikulum_id', $kurikulumId)
                    ->get();

                foreach ($pemetaans as $p) {
                    $cpmkNum = preg_replace('/[^0-9]/', '', $p->kode_cpmk);

                    $subCpmks = DB::table('sub_cpmks')
                        ->where('prodi', $prodi)
                        ->where('kurikulum_id', $kurikulumId)
                        ->where(function ($q) use ($p, $cpmkNum) {
                            $q->where('kode_sub_cpmk', 'like', '%CPMK'.$cpmkNum.'%')
                                ->orWhere('kode_sub_cpmk', 'like', '%'.$p->kode_cpmk.'%');
                        })
                        ->get();

                    foreach ($subCpmks as $sub) {
                        RelasiCapaian::updateOrCreate([
                            'kode_mk' => $p->kode_mk,
                            'kode_cpl' => $p->kode_cpl,
                            'kode_cpmk' => $p->kode_cpmk,
                            'kode_sub_cpmk' => $sub->kode_sub_cpmk,
                            'prodi' => $prodi,
                            'kurikulum_id' => $kurikulumId,
                        ], [
                            'prodi' => $prodi,
                            'kurikulum_id' => $kurikulumId,
                        ]);
                    }
                }

                $validMk = DB::table('mata_kuliahs')->where('prodi', $prodi)->where('kurikulum_id', $kurikulumId)->pluck('kode_mk')->toArray();
                $validCpl = DB::table('cpls')->where('prodi', $prodi)->where('kurikulum_id', $kurikulumId)->pluck('kode_cpl')->toArray();
                $validCpmk = DB::table('cpmks')->where('prodi', $prodi)->where('kurikulum_id', $kurikulumId)->pluck('kode_cpmk')->toArray();
                $validSub = DB::table('sub_cpmks')->where('prodi', $prodi)->where('kurikulum_id', $kurikulumId)->pluck('kode_sub_cpmk')->toArray();

                RelasiCapaian::where('prodi', $prodi)
                    ->where('kurikulum_id', $kurikulumId)
                    ->where(function ($q) use ($validMk, $validCpl, $validCpmk, $validSub) {
                        $q->whereNotIn('kode_mk', $validMk)
                            ->orWhereNotIn('kode_cpl', $validCpl)
                            ->orWhereNotIn('kode_cpmk', $validCpmk)
                            ->orWhereNotIn('kode_sub_cpmk', $validSub);
                    })
                    ->delete();
            });

            session()->flash('message', 'Sinkronisasi relasi capaian berhasil diperbarui!');
        } catch (\Exception $e) {
            session()->flash('error', 'Gagal Sinkronisasi: '.$e->getMessage());
        }
    }

    // --- LOGIKA IMPORT ---
    public function showImportModal()
    {
        $this->file_import = null;
        $this->confirmingImport = true;
    }

    public function downloadTemplate()
    {
        return \App\Helpers\ExcelExportHelper::exportTable('relasi_capaian', $this->prodi, $this->kurikulumId);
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

                    $mk = isset($cells[1]) ? trim((string) $cells[1]) : null;
                    $cpl = isset($cells[2]) ? trim((string) $cells[2]) : null;
                    $cpmk = isset($cells[3]) ? trim((string) $cells[3]) : null;
                    $sub = isset($cells[4]) ? trim((string) $cells[4]) : null;

                    if ($mk && $sub) {
                        RelasiCapaian::updateOrCreate(
                            [
                                'kode_mk' => $mk,
                                'kode_cpl' => $cpl,
                                'kode_cpmk' => $cpmk,
                                'kode_sub_cpmk' => $sub,
                                'kurikulum_id' => $this->kurikulumId,
                                'prodi' => $this->prodi,
                            ],
                            [
                                'prodi' => $this->prodi,
                            ]
                        );
                        $successCount++;
                    }
                }
            }
            DB::commit();
            $this->confirmingImport = false;
            session()->flash('message', "Berhasil mengimport $successCount relasi capaian ke prodi {$this->prodi}.");
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Gagal Import: '.$e->getMessage());
        } finally {
            $reader->close();
        }
    }

    public function updatedKodeCpl($value)
    {
        $this->desc_cpl = Cpl::where('kode_cpl', $value)->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId)->first()->deskripsi_cpl ?? '';
        $this->kode_cpmk = '';
        $this->desc_cpmk = '';
    }

    public function updatedKodeCpmk($value)
    {
        $this->desc_cpmk = Cpmk::where('kode_cpmk', $value)->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId)->first()->deskripsi_cpmk ?? '';
        $this->kode_sub_cpmk = '';
        $this->desc_sub = '';
    }

    public function updatedKodeSubCpmk($value)
    {
        $this->desc_sub = SubCpmk::where('kode_sub_cpmk', $value)->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId)->first()->uraian_sub_cpmk ?? '';
    }

    public function render()
    {
        $prodi = $this->prodi;
        $kurikulumId = $this->kurikulumId;
        $isKosong = empty($prodi) || $prodi === 'Kosong';

        $matchedProdi = \App\Models\Prodi::findByNameFlexible($prodi);
        $cleanName = trim(preg_replace('/^(S1|S2|D3|D4|Profesi)\s+/i', '', $prodi));
        $prodiVariants = array_unique(array_filter([
            $prodi,
            $matchedProdi?->nama_prodi,
            $cleanName,
            'S1 '.$cleanName,
        ]));

        $applyProdi = function ($query) use ($prodiVariants, $isKosong) {
            if ($isKosong) {
                return $query->where(function ($q) {
                    $q->whereNull('prodi')->orWhere('prodi', '')->orWhere('prodi', 'Kosong');
                });
            }

            return $query->whereIn('prodi', $prodiVariants);
        };

        $list_mk = [];
        if (strlen($this->searchMK) > 0) {
            $list_mk_query = MataKuliah::query()->where('kurikulum_id', $kurikulumId);
            $applyProdi($list_mk_query);
            $list_mk = $list_mk_query->where(function ($query) {
                $query->where('kode_mk', 'like', '%'.$this->searchMK.'%')
                    ->orWhere('nama_mk', 'like', '%'.$this->searchMK.'%');
            })->take(5)->get();
        }

        $cpmk_query = Cpmk::query()->where('kurikulum_id', $kurikulumId);
        $applyProdi($cpmk_query);
        $list_cpmk = $cpmk_query->orderBy('kode_cpmk')->get();

        $sub_query = SubCpmk::query()->where('kurikulum_id', $kurikulumId);
        $applyProdi($sub_query);
        $list_sub_cpmk = $this->kode_cpmk
            ? $sub_query->where('kode_sub_cpmk', 'like', '%CPMK'.preg_replace('/[^0-9]/', '', $this->kode_cpmk).'%')->get()
            : collect();

        $relasiQuery = RelasiCapaian::with([
            'mataKuliah' => fn ($q) => $applyProdi($q->where('kurikulum_id', $kurikulumId)),
            'cpl' => fn ($q) => $applyProdi($q->where('kurikulum_id', $kurikulumId)),
            'cpmk' => fn ($q) => $applyProdi($q->where('kurikulum_id', $kurikulumId)),
            'subCpmk' => fn ($q) => $applyProdi($q->where('kurikulum_id', $kurikulumId)),
        ])->where('kurikulum_id', $kurikulumId);
        $applyProdi($relasiQuery);

        $this->relasis = $relasiQuery
            ->whereHas('mataKuliah', fn ($q) => $applyProdi($q->where('kurikulum_id', $kurikulumId)))
            ->whereHas('cpl', fn ($q) => $applyProdi($q->where('kurikulum_id', $kurikulumId)))
            ->whereHas('cpmk', fn ($q) => $applyProdi($q->where('kurikulum_id', $kurikulumId)))
            ->whereHas('subCpmk', fn ($q) => $applyProdi($q->where('kurikulum_id', $kurikulumId)))
            ->when($this->search, function ($query) use ($applyProdi, $kurikulumId) {
                $query->where(function ($q) use ($applyProdi, $kurikulumId) {
                    $q->where('kode_mk', 'like', '%'.$this->search.'%')
                        ->orWhere('kode_cpl', 'like', '%'.$this->search.'%')
                        ->orWhere('kode_cpmk', 'like', '%'.$this->search.'%')
                        ->orWhere('kode_sub_cpmk', 'like', '%'.$this->search.'%')
                        ->orWhereHas('mataKuliah', fn ($sub) => $applyProdi($sub->where('kurikulum_id', $kurikulumId))->where('nama_mk', 'like', '%'.$this->search.'%'))
                        ->orWhereHas('cpmk', fn ($sub) => $applyProdi($sub->where('kurikulum_id', $kurikulumId))->where('deskripsi_cpmk', 'like', '%'.$this->search.'%'));
                });
            })
            ->orderBy('kode_mk')
            ->orderBy('kode_cpl')
            ->orderBy('kode_cpmk')
            ->get();

        $cpl_query = Cpl::query()->where('kurikulum_id', $kurikulumId);
        $applyProdi($cpl_query);

        return view('livewire.relasi-capaian-manager', [
            'list_mk' => $list_mk,
            'list_cpl' => $cpl_query->orderBy('kode_cpl')->get(),
            'list_cpmk' => $list_cpmk,
            'list_sub_cpmk' => $list_sub_cpmk,
        ]);
    }

    public function selectMK($kode, $nama)
    {
        $this->kode_mk = $kode;
        $this->searchMK = $kode.' - '.$nama;
    }

    public function toggleCreateCpmk()
    {
        $this->is_creating_cpmk = ! $this->is_creating_cpmk;
        if ($this->is_creating_cpmk && $this->kode_cpl) {
            $cplNumber = preg_replace('/[^0-9]/', '', $this->kode_cpl);
            $this->kode_cpmk = 'CPMK'.$cplNumber;
        }
    }

    public function toggleCreateSub()
    {
        $this->is_creating_sub = ! $this->is_creating_sub;
        if ($this->is_creating_sub && $this->kode_cpmk) {
            $cpmkNumber = preg_replace('/[^0-9]/', '', $this->kode_cpmk);
            if ($this->prodi === 'S1 Hukum' && strlen($cpmkNumber) === 4) {
                $prefix = 'Sub-CPMK'.$cpmkNumber;
                $maxSub = SubCpmk::where('prodi', $this->prodi)
                    ->where('kurikulum_id', $this->kurikulumId)
                    ->where('kode_sub_cpmk', 'like', $prefix.'%')
                    ->orderByRaw('CAST(SUBSTRING(kode_sub_cpmk, 13) AS UNSIGNED) DESC')
                    ->first();
                if ($maxSub) {
                    $lastDigits = substr($maxSub->kode_sub_cpmk, 12);
                    $nextSeq = intval($lastDigits) + 1;
                    $this->kode_sub_cpmk = $prefix.str_pad($nextSeq, 2, '0', STR_PAD_LEFT);
                } else {
                    $this->kode_sub_cpmk = $prefix.'01';
                }
            } else {
                $prefix = 'Sub-CPMK'.$cpmkNumber;
                $maxSub = SubCpmk::where('prodi', $this->prodi)
                    ->where('kurikulum_id', $this->kurikulumId)
                    ->where('kode_sub_cpmk', 'like', $prefix.'%')
                    ->orderByRaw('CAST(SUBSTRING(kode_sub_cpmk, 12) AS UNSIGNED) DESC')
                    ->first();
                if ($maxSub) {
                    $lastDigits = substr($maxSub->kode_sub_cpmk, 11);
                    $nextSeq = intval($lastDigits) + 1;
                    $this->kode_sub_cpmk = $prefix.$nextSeq;
                } else {
                    $this->kode_sub_cpmk = $prefix.'1';
                }
            }
        }
    }

    public function showModal()
    {
        $this->reset([
            'kode_mk', 'searchMK', 'kode_cpl', 'kode_cpmk', 'kode_sub_cpmk', 'selected_id',
            'is_creating_cpmk', 'is_creating_sub', 'desc_cpl', 'desc_cpmk', 'desc_sub',
            'new_deskripsi_cpmk', 'new_uraian_sub', 'new_materi_pembelajaran',
        ]);
        $this->confirmingItemAddEdit = true;
    }

    public function save()
    {
        $this->validate();

        if ($this->is_creating_cpmk) {
            Cpmk::updateOrCreate(
                ['kode_cpmk' => $this->kode_cpmk, 'prodi' => $this->prodi, 'kurikulum_id' => $this->kurikulumId],
                ['deskripsi_cpmk' => $this->new_deskripsi_cpmk]
            );
        }

        if ($this->is_creating_sub) {
            SubCpmk::updateOrCreate(
                ['kode_sub_cpmk' => $this->kode_sub_cpmk, 'prodi' => $this->prodi, 'kurikulum_id' => $this->kurikulumId],
                [
                    'uraian_sub_cpmk' => $this->new_uraian_sub,
                    'materi_pembelajaran' => $this->new_materi_pembelajaran ?: null,
                ]
            );
        }

        $match = $this->selected_id
            ? ['id' => $this->selected_id]
            : [
                'kurikulum_id' => $this->kurikulumId,
                'kode_mk' => $this->kode_mk,
                'kode_cpl' => $this->kode_cpl,
                'kode_cpmk' => $this->kode_cpmk,
                'kode_sub_cpmk' => $this->kode_sub_cpmk,
                'prodi' => $this->prodi,
            ];

        RelasiCapaian::updateOrCreate($match, [
            'kurikulum_id' => $this->kurikulumId,
            'kode_mk' => $this->kode_mk,
            'kode_cpl' => $this->kode_cpl,
            'kode_cpmk' => $this->kode_cpmk,
            'kode_sub_cpmk' => $this->kode_sub_cpmk,
            'prodi' => $this->prodi,
        ]);

        $this->confirmingItemAddEdit = false;
        session()->flash('message', 'Relasi berhasil disimpan.');
    }

    public function confirmDelete($id)
    {
        $exists = RelasiCapaian::where('id', $id)
            ->where('kurikulum_id', $this->kurikulumId)
            ->where('prodi', $this->prodi)
            ->exists();

        if ($exists) {
            $this->selected_id = $id;
            $this->confirmingItemDeletion = true;
        }
    }

    public function delete()
    {
        if ($this->selected_id) {
            RelasiCapaian::where('prodi', $this->prodi)
                ->where('kurikulum_id', $this->kurikulumId)
                ->findOrFail($this->selected_id)
                ->delete();
        }
        $this->confirmingItemDeletion = false;
        session()->flash('message', 'Relasi berhasil dihapus.');
    }
}
