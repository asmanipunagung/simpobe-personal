<?php

namespace App\Services;

use App\Models\DosenProfil;
use App\Models\Fakultas;
use App\Models\MkPengampu;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Menerjemahkan nama pengampu bebas (teks) menjadi user.
 *
 * Hanya dosen sah (role dosen, bukan placeholder) yang boleh dicocokkan; nama ambigu
 * atau tidak dikenal menjadi akun placeholder yang tidak dapat login dan tanpa hak.
 */
class PengampuResolver
{
    public const PLACEHOLDER_DOMAIN = 'placeholder.invalid';

    public function resolve(string $name): User
    {
        $name = trim($name);

        return $this->matchByIdentifier($name)
            ?? $this->matchByName($name)
            ?? $this->findOrCreatePlaceholder($name);
    }

    /** Dosen sah: role dosen, bukan admin/placeholder. */
    public function legitimateDosen(): Builder
    {
        return User::query()
            ->whereRaw("LOWER(TRIM(role)) = 'dosen'")
            ->where(function (Builder $q): void {
                $q->whereNull('level')->orWhere('level', '!=', 1);
            })
            ->where('is_placeholder', false)
            ->where('email', 'not like', '%@dosen.local');
    }

    private function matchByIdentifier(string $name): ?User
    {
        if (preg_match('/\b(\d{8,20})\b/', $name, $m) !== 1) {
            return null;
        }

        $columns = array_values(array_filter(
            ['nuptk', 'nidn', 'nik'],
            fn (string $c): bool => Schema::hasColumn('dosen_profils', $c)
        ));
        if ($columns === []) {
            return null;
        }

        $ids = DosenProfil::query()
            ->where(function (Builder $q) use ($columns, $m): void {
                foreach ($columns as $c) {
                    $q->orWhere($c, $m[1]);
                }
            })
            ->pluck('user_id');

        $users = $this->legitimateDosen()->whereIn('id', $ids)->limit(2)->get();

        return $users->count() === 1 ? $users->first() : null;
    }

    private function matchByName(string $name): ?User
    {
        $users = $this->legitimateDosen()
            ->whereRaw('LOWER(TRIM(name)) = ?', [Str::lower($name)])
            ->limit(2)
            ->get();

        return $users->count() === 1 ? $users->first() : null;
    }

    private function findOrCreatePlaceholder(string $name): User
    {
        $existing = User::query()
            ->where('is_placeholder', true)
            ->whereRaw('LOWER(TRIM(name)) = ?', [Str::lower($name)])
            ->orderBy('id')
            ->first();

        return $existing ?? $this->createPlaceholder($name);
    }

    public function createPlaceholder(string $name): User
    {
        $user = new User([
            'name' => $name,
            'email' => 'placeholder-'.Str::lower(Str::random(32)).'@'.self::PLACEHOLDER_DOMAIN,
            'password' => Hash::make(Str::random(64)),
        ]);
        $user->forceFill([
            'role' => 'dosen',
            'level' => 0,
            'is_placeholder' => true,
        ])->save();

        DosenProfil::create([
            'user_id' => $user->id,
            'nik' => 'PLACEHOLDER_'.$user->id,
            'prodi' => Prodi::currentName(),
            'fakultas' => Fakultas::currentName(),
        ]);

        return $user;
    }

    /**
     * Tambahkan pengampu RPS ke offering mk_pengampu yang SUDAH ada untuk MK & tahun tsb
     * (hanya menambah; tidak membuat offering baru; placeholder tidak pernah diberi hak).
     *
     * @param  array<int, int>  $userIds
     */
    public function grantOfferings(string $kodeMk, ?string $tahunAkademik, array $userIds): void
    {
        if ($kodeMk === '' || ! $tahunAkademik || $userIds === []) {
            return;
        }

        $offerings = MkPengampu::query()
            ->where('kode_mk', $kodeMk)
            ->where('tahun_akademik', $tahunAkademik)
            ->select('semester', 'kelas')
            ->distinct()
            ->get();
        if ($offerings->isEmpty()) {
            return;
        }

        $eligible = $this->legitimateDosen()->whereIn('id', $userIds)->pluck('id');
        foreach ($eligible as $userId) {
            foreach ($offerings as $o) {
                MkPengampu::firstOrCreate([
                    'user_id' => $userId,
                    'kode_mk' => $kodeMk,
                    'tahun_akademik' => $tahunAkademik,
                    'semester' => $o->semester,
                    'kelas' => $o->kelas,
                ]);
            }
        }
    }

    /** Ganti password acak & tandai placeholder; tidak mengubah hal lain. */
    public function neutralize(User $user): void
    {
        $user->forceFill([
            'password' => Hash::make(Str::random(64)),
            'is_placeholder' => true,
            'remember_token' => null,
        ])->save();
    }
}
