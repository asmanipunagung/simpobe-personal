<?php

namespace App\Livewire;

use App\Models\DosenProfil;
use App\Models\Fakultas;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;
use Livewire\WithPagination;

class DosenManager extends Component
{
    use WithPagination;

    public $search = '';

    public $confirmingDosenAddition = false;

    public $confirmingDosenDeletion = false;

    public $showCustomJabatan = false;

    public $userId;

    public $name;

    public $email;

    public $password;

    public $nik;

    public $nidn;

    public $gelar_depan;

    public $gelar_belakang;

    public $prodi;

    public $fakultas;

    public $jabatan_fungsional;

    public $jabatan_struktural;

    public $level;

    public function mount(): void
    {
        $this->authorizeManagement();

        $this->fakultas = Fakultas::currentName();
        $this->prodi = Prodi::currentName();
    }

    private function authorizeManagement(): void
    {
        $user = auth()->user();

        abort_unless($user && ($user->isAdmin() || $user->isKaprodiOrSetara()), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFakultas(): void
    {
        $this->prodi = Prodi::currentName();
    }

    public function checkJabatan()
    {
        if ($this->jabatan_struktural === 'Lainnya') {
            $this->showCustomJabatan = true;
            $this->jabatan_struktural = '';
        }
    }

    public function cancelCustomJabatan()
    {
        $this->showCustomJabatan = false;
        $this->jabatan_struktural = '';
    }

    public function saveDosen()
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $profilId = 'NULL';
        $existingUser = null;

        if ($this->userId) {
            $existingUser = User::find($this->userId);
            $profilId = ($existingUser && $existingUser->profil) ? $existingUser->profil->id : 'NULL';
        }

        $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,'.$this->userId,
            'password' => $this->userId ? 'nullable|min:8' : 'required|min:8',
            'nik' => 'required|unique:dosen_profils,nik,'.$profilId,
            'prodi' => 'required',
            'fakultas' => 'required',
            'jabatan_fungsional' => 'required',
        ]);

        // Simpan atau Update User
        $user = User::updateOrCreate(['id' => $this->userId], [
            'name' => $this->name,
            'email' => $this->email,
            // Jika password diisi, hash password baru. Jika kosong, gunakan password lama dari $existingUser.
            'password' => $this->password ? Hash::make($this->password) : ($existingUser ? $existingUser->password : null),
        ]);
        $user->forceFill([
            'role' => ! empty($this->jabatan_struktural) ? $this->jabatan_struktural : 'dosen',
            'level' => $this->level ? 1 : 0,
        ])->save();

        // Simpan atau Update Profil Dosen
        DosenProfil::updateOrCreate(['user_id' => $user->id], [
            'nik' => $this->nik,
            'nidn' => $this->nidn,
            'gelar_depan' => $this->gelar_depan,
            'gelar_belakang' => $this->gelar_belakang,
            'prodi' => $this->prodi,
            'fakultas' => $this->fakultas,
            'jabatan_fungsional' => $this->jabatan_fungsional,
            'jabatan_struktural' => $this->jabatan_struktural,
        ]);

        $this->confirmingDosenAddition = false;
        $this->reset(['userId', 'name', 'email', 'password', 'nik', 'nidn', 'gelar_depan', 'gelar_belakang', 'prodi', 'fakultas', 'jabatan_fungsional', 'jabatan_struktural', 'level']);
        $this->fakultas = Fakultas::currentName();
        $this->prodi = Prodi::currentName();
        session()->flash('message', 'Data Berhasil Disimpan.');
    }

    public function editDosen(User $user)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->level = $user->level == 1 ? true : false;

        $this->nik = $user->profil->nik ?? '';
        $this->nidn = $user->profil->nidn ?? '';
        $this->gelar_depan = $user->profil->gelar_depan ?? '';
        $this->gelar_belakang = $user->profil->gelar_belakang ?? '';
        $this->fakultas = $user->profil->fakultas ?? Fakultas::currentName();
        $this->prodi = $user->profil->prodi ?? Prodi::currentName();
        $this->jabatan_fungsional = $user->profil->jabatan_fungsional ?? '';
        $this->jabatan_struktural = $user->profil->jabatan_struktural ?? '';

        $this->confirmingDosenAddition = true;
    }

    public function confirmDosenDeletion($id)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->userId = $id;
        $this->confirmingDosenDeletion = true;
    }

    public function deleteDosen()
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $user = User::find($this->userId);
        if ($user) {
            $user->delete();
        }
        $this->confirmingDosenDeletion = false;
        session()->flash('message', 'Dosen berhasil dihapus.');
    }

    public function render()
    {
        $this->authorizeManagement();

        $query = User::query();

        if ($this->search) {
            $query->where(function ($q) {
                $searchTerm = '%'.$this->search.'%';
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('email', 'like', $searchTerm)
                    ->orWhereHas('profil', function ($qp) use ($searchTerm) {
                        $qp->where('nik', 'like', $searchTerm)
                            ->orWhere('nidn', 'like', $searchTerm)
                            ->orWhere('prodi', 'like', $searchTerm);
                    });
            });
        }

        $filteredProdi = Prodi::orderBy('nama_prodi', 'asc')->get();

        return view('livewire.dosen-manager', [
            'dosens' => $query->orderBy('name', 'asc')->paginate(10),
            'listFakultas' => Fakultas::orderBy('nama_fakultas', 'asc')->get(),
            'listProdi' => $filteredProdi,
        ]);
    }
}
