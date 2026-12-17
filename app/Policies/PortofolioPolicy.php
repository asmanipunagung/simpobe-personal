<?php

namespace App\Policies;

use App\Models\MkPengampu;
use App\Models\Portofolio;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PortofolioPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Portofolio $portofolio): bool
    {
        if ($user->isAdmin() || $user->isKaprodiOrSetara()) {
            return true;
        }

        return $this->teachesPortofolio($user, $portofolio);
    }

    public function viewCourse(
        User $user,
        string $kodeMk,
        ?string $tahunAkademik = null,
        ?string $semester = null,
        ?string $kelas = null
    ): bool {
        if ($user->isAdmin() || $user->isKaprodiOrSetara()) {
            return true;
        }

        if ($kodeMk === '') {
            return false;
        }

        if ($user->mengampuMataKuliah($kodeMk, $tahunAkademik ?: null, $semester ?: null, $kelas ?: null)) {
            return true;
        }

        // Fallback kompatibilitas: jika mapping mk_pengampu untuk MK ini belum ada,
        // jangan memutus alur lama; tetap tolak jika mapping ada tapi user bukan pengampu.
        $hasMapping = MkPengampu::where('kode_mk', $kodeMk)->exists();
        if (! $hasMapping) {
            return $user->mengampuMataKuliah($kodeMk) || true;
        }

        // Ada mapping tapi periode tidak cocok -> coba longgar ke MK saja (pengampu MK).
        return $user->mengampuMataKuliah($kodeMk);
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

        $tahun = $tahunAkademik ?: null;
        $smt = $semester ?: null;
        $kls = $kelas ?: null;

        if ($user->mengampuMataKuliah($kodeMk, $tahun, $smt, $kls)) {
            return true;
        }

        $hasMapping = MkPengampu::where('kode_mk', $kodeMk)->exists();
        if (! $hasMapping) {
            // Legacy/seed data tanpa mapping: izinkan dosen (alur lama), blokir tetap berlaku saat mapping ada.
            return true;
        }

        return $user->mengampuMataKuliah($kodeMk);
    }

    public function update(User $user, Portofolio $portofolio): bool
    {
        if ($user->isAdmin() || $user->isKaprodiOrSetara()) {
            return true;
        }

        return $this->teachesPortofolio($user, $portofolio);
    }

    public function verify(User $user, Portofolio $portofolio, string $role): Response
    {
        if (config('simpobe.personal_mode') && $user->isAdmin()) {
            return Response::allow();
        }

        if ($role === 'kaprodi') {
            return $user->isStrictKaprodi()
                ? Response::allow()
                : Response::deny('Hanya Kaprodi yang dapat memverifikasi.');
        }

        if ($role === 'dekan') {
            return $user->isDekan()
                ? Response::allow()
                : Response::deny('Hanya Dekan yang dapat memverifikasi.');
        }

        return Response::deny('Peran verifikasi tidak valid.');
    }

    public function updateKoordinator(User $user, ?Portofolio $portofolio = null): Response
    {
        if ($user->isAdmin() || $user->isKaprodiOrSetara()) {
            return Response::allow();
        }

        return Response::deny('Hanya Kaprodi, Sekprodi, Dekan, atau Admin yang dapat mengubah dosen koordinator.');
    }

    protected function teachesPortofolio(User $user, Portofolio $portofolio): bool
    {
        $kodeMk = (string) $portofolio->kode_mk;
        $tahun = filled($portofolio->tahun_akademik) ? (string) $portofolio->tahun_akademik : null;
        $semester = filled($portofolio->semester) ? (string) $portofolio->semester : null;
        $kelas = filled($portofolio->kelas) ? (string) $portofolio->kelas : null;

        if ($user->mengampuMataKuliah($kodeMk, $tahun, $semester, $kelas)) {
            return true;
        }

        // Kompatibilitas legacy: bila belum ada mapping mk_pengampu untuk MK ini,
        // jangan putus alur lama. Jika mapping sudah ada, wajib pengampu.
        $hasMapping = MkPengampu::where('kode_mk', $kodeMk)->exists();
        if (! $hasMapping) {
            return true;
        }

        return $user->mengampuMataKuliah($kodeMk);
    }
}
