<?php

namespace App\Policies;

use App\Models\MkPengampu;
use App\Models\PenilaianKomponen;
use App\Models\User;

class PenilaianKomponenPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, PenilaianKomponen $penilaian): bool
    {
        if ($user->isAdmin() || $user->isKaprodiOrSetara()) {
            return true;
        }

        return $this->teachesPenilaian($user, $penilaian);
    }

    public function create(
        User $user,
        ?string $kodeMk = null,
        ?string $tahunAkademik = null,
        ?string $semester = null,
        ?string $kelas = null
    ): bool {
        if ($user->isAdmin() || $user->isKaprodiOrSetara()) {
            return true;
        }

        if ($kodeMk === null || $kodeMk === '') {
            return false;
        }

        $normalizedKelas = ($kelas !== null && $kelas !== '' && strtoupper($kelas) !== 'AUTO') ? $kelas : null;
        $tahun = $tahunAkademik ?: null;
        $smt = MkPengampu::termSemester($semester);

        if ($user->mengampuMataKuliah($kodeMk, $tahun, $smt, $normalizedKelas)) {
            return true;
        }

        $hasMapping = MkPengampu::where('kode_mk', $kodeMk)->exists();
        if (! $hasMapping) {
            return (bool) config('simpobe.legacy_unmapped_mk_visible');
        }

        // Ada mapping tapi bukan pengampu pada periode/kelas ini -> tolak.
        return false;
    }

    public function update(User $user, PenilaianKomponen $penilaian): bool
    {
        if ($user->isAdmin() || $user->isKaprodiOrSetara()) {
            return true;
        }

        return $this->teachesPenilaian($user, $penilaian);
    }

    public function delete(User $user, PenilaianKomponen $penilaian): bool
    {
        if ($user->isAdmin() || $user->isKaprodiOrSetara()) {
            return true;
        }

        return $this->teachesPenilaian($user, $penilaian);
    }

    protected function teachesPenilaian(User $user, PenilaianKomponen $penilaian): bool
    {
        $kodeMk = (string) $penilaian->kode_mk;
        $tahun = filled($penilaian->tahun_akademik) ? (string) $penilaian->tahun_akademik : null;
        $semester = MkPengampu::termSemester($penilaian->smt);
        $kelas = filled($penilaian->kelas) ? (string) $penilaian->kelas : null;

        if ($user->mengampuMataKuliah($kodeMk, $tahun, $semester, $kelas)) {
            return true;
        }

        $hasMapping = MkPengampu::where('kode_mk', $kodeMk)->exists();
        if (! $hasMapping) {
            return (bool) config('simpobe.legacy_unmapped_mk_visible');
        }

        // Ada mapping tapi bukan pengampu pada periode/kelas ini -> tolak.
        return false;
    }
}
