<?php

namespace App\Livewire;

use App\Models\Kurikulum;
use App\Models\Prodi;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class KurikulumManager extends Component
{
    public $kurikulums = [];

    public $selected_id;

    public $nama_kurikulum;

    public $tahun;

    public $is_aktif = true;

    public $deskripsi;

    public $confirmingItemAddEdit = false;

    public $confirmingItemDeletion = false;

    public array $selectedIds = [];

    public bool $selectAll = false;

    public bool $confirmingBulkDeletion = false;

    public function getVisibleIds(): array
    {
        return Kurikulum::query()
            ->pluck('id')
            ->map(fn ($id): string => (string) $id)
            ->toArray();
    }

    public function updatedSelectAll($value): void
    {
        if ($value) {
            $this->selectedIds = $this->getVisibleIds();
        } else {
            $this->selectedIds = [];
        }
    }

    public function updatedSelectedIds(): void
    {
        $visibleIds = $this->getVisibleIds();
        if (count($visibleIds) > 0 && count(array_intersect($visibleIds, $this->selectedIds)) === count($visibleIds)) {
            $this->selectAll = true;
        } else {
            $this->selectAll = false;
        }
    }

    public function confirmBulkDeletion(): void
    {
        abort_if(! Auth::user()->isKaprodiOrSetara(), 403);
        $this->confirmingBulkDeletion = true;
    }

    public function deleteSelected(): void
    {
        abort_if(! Auth::user()->isKaprodiOrSetara(), 403);
        if (! empty($this->selectedIds)) {
            Kurikulum::whereIn('id', $this->selectedIds)->delete();
            $this->selectedIds = [];
            $this->selectAll = false;
            $this->confirmingBulkDeletion = false;
            session()->flash('message', 'Data kurikulum terpilih berhasil dihapus.');
        }
    }

    protected function rules(): array
    {
        return [
            'nama_kurikulum' => 'required|string|max:100',
            'tahun' => 'required|integer|min:2000|max:2099',
            'is_aktif' => 'boolean',
            'deskripsi' => 'nullable|string',
        ];
    }

    public function render(): \Illuminate\View\View
    {
        $this->kurikulums = Kurikulum::orderBy('tahun', 'desc')->get();

        return view('livewire.kurikulum-manager', [
            'prodiName' => Prodi::currentName(),
        ])->layout('layouts.app');
    }

    public function showModal(): void
    {
        $this->resetInputFields();
        $this->confirmingItemAddEdit = true;
    }

    private function resetInputFields(): void
    {
        $this->selected_id = null;
        $this->nama_kurikulum = '';
        $this->tahun = 2023;
        $this->is_aktif = true;
        $this->deskripsi = '';
    }

    public function save(): void
    {
        $this->validate();

        Kurikulum::updateOrCreate(
            ['id' => $this->selected_id],
            [
                'nama_kurikulum' => $this->nama_kurikulum,
                'tahun' => $this->tahun,
                'is_aktif' => $this->is_aktif,
                'deskripsi' => $this->deskripsi,
            ]
        );

        $this->confirmingItemAddEdit = false;
        $this->resetInputFields();
        session()->flash('message', 'Data kurikulum berhasil disimpan.');
    }

    public function edit(int $id): void
    {
        $item = Kurikulum::findOrFail($id);

        $this->selected_id = $id;
        $this->nama_kurikulum = $item->nama_kurikulum;
        $this->tahun = $item->tahun;
        $this->is_aktif = $item->is_aktif;
        $this->deskripsi = $item->deskripsi;
        $this->confirmingItemAddEdit = true;
    }

    public function toggleAktif(int $id): void
    {
        $item = Kurikulum::findOrFail($id);

        $item->update(['is_aktif' => ! $item->is_aktif]);
        session()->flash('message', 'Status kurikulum berhasil diubah.');
    }

    public function confirmDelete(int $id): void
    {
        $this->selected_id = $id;
        $this->confirmingItemDeletion = true;
    }

    public function delete(): void
    {
        Kurikulum::where('id', $this->selected_id)->delete();

        $this->confirmingItemDeletion = false;
        session()->flash('message', 'Kurikulum berhasil dihapus.');
    }
}
