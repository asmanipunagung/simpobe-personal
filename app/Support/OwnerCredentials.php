<?php

namespace App\Support;

use RuntimeException;

class OwnerCredentials
{
    /**
     * Pastikan kredensial pemilik (mode personal) diisi lewat environment.
     *
     * @throws RuntimeException
     */
    public static function assertConfigured(): void
    {
        $missing = [];

        if (trim((string) config('simpobe.owner.password')) === '') {
            $missing[] = 'SIMPOBE_OWNER_PASSWORD';
        }

        if (trim((string) config('simpobe.owner.nuptk')) === '') {
            $missing[] = 'SIMPOBE_OWNER_NUPTK';
        }

        if ($missing !== []) {
            throw new RuntimeException(
                'Konfigurasi SimpOBE tidak lengkap: isi '.implode(' dan ', $missing).' di file .env '
                .'(tidak ada nilai bawaan demi keamanan).'
            );
        }
    }
}
