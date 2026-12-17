<?php

namespace App\Policies;

use App\Models\MkPengampu;
use App\Models\Rps;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RpsPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Rps $rps): bool
    {
        if ($user->isAdmin() || $user->isKaprodiOrSetara()) {
            return true;
        }

        return $this->teachesRps($user, $rps);
    }

    public function create(User $user, ?string $kodeMk = null): bool
    {
        if ($user->isAdmin() || $user->isKaprodiOrSetara()) {
            return true;
        }

        if ($kodeMk === null || $kodeMk === '') {
            return false;
        }

        if ($user->mengampuMataKuliah($kodeMk)) {
            return true;
        }

        // Fallback legacy hanya bila MK belum punya mapping mk_pengampu sama sekali.
        if (! MkPengampu::where('kode_mk', $kodeMk)->exists()) {
            return (bool) config('simpobe.legacy_unmapped_mk_visible');
        }

        return false;
    }

    public function update(User $user, Rps $rps): bool
    {
        if ($user->isAdmin() || $user->isKaprodiOrSetara()) {
            return true;
        }

        return $this->teachesRps($user, $rps);
    }

    public function delete(User $user, Rps $rps): bool
    {
        if ($user->isAdmin() || $user->isKaprodiOrSetara()) {
            return true;
        }

        return $this->teachesRps($user, $rps);
    }

    public function verify(User $user, Rps $rps): Response
    {
        if ($user->isAdmin()) {
            return Response::allow();
        }

        $verifikator = $rps->getVerifikatorInfo();

        if (($verifikator['role'] ?? 'kaprodi') === 'dekan') {
            return $user->isDekan()
                ? Response::allow()
                : Response::deny('Hanya Dekan yang dapat memverifikasi RPS ini.');
        }

        if ($user->isStrictKaprodi() || $user->isDekan()) {
            return Response::allow();
        }

        return Response::deny('Hanya Kaprodi atau Dekan yang dapat memverifikasi RPS ini.');
    }

    public function toggleDistribusiScalsa(User $user, Rps $rps): bool
    {
        return $user->isAdmin() || $user->isKaprodiOrSetara();
    }

    public function updateKoordinator(User $user, ?Rps $rps = null): bool
    {
        return $user->isAdmin() || $user->isKaprodiOrSetara();
    }

    protected function teachesRps(User $user, Rps $rps): bool
    {
        if ((int) $rps->koordinator_id === (int) $user->id) {
            return true;
        }

        if ($rps->pengampu()->where('users.id', $user->id)->exists()) {
            return true;
        }

        if ($rps->kode_mk && $user->mengampuMataKuliah($rps->kode_mk)) {
            return true;
        }

        return false;
    }
}
