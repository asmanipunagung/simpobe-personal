<?php

namespace App\Livewire;

use App\Models\Fakultas;
use App\Models\Prodi;
use Livewire\Component;
use Livewire\WithPagination;

class ProdiManager extends Component
{
    use WithPagination;

    public $search = '';

    public $confirmingProdiAddition = false;

    public $confirmingProdiDeletion = false;

    // Properti Form
    public $prodiId;

    public $fakultas_id;

    public $nama_prodi;

    public $kode_prodi;

    public $jenjang;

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
            'fakultas_id' => 'required|exists:fakultas,id',
            'nama_prodi' => 'required|string|max:255',
            'kode_prodi' => 'required|string|unique:prodi,kode_prodi,'.$this->prodiId,
            'jenjang' => 'required|string',
        ];
    }

    public function saveProdi()
    {
        $this->authorizeManagement();
        $this->validate();

        $user = auth()->user();
        if (! $this->isAdmin) {
            $prodiUser = $user->profil->prodi ?? null;
            $myProdi = Prodi::where('nama_prodi', $prodiUser)->first();
            if (! $myProdi || $this->prodiId != $myProdi->id) {
                session()->flash('error', 'Anda tidak memiliki akses untuk menambah/mengubah program studi ini.');
                $this->confirmingProdiAddition = false;

                return;
            }
        } elseif (! $this->prodiId && Prodi::count() >= 1) {
            session()->flash('error', 'Aplikasi hanya mendukung 1 Program Studi (S1 Informatika).');
            $this->confirmingProdiAddition = false;

            return;
        }

        Prodi::updateOrCreate(['id' => $this->prodiId], [
            'fakultas_id' => $this->fakultas_id,
            'nama_prodi' => $this->nama_prodi,
            'kode_prodi' => $this->kode_prodi,
            'jenjang' => $this->jenjang,
        ]);

        session()->flash('message', $this->prodiId ? 'Data Prodi berhasil diperbarui.' : 'Data Prodi berhasil ditambahkan.');

        $this->confirmingProdiAddition = false;
        $this->reset(['prodiId', 'fakultas_id', 'nama_prodi', 'kode_prodi', 'jenjang']);
    }

    public function editProdi(Prodi $prodi)
    {
        $this->authorizeManagement();
        $this->prodiId = $prodi->id;
        $this->fakultas_id = $prodi->fakultas_id;
        $this->nama_prodi = $prodi->nama_prodi;
        $this->kode_prodi = $prodi->kode_prodi;
        $this->jenjang = $prodi->jenjang;
        $this->confirmingProdiAddition = true;
    }

    // --- METODE YANG TADI HILANG ---
    public function confirmProdiDeletion($id)
    {
        $this->authorizeManagement();

        if (! $this->isAdmin) {
            session()->flash('error', 'Anda tidak diizinkan untuk menghapus program studi.');

            return;
        }
        $this->prodiId = $id;
        $this->confirmingProdiDeletion = true;
    }

    public function deleteProdi()
    {
        $this->authorizeManagement();

        if (! $this->isAdmin) {
            session()->flash('error', 'Anda tidak diizinkan untuk menghapus program studi.');

            return;
        }
        $prodi = Prodi::find($this->prodiId);

        if ($prodi) {
            $prodi->delete();
            session()->flash('message', 'Data Prodi berhasil dihapus.');
        }

        $this->confirmingProdiDeletion = false;
        $this->reset(['prodiId']);
    }
    // -------------------------------

    public function render()
    {
        $this->authorizeManagement();

        $user = auth()->user();
        $query = Prodi::with('fakultas');

        if (! $this->isAdmin) {
            $prodiUser = $user->profil->prodi ?? null;
            $query->where('nama_prodi', $prodiUser);
        } else {
            if ($this->search) {
                $query->where(function ($q) {
                    $q->where('nama_prodi', 'like', '%'.$this->search.'%')
                        ->orWhere('kode_prodi', 'like', '%'.$this->search.'%');
                });
            }
        }

        return view('livewire.prodi-manager', [
            'prodis' => $query->paginate(10),
            'listFakultas' => Fakultas::orderBy('nama_fakultas', 'asc')->get(),
        ]);
    }
}
