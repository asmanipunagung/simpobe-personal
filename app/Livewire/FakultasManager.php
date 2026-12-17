<?php

namespace App\Livewire;

use App\Models\Fakultas;
use Livewire\Component;
use Livewire\WithPagination;

class FakultasManager extends Component
{
    use WithPagination;

    public $search = '';

    public $confirmingFakultasAddition = false;

    public $confirmingFakultasDeletion = false;

    public $fakultasId;

    public $nama_fakultas;

    public $kode_fakultas;

    public bool $isAdmin = false;

    public function mount(): void
    {
        $this->authorizeManagement();
        $this->isAdmin = (int) auth()->user()->level === 1;
    }

    private function authorizeManagement(): void
    {
        $user = auth()->user();

        abort_unless($user && ($user->isAdmin() || $user->isKaprodiOrSetara()), 403);
    }

    protected function rules()
    {
        return [
            'nama_fakultas' => 'required|string|max:255',
            'kode_fakultas' => 'required|string|unique:fakultas,kode_fakultas,'.$this->fakultasId,
        ];
    }

    public function saveFakultas()
    {
        $this->authorizeManagement();
        $this->validate();

        $user = auth()->user();
        if (! $this->isAdmin) {
            $fakultasUser = $user->profil->fakultas ?? null;
            $myFakultas = Fakultas::where('nama_fakultas', $fakultasUser)->first();
            if (! $myFakultas || $this->fakultasId != $myFakultas->id) {
                session()->flash('error', 'Anda tidak memiliki akses untuk menambah/mengubah fakultas ini.');
                $this->confirmingFakultasAddition = false;

                return;
            }
        }

        Fakultas::updateOrCreate(['id' => $this->fakultasId], [
            'nama_fakultas' => $this->nama_fakultas,
            'kode_fakultas' => $this->kode_fakultas,
        ]);

        session()->flash('message', $this->fakultasId ? 'Fakultas berhasil diperbarui.' : 'Fakultas berhasil ditambah.');
        $this->confirmingFakultasAddition = false;
        $this->reset(['nama_fakultas', 'kode_fakultas', 'fakultasId']);
    }

    public function editFakultas(Fakultas $fakultas)
    {
        $this->authorizeManagement();
        $this->fakultasId = $fakultas->id;
        $this->nama_fakultas = $fakultas->nama_fakultas;
        $this->kode_fakultas = $fakultas->kode_fakultas;
        $this->confirmingFakultasAddition = true;
    }

    public function confirmFakultasDeletion($id)
    {
        $this->authorizeManagement();

        if (! $this->isAdmin) {
            session()->flash('error', 'Anda tidak diizinkan untuk menghapus fakultas.');

            return;
        }
        $this->fakultasId = $id;
        $this->confirmingFakultasDeletion = true;
    }

    public function deleteFakultas()
    {
        $this->authorizeManagement();

        if (! $this->isAdmin) {
            session()->flash('error', 'Anda tidak diizinkan untuk menghapus fakultas.');

            return;
        }
        Fakultas::find($this->fakultasId)->delete();
        $this->confirmingFakultasDeletion = false;
        session()->flash('message', 'Fakultas berhasil dihapus.');
    }

    public function render()
    {
        $this->authorizeManagement();

        $user = auth()->user();
        $query = Fakultas::query();

        if (! $this->isAdmin) {
            $fakultasUser = $user->profil->fakultas ?? null;
            $query->where('nama_fakultas', $fakultasUser);
        } else {
            if ($this->search) {
                $query->where('nama_fakultas', 'like', '%'.$this->search.'%')
                    ->orWhere('kode_fakultas', 'like', '%'.$this->search.'%');
            }
        }

        return view('livewire.fakultas-manager', [
            'fakultas' => $query->paginate(10),
        ]);
    }
}
