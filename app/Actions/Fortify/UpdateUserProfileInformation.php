<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the given user's profile information.
     *
     * @param  array<string, mixed>  $input
     */
    public function update(User $user, array $input): void
    {
        $profilId = $user->profil ? $user->profil->id : null;

        if (! auth()->check() || ! auth()->user()->isAdmin()) {
            $input['jabatan_struktural'] = $user->profil?->jabatan_struktural;

            // Prodi & fakultas menentukan cakupan data (FakultasManager, Evaluasi, dsb.):
            // non-admin hanya boleh pengisian awal, dan masing-masing dikunci sendiri-sendiri.
            $currentProdi = $user->profil?->prodi;
            if (filled($currentProdi) && $currentProdi !== 'Kosong') {
                $input['prodi'] = $currentProdi;
            }

            $currentFakultas = $user->profil?->fakultas;
            if (filled($currentFakultas)) {
                $input['fakultas'] = $currentFakultas;
            }
        }

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'photo' => ['nullable', 'mimes:jpg,jpeg,png', 'max:1024'],
            'nik' => ['required', 'string', 'max:255', Rule::unique('dosen_profils', 'nik')->ignore($profilId)],
            'nidn' => ['nullable', 'string', 'max:255'],
            'gelar_depan' => ['nullable', 'string', 'max:255'],
            'gelar_belakang' => ['nullable', 'string', 'max:255'],
            'fakultas' => ['nullable', 'string', 'max:255'],
            'prodi' => ['required', 'string', 'max:255'],
            'jabatan_fungsional' => ['required', 'string', 'max:255'],
            'jabatan_struktural' => ['nullable', 'string', 'max:255'],
        ])->validateWithBag('updateProfileInformation');

        if (isset($input['photo'])) {
            $user->updateProfilePhoto($input['photo']);
        }

        if ($input['email'] !== $user->email &&
            $user instanceof MustVerifyEmail) {
            $this->updateVerifiedUser($user, $input);
        } else {
            $user->forceFill([
                'name' => $input['name'],
                'email' => $input['email'],
                'role' => ! empty($input['jabatan_struktural']) ? $input['jabatan_struktural'] : 'dosen',
            ])->save();
        }

        // Update atau Buat data di tabel DosenProfil
        $user->dosenProfil()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'nik' => $input['nik'],
                'nidn' => $input['nidn'] ?? null,
                'gelar_depan' => $input['gelar_depan'] ?? null,
                'gelar_belakang' => $input['gelar_belakang'] ?? null,
                'fakultas' => $input['fakultas'] ?? '',
                'prodi' => $input['prodi'],
                'jabatan_fungsional' => $input['jabatan_fungsional'],
                'jabatan_struktural' => $input['jabatan_struktural'] ?? null,
            ]
        );
    }

    /**
     * Update the given verified user's profile information.
     *
     * @param  array<string, string>  $input
     */
    protected function updateVerifiedUser(User $user, array $input): void
    {
        $user->forceFill([
            'name' => $input['name'],
            'email' => $input['email'],
            'role' => ! empty($input['jabatan_struktural']) ? $input['jabatan_struktural'] : 'dosen',
            'email_verified_at' => null,
        ])->save();

        // Tetap update profil meskipun email berubah
        $user->dosenProfil()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'nik' => $input['nik'],
                'nidn' => $input['nidn'] ?? null,
                'gelar_depan' => $input['gelar_depan'] ?? null,
                'gelar_belakang' => $input['gelar_belakang'] ?? null,
                'fakultas' => $input['fakultas'] ?? '',
                'prodi' => $input['prodi'],
                'jabatan_fungsional' => $input['jabatan_fungsional'],
                'jabatan_struktural' => $input['jabatan_struktural'] ?? null,
            ]
        );

        $user->sendEmailVerificationNotification();
    }
}
