<?php

namespace Tests\Feature;

use App\Models\DosenProfil;
use App\Models\MkPengampu;
use App\Models\User;
use App\Services\PengampuResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlaceholderDosenP1CTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $name, string $role, int $level = 0, array $extra = []): User
    {
        $u = User::factory()->create(['name' => $name] + $extra);
        $u->forceFill(['role' => $role, 'level' => $level])->save();

        return $u->fresh();
    }

    private function resolver(): PengampuResolver
    {
        return app(PengampuResolver::class);
    }

    public function test_new_placeholder_is_unguessable_flagged_and_cannot_login(): void
    {
        $p = $this->resolver()->resolve('Dosen Baru Tamu');

        $this->assertTrue($p->is_placeholder);
        $this->assertStringEndsWith('@'.PengampuResolver::PLACEHOLDER_DOMAIN, $p->email);
        $this->assertStringNotContainsString('dosen', $p->email);
        $this->assertFalse(Hash::check('password', $p->password));

        $this->post('/login', ['email' => $p->email, 'password' => 'password'])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_placeholder_cannot_login_even_with_known_password(): void
    {
        $p = $this->resolver()->resolve('Dosen Baru Tamu');
        $p->forceFill(['password' => Hash::make('rahasia123')])->save();

        $this->post('/login', ['email' => $p->email, 'password' => 'rahasia123'])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_same_name_as_admin_or_kaprodi_does_not_pull_them_in(): void
    {
        $admin = $this->user('Budi Santoso', 'admin', 1);
        $kaprodi = $this->user('Ani Kaprodi', 'kaprodi');

        $a = $this->resolver()->resolve('Budi Santoso');
        $k = $this->resolver()->resolve('Ani Kaprodi');

        $this->assertNotSame($admin->id, $a->id);
        $this->assertNotSame($kaprodi->id, $k->id);
        $this->assertTrue($a->is_placeholder);
        $this->assertTrue($k->is_placeholder);
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_ambiguous_name_is_not_matched_silently(): void
    {
        $d1 = $this->user('Siti Aminah', 'dosen');
        $d2 = $this->user('Siti Aminah', 'dosen');

        $r = $this->resolver()->resolve('Siti Aminah');

        $this->assertNotContains($r->id, [$d1->id, $d2->id]);
        $this->assertTrue($r->is_placeholder);
        // Pemanggilan ulang memakai placeholder yang sama, bukan menumpuk duplikat.
        $this->assertSame($r->id, $this->resolver()->resolve('Siti Aminah')->id);
    }

    public function test_legitimate_dosen_is_still_matched_by_name_and_by_identifier(): void
    {
        $d = $this->user('Rudi Hartono', 'dosen');
        DosenProfil::create(['user_id' => $d->id, 'nik' => 'N-1', 'nidn' => '1234567890', 'prodi' => 'X', 'fakultas' => 'Y']);

        $this->assertSame($d->id, $this->resolver()->resolve('rudi hartono')->id);
        $this->assertSame($d->id, $this->resolver()->resolve('Dr. R. Hartono NIDN 1234567890')->id);
        $this->assertFalse($d->fresh()->is_placeholder);
    }

    public function test_grant_offerings_skips_placeholder_and_non_dosen(): void
    {
        $real = $this->user('Dosen Nyata', 'dosen');
        $admin = $this->user('Admin X', 'admin', 1);
        $p = $this->resolver()->resolve('Dosen Tamu');
        $owner = $this->user('Pemilik', 'dosen');
        MkPengampu::create(['user_id' => $owner->id, 'kode_mk' => 'MK1', 'tahun_akademik' => '2026/2027', 'semester' => 'Ganjil', 'kelas' => 'REG']);

        $this->resolver()->grantOfferings('MK1', '2026/2027', [$real->id, $admin->id, $p->id]);

        $this->assertTrue(MkPengampu::where('user_id', $real->id)->where('kode_mk', 'MK1')->exists());
        $this->assertFalse(MkPengampu::where('user_id', $admin->id)->exists());
        $this->assertFalse(MkPengampu::where('user_id', $p->id)->exists());
    }

    public function test_grant_offerings_does_nothing_when_relation_unused(): void
    {
        $real = $this->user('Dosen Nyata', 'dosen');
        $this->resolver()->grantOfferings('MK9', '2026/2027', [$real->id]);
        $this->assertSame(0, MkPengampu::count());
    }

    private function legacy(string $email = 'dosen_lama_abc123@dosen.local'): User
    {
        $u = $this->user('Dosen Lama', 'dosen', 0, ['email' => $email, 'password' => 'password']);

        return $u;
    }

    public function test_audit_command_default_and_dry_run_do_not_change_data(): void
    {
        $u = $this->legacy();
        $before = $u->password;

        $this->artisan('obe:audit-placeholder-dosen')->assertSuccessful();
        $this->artisan('obe:audit-placeholder-dosen', ['--dry-run' => true])
            ->expectsOutputToContain('dosen_lama_abc123@dosen.local')
            ->doesntExpectOutputToContain($before)
            ->assertSuccessful();

        $u->refresh();
        $this->assertSame($before, $u->password);
        $this->assertFalse($u->is_placeholder);
        $this->assertTrue(Hash::check('password', $u->password));
    }

    public function test_neutralize_replaces_password_flags_and_blocks_login(): void
    {
        $u = $this->legacy();
        $other = $this->user('Normal', 'dosen', 0, ['email' => 'normal@example.com']);
        $otherHash = $other->password;

        $this->artisan('obe:audit-placeholder-dosen', ['--neutralize' => true])->assertSuccessful();

        $u->refresh();
        $this->assertTrue($u->is_placeholder);
        $this->assertFalse(Hash::check('password', $u->password));
        $this->assertSame($otherHash, $other->fresh()->password);

        $this->post('/login', ['email' => $u->email, 'password' => 'password'])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_legacy_dosen_local_not_legitimate_even_if_flag_false(): void
    {
        $u = $this->legacy('dosen_budi_a1b2c3@dosen.local');
        $u->forceFill(['name' => 'Budi Lama'])->save();
        $this->assertFalse($u->is_placeholder);

        $this->assertFalse($this->resolver()->legitimateDosen()->whereKey($u->id)->exists());
        $this->assertNotSame($u->id, $this->resolver()->resolve('Budi Lama')->id);

        $owner = $this->user('Pemilik', 'dosen');
        MkPengampu::create(['user_id' => $owner->id, 'kode_mk' => 'MK1', 'tahun_akademik' => '2026/2027', 'semester' => 'Ganjil', 'kelas' => 'REG']);
        $this->resolver()->grantOfferings('MK1', '2026/2027', [$u->id]);
        $this->assertFalse(MkPengampu::where('user_id', $u->id)->exists());
    }

    public function test_data_migration_flags_dosen_local_accounts_only(): void
    {
        $old = $this->legacy('dosen_x_000000@dosen.local');
        $normal = $this->user('Normal', 'dosen', 0, ['email' => 'normal@example.com']);

        $migration = require database_path('migrations/2026_12_17_000003_flag_legacy_dosen_local_as_placeholder.php');
        $migration->up();

        $this->assertTrue($old->fresh()->is_placeholder);
        $this->assertFalse($normal->fresh()->is_placeholder);
    }
}
