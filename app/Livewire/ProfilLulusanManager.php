<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithKurikulumFilter;
use App\Models\ProfilLulusan;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProfilLulusanManager extends Component
{
    use WithKurikulumFilter;

    public $pls;

    public $selected_id;

    public $kode_pl;

    public $deskripsi_pl;

    public $profesi;

    public $confirmingItemDeletion = false;

    public $confirmingItemAddEdit = false;

    #[Locked]
    public $prodi;

    protected $rules = [
        'kode_pl' => 'required|string|max:10',
        'deskripsi_pl' => 'required|string',
        'profesi' => 'required|string',
    ];

    public function getModelClass(): string
    {
        return ProfilLulusan::class;
    }

    public function getSearchableFields(): array
    {
        return ['kode_pl', 'deskripsi_pl', 'profesi'];
    }

    public function mount()
    {
        $this->prodi = optional(Auth::user()->profil)->prodi;
        $this->initKurikulumFilter();
    }

    public function render()
    {
        $this->pls = ProfilLulusan::where('kurikulum_id', $this->kurikulumId)
            ->get();

        return view('livewire.profil-lulusan-manager');
    }

    public function downloadTemplate()
    {
        return \App\Helpers\ExcelExportHelper::exportTable('profil_lulusan', $this->prodi, $this->kurikulumId);
    }

    public function showModal()
    {
        $this->resetInputFields();
        $this->confirmingItemAddEdit = true;
    }

    private function resetInputFields()
    {
        $this->kode_pl = '';
        $this->deskripsi_pl = '';
        $this->profesi = '';
        $this->selected_id = null;
    }

    public function save()
    {
        $this->validate();

        $existing = ProfilLulusan::where('kurikulum_id', $this->kurikulumId)
            ->where('kode_pl', $this->kode_pl)
            ->first();

        $targetId = $existing?->id ?: $this->selected_id;

        $match = $targetId
            ? ['id' => $targetId]
            : ['kurikulum_id' => $this->kurikulumId, 'kode_pl' => $this->kode_pl];

        ProfilLulusan::updateOrCreate($match, [
            'kurikulum_id' => $this->kurikulumId,
            'kode_pl' => $this->kode_pl,
            'deskripsi_pl' => $this->deskripsi_pl,
            'profesi' => $this->profesi,
            'prodi' => $this->prodi,
        ]);

        $this->confirmingItemAddEdit = false;
        $this->resetInputFields();
        session()->flash('message', 'Data berhasil disimpan.');
    }

    public function edit($id)
    {
        $item = ProfilLulusan::where('kurikulum_id', $this->kurikulumId)->findOrFail($id);

        $this->selected_id = $id;
        $this->kode_pl = $item->kode_pl;
        $this->deskripsi_pl = $item->deskripsi_pl;
        $this->profesi = $item->profesi;
        $this->confirmingItemAddEdit = true;
    }

    public function delete()
    {
        if ($this->selected_id) {
            ProfilLulusan::where('kurikulum_id', $this->kurikulumId)
                ->where('id', $this->selected_id)
                ->delete();

            $this->confirmingItemDeletion = false;
            $this->selected_id = null;
            session()->flash('message', 'Data berhasil dihapus.');
        }
    }

    public function confirmDeletion($id)
    {
        $this->selected_id = $id;
        $this->confirmingItemDeletion = true;
    }
}
