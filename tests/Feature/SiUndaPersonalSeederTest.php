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
        config([
            'simpobe.personal_mode' => true,
            'simpobe.owner.password' => 'password123',
            'simpobe.owner.nuptk' => '0000000000000000',
        ]);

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
        $this->assertSame('0000000000000000', $profil->nidn);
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

    public function test_seeder_fails_with_clear_message_when_owner_credentials_are_empty(): void
    {
        config([
            'simpobe.personal_mode' => true,
            'simpobe.owner.password' => '',
            'simpobe.owner.nuptk' => null,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('SIMPOBE_OWNER_PASSWORD dan SIMPOBE_OWNER_NUPTK');

        $this->seed(SiUndaPersonalSeeder::class);
    }

    public function test_seeder_skips_owner_account_when_personal_mode_is_off(): void
    {
        config([
            'simpobe.personal_mode' => false,
            'simpobe.owner.password' => '',
            'simpobe.owner.nuptk' => null,
        ]);

        $this->seed(SiUndaPersonalSeeder::class);

        $this->assertSame(1, Prodi::count());
        $this->assertSame(0, User::count());
    }

    public function test_config_has_no_literal_owner_secrets(): void
    {
        $source = file_get_contents(config_path('simpobe.php'));

        $this->assertStringNotContainsString('password123', $source);
        $this->assertStringNotContainsString('1146760661130213', $source);
    }
}
