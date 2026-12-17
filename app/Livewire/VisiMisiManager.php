<?php

namespace App\Livewire;

use App\Models\Fakultas;
use App\Models\Prodi;
use App\Models\VisiMisi;
use Livewire\Component;
use Livewire\WithPagination;

class VisiMisiManager extends Component
{
    use WithPagination;

    public $search = '';

    public $confirmingVisiMisiAddition = false;

    public $confirmingVisiMisiDeletion = false;

    // Properti Form
    public $selectedId;

    public $tipe = 'Universitas';

    public $fakultas_id;

    public $visi;

    public $misi;

    public $tujuan;

    public $sasaran;

    protected $rules = [
        'tipe' => 'required|in:Universitas,Fakultas,Prodi',
        'fakultas_id' => 'required_if:tipe,Fakultas,Prodi',
        'visi' => 'required',
        'misi' => 'required',
    ];

    public function mount(): void
    {
        $this->authorizeManagement();
    }

    private function authorizeManagement(): void
    {
        $user = auth()->user();

        abort_unless($user && ($user->isAdmin() || $user->isKaprodiOrSetara()), 403);
    }

    public function updatedTipe(): void
    {
        if ($this->tipe === 'Universitas') {
            $this->fakultas_id = null;
        } elseif (! $this->fakultas_id) {
            $this->fakultas_id = Fakultas::current()?->id;
        }
    }

    public function saveVisiMisi(): void
    {
        $this->authorizeManagement();

        $user = auth()->user();
        if ($user->level != 1) {
            $fakultasUser = $user->profil->fakultas ?? null;
            $myFakultas = $fakultasUser
                ? Fakultas::where('nama_fakultas', $fakultasUser)->first()
                : null;
            $myFakultas ??= Fakultas::current();

            if ($this->tipe === 'Fakultas' || $this->tipe === 'Prodi') {
                $this->fakultas_id = $myFakultas?->id;
            }
        } elseif ($this->tipe !== 'Universitas' && ! $this->fakultas_id) {
            $this->fakultas_id = Fakultas::current()?->id;
        }

        $this->validate();

        VisiMisi::updateOrCreate(['id' => $this->selectedId], [
            'tipe' => $this->tipe,
            'fakultas_id' => $this->tipe !== 'Universitas' ? $this->fakultas_id : null,
            'visi' => $this->visi,
            'misi' => $this->misi,
            'tujuan' => $this->tujuan,
            'sasaran' => $this->sasaran,
        ]);

        $this->confirmingVisiMisiAddition = false;
        $this->reset(['selectedId', 'tipe', 'fakultas_id', 'visi', 'misi', 'tujuan', 'sasaran']);
        $this->dispatch('visi-misi-modal-opened');
    }

    public function editVisiMisi(VisiMisi $vm): void
    {
        $this->authorizeManagement();

        $user = auth()->user();
        if ($user->level != 1) {
            $fakultasUser = $user->profil->fakultas ?? null;
            $myFakultas = ($fakultasUser ? Fakultas::where('nama_fakultas', $fakultasUser)->first() : null)
                ?? Fakultas::current();

            $isAllowed = ($vm->tipe === 'Universitas') ||
                         ($vm->tipe === 'Prodi') ||
                         ($vm->tipe === 'Fakultas' && $vm->fakultas_id == $myFakultas?->id);

            if (! $isAllowed) {
                session()->flash('error', 'Anda tidak memiliki akses untuk mengubah visi misi ini.');

                return;
            }
        }

        $this->selectedId = $vm->id;
        $this->tipe = $vm->tipe;
        $this->fakultas_id = $vm->fakultas_id;
        $this->visi = $vm->visi;
        $this->misi = $vm->misi;
        $this->tujuan = $vm->tujuan;
        $this->sasaran = $vm->sasaran;
        $this->confirmingVisiMisiAddition = true;
        $this->dispatch('visi-misi-modal-opened');
    }

    public function confirmVisiMisiDeletion($id): void
    {
        $this->authorizeManagement();

        $this->selectedId = $id;
        $this->confirmingVisiMisiDeletion = true;
    }

    public function deleteVisiMisi(): void
    {
        $this->authorizeManagement();

        $user = auth()->user();
        $vm = VisiMisi::findOrFail($this->selectedId);

        if ($user->level != 1) {
            $fakultasUser = $user->profil->fakultas ?? null;
            $myFakultas = ($fakultasUser ? Fakultas::where('nama_fakultas', $fakultasUser)->first() : null)
                ?? Fakultas::current();

            $isAllowed = ($vm->tipe === 'Universitas') ||
                         ($vm->tipe === 'Prodi') ||
                         ($vm->tipe === 'Fakultas' && $vm->fakultas_id == $myFakultas?->id);

            if (! $isAllowed) {
                session()->flash('error', 'Anda tidak memiliki akses untuk menghapus visi misi ini.');
                $this->confirmingVisiMisiDeletion = false;

                return;
            }
        }

        $vm->delete();
        $this->confirmingVisiMisiDeletion = false;
        session()->flash('message', 'Visi Misi berhasil dihapus.');
        $this->reset(['selectedId']);
    }

    public function render(): \Illuminate\View\View
    {
        $this->authorizeManagement();

        $user = auth()->user();
        $query = VisiMisi::query()->with(['fakultas']);

        if ($user->level != 1) {
            $fakultasUser = $user->profil->fakultas ?? null;
            $myFakultas = ($fakultasUser ? Fakultas::where('nama_fakultas', $fakultasUser)->first() : null)
                ?? Fakultas::current();

            $query->where(function ($q) use ($myFakultas): void {
                $q->where('tipe', 'Universitas')
                    ->orWhere('tipe', 'Prodi')
                    ->orWhere(function ($q2) use ($myFakultas): void {
                        $q2->where('tipe', 'Fakultas')
                            ->where('fakultas_id', $myFakultas?->id);
                    });
            });
        }

        if ($this->search) {
            $query->where(function ($q): void {
                $q->where('visi', 'like', '%'.$this->search.'%')
                    ->orWhere('misi', 'like', '%'.$this->search.'%');
            });
        }

        $listFakultas = Fakultas::orderBy('nama_fakultas');

        if ($user->level != 1) {
            $fakultasUser = $user->profil->fakultas ?? null;
            $myFakultas = ($fakultasUser ? Fakultas::where('nama_fakultas', $fakultasUser)->first() : null)
                ?? Fakultas::current();

            $listFakultas->where('id', $myFakultas?->id ?? 0);
        }

        return view('livewire.visi-misi-manager', [
            'visiMisis' => $query->latest()->paginate(10),
            'listFakultas' => $listFakultas->get(),
            'prodiName' => Prodi::currentName(),
        ])->layout('layouts.app');
    }
}
