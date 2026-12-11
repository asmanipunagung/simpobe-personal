<?php

namespace Tests\Feature;

use App\Models\DosenProfil;
use App\Models\Fakultas;
use App\Models\Kurikulum;
use App\Models\Prodi;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\VisiMisi;
use Database\Seeders\SiUndaPersonalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SiUndaPersonalSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_si_unda_identity_and_single_lecturer_account_idempotently(): void
    {
        $this->seed(SiUndaPersonalSeeder::class);
        $this->seed(SiUndaPersonalSeeder::class);

        $this->assertSame(1, Fakultas::count());
        $this->assertSame(1, Prodi::count());
        $this->assertSame(1, Kurikulum::count());
        $this->assertSame(1, User::count());
        $this->assertSame(1, DosenProfil::count());
        $this->assertSame(3, VisiMisi::count());

        $this->assertSame('Fakultas Ilmu Komputer', Fakultas::currentName());
        $this->assertSame('S1 Sistem Informasi', Prodi::currentName());
        $this->assertSame('57201', Prodi::currentKode());

        $owner = User::firstOrFail();
        $this->assertSame('Agung Purwanto, M.Kom.', $owner->name);
        $this->assertSame('agoeng@si-unda.local', $owner->email);
        $this->assertSame(1, (int) $owner->level);
        $this->assertSame('kaprodi', $owner->role);
        $this->assertTrue(Hash::check('password123', $owner->password));

        $profil = $owner->profil;
        $this->assertNotNull($profil);
        $this->assertSame('1146760661130213', $profil->nidn);
        $this->assertSame('S1 Sistem Informasi', $profil->prodi);
        $this->assertSame('Fakultas Ilmu Komputer', $profil->fakultas);

        $setting = SiteSetting::get();
        $this->assertSame('SimpOBE Personal — SI UNDA', $setting->name);

        // Bisa login cukup dengan username "agoeng" tanpa domain
        $this->post('/login', [
            'email' => 'agoeng',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);
    }
}
