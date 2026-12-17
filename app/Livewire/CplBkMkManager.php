<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithKurikulumFilter;
use App\Models\CplBkMk;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CplBkMkManager extends Component
{
    use WithKurikulumFilter;

    public $search = '';

    #[Locked]
    public $prodi;

    public function getModelClass(): string
    {
        return CplBkMk::class;
    }

    public function getSearchableFields(): array
    {
        return ['kode_mk', 'kode_cpl', 'kode_bk'];
    }

    public function updatingSearch()
    {
        //
    }

    public function mount()
    {
        $user = Auth::user();
        $this->prodi = trim($user->profil->prodi ?? '');

        if (! $this->prodi) {
            session()->flash('error', 'Profil Prodi tidak ditemukan.');

            return;
        }

        $this->initKurikulumFilter();

        if (CplBkMk::where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId)->count() === 0) {
            $this->syncData();
        }
    }

    public function syncData()
    {
        if (empty($this->prodi)) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        try {
            DB::transaction(function () {
                CplBkMk::where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId)->delete();

                $mkCpl = DB::table('cpl_mk')->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId)->get()->groupBy('kode_mk');
                $mkBk = DB::table('bk_mk')->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId)->get()->groupBy('kode_mk');

                $allMkCodes = collect($mkCpl->keys())->concat($mkBk->keys())->unique()->filter();

                foreach ($allMkCodes as $kodeMk) {
                    $cpls = isset($mkCpl[$kodeMk]) ? $mkCpl[$kodeMk]->pluck('kode_cpl')->toArray() : [null];
                    $bks = isset($mkBk[$kodeMk]) ? $mkBk[$kodeMk]->pluck('kode_bk')->toArray() : [null];

                    foreach ($cpls as $cpl) {
                        foreach ($bks as $bk) {
                            if (is_null($cpl) && is_null($bk)) {
                                continue;
                            }

                            CplBkMk::create([
                                'kurikulum_id' => $this->kurikulumId,
                                'kode_mk' => $kodeMk,
                                'kode_cpl' => $cpl,
                                'kode_bk' => $bk,
                                'prodi' => $this->prodi,
                            ]);
                        }
                    }
                }
            });

            session()->flash('message', 'Sinkronisasi berhasil diperbarui!');
        } catch (\Exception $e) {
            session()->flash('error', 'Gagal: '.$e->getMessage());
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }
    }

    public function downloadTemplate()
    {
        return \App\Helpers\ExcelExportHelper::exportTable('cpl_bk_mk', $this->prodi, $this->kurikulumId);
    }

    public function render()
    {
        $items = CplBkMk::with([
            'mataKuliah' => function ($q) {
                $q->where('prodi', $this->prodi)->where('kurikulum_id', $this->kurikulumId);
            },
            'cpl' => function ($q) {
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
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('kode_mk', 'like', '%'.$this->search.'%')
                        ->orWhere('kode_cpl', 'like', '%'.$this->search.'%')
                        ->orWhere('kode_bk', 'like', '%'.$this->search.'%')
                        ->orWhereHas('mataKuliah', function ($sub) {
                            $sub->where('nama_mk', 'like', '%'.$this->search.'%');
                        })
                        ->orWhereHas('bahanKajian', function ($sub) {
                            $sub->where('bahan_kajian', 'like', '%'.$this->search.'%');
                        })
                        ->orWhereHas('cpl', function ($sub) {
                            $sub->where('deskripsi_cpl', 'like', '%'.$this->search.'%');
                        });
                });
            })
            ->get()
            ->sortBy(function ($item) {
                return $item->mataKuliah->smt ?? 0;
            })
            ->groupBy('kode_mk');

        return view('livewire.cpl-bk-mk-manager', [
            'items' => $items,
        ]);
    }
}
