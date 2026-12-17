<?php

namespace Tests\Feature;

use App\Livewire\Profile\UpdateProfileInformationForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileInformationTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_profile_information_is_available(): void
    {
        $this->actingAs($user = User::factory()->create());

        $component = Livewire::test(UpdateProfileInformationForm::class);

        $this->assertEquals($user->name, $component->state['name']);
        $this->assertEquals($user->email, $component->state['email']);
    }

    public function test_profile_information_can_be_updated(): void
    {
        $this->actingAs($user = User::factory()->create());

        Livewire::test(UpdateProfileInformationForm::class)
            ->set('state', [
                'name' => 'Test Name',
                'email' => 'test@example.com',
                'nik' => '123456',
                'fakultas' => 'Fakultas Teknik',
                'prodi' => 'Informatika',
                'jabatan_fungsional' => 'Asisten Ahli',
                'jabatan_struktural' => 'Dosen',
            ])
            ->call('updateProfileInformation');

        $this->assertEquals('Test Name', $user->fresh()->name);
        $this->assertEquals('test@example.com', $user->fresh()->email);
    }

    public function test_profile_information_defaults_role_to_dosen_when_jabatan_struktural_is_empty(): void
    {
        $this->actingAs($user = User::factory()->create(['role' => 'Kaprodi']));

        Livewire::test(UpdateProfileInformationForm::class)
            ->set('state', [
                'name' => 'Test Name',
                'email' => 'test@example.com',
                'nik' => '123456',
                'fakultas' => 'Fakultas Teknik',
                'prodi' => 'Informatika',
                'jabatan_fungsional' => 'Asisten Ahli',
                'jabatan_struktural' => '',
            ])
            ->call('updateProfileInformation');

        $this->assertEquals('Test Name', $user->fresh()->name);
        $this->assertEquals('test@example.com', $user->fresh()->email);
        $this->assertEquals('dosen', $user->fresh()->role);
    }

    public function test_non_admin_cannot_change_jabatan_struktural(): void
    {
        $user = User::factory()->create(['level' => 0]);
        $user->profil()->create([
            'nik' => '123456',
            'fakultas' => 'Fakultas Teknik',
            'prodi' => 'Informatika',
            'jabatan_fungsional' => 'Asisten Ahli',
            'jabatan_struktural' => 'Dosen',
        ]);

        $this->actingAs($user);

        Livewire::test(UpdateProfileInformationForm::class)
            ->set('state', [
                'name' => 'Test Name',
                'email' => 'test@example.com',
                'nik' => '123456',
                'fakultas' => 'Fakultas Teknik',
                'prodi' => 'Informatika',
                'jabatan_fungsional' => 'Asisten Ahli',
                'jabatan_struktural' => 'Kaprodi',
            ])
            ->call('updateProfileInformation');

        $this->assertEquals('Dosen', $user->fresh()->profil->jabatan_struktural);
    }

    public function test_admin_can_change_jabatan_struktural(): void
    {
        $user = User::factory()->create(['level' => 1]);
        $user->profil()->create([
            'nik' => '123456',
            'fakultas' => 'Fakultas Teknik',
            'prodi' => 'Informatika',
            'jabatan_fungsional' => 'Asisten Ahli',
            'jabatan_struktural' => 'Dosen',
        ]);

        $this->actingAs($user);

        Livewire::test(UpdateProfileInformationForm::class)
            ->set('state', [
                'name' => 'Test Name',
                'email' => 'test@example.com',
                'nik' => '123456',
                'fakultas' => 'Fakultas Teknik',
                'prodi' => 'Informatika',
                'jabatan_fungsional' => 'Asisten Ahli',
                'jabatan_struktural' => 'Kaprodi',
            ])
            ->call('updateProfileInformation');

        $this->assertEquals('Kaprodi', $user->fresh()->profil->jabatan_struktural);
    }

    public function test_admin_can_select_program_studi_kosong(): void
    {
        $this->actingAs($user = User::factory()->create(['level' => 1]));

        Livewire::test(UpdateProfileInformationForm::class)
            ->set('state', [
                'name' => 'Test Name',
                'email' => 'test_kosong@example.com',
                'nik' => '999888',
                'fakultas' => '',
                'prodi' => 'Kosong',
                'jabatan_fungsional' => 'Tenaga Pengajar',
                'jabatan_struktural' => '',
            ])
            ->call('updateProfileInformation');

        $this->assertEquals('Kosong', $user->fresh()->profil->prodi);
    }

    public function test_non_admin_cannot_select_program_studi_kosong(): void
    {
        $user = User::factory()->create(['level' => 0]);
        $user->profil()->create([
            'nik' => '777666',
            'fakultas' => 'Fakultas Kesehatan',
            'prodi' => 'S1 Farmasi',
            'jabatan_fungsional' => 'Tenaga Pengajar',
            'jabatan_struktural' => '',
        ]);

        $this->actingAs($user);

        Livewire::test(UpdateProfileInformationForm::class)
            ->set('state', [
                'name' => 'Test Name',
                'email' => 'test_nonadmin_kosong@example.com',
                'nik' => '777666',
                'fakultas' => 'Fakultas Kesehatan',
                'prodi' => 'Kosong',
                'jabatan_fungsional' => 'Tenaga Pengajar',
                'jabatan_struktural' => '',
            ])
            ->call('updateProfileInformation');

        $this->assertEquals('S1 Farmasi', $user->fresh()->profil->prodi);
    }
    private function submitProfile(User $user, string $prodi, string $fakultas): void
    {
        $this->actingAs($user);

        Livewire::test(UpdateProfileInformationForm::class)
            ->set('state', [
                'name' => 'Test Name',
                'email' => $user->email,
                'nik' => '123456',
                'fakultas' => $fakultas,
                'prodi' => $prodi,
                'jabatan_fungsional' => 'Asisten Ahli',
                'jabatan_struktural' => 'Dosen',
            ])
            ->call('updateProfileInformation');
    }

    public function test_non_admin_cannot_change_prodi_or_fakultas(): void
    {
        $user = User::factory()->create(['level' => 0]);
        $user->profil()->create([
            'nik' => '123456', 'fakultas' => 'Fakultas Teknik', 'prodi' => 'Informatika',
            'jabatan_fungsional' => 'Asisten Ahli', 'jabatan_struktural' => 'Dosen',
        ]);

        $this->submitProfile($user, 'S1 Farmasi', 'Fakultas Farmasi');

        $profil = $user->fresh()->profil;
        $this->assertSame('Informatika', $profil->prodi);
        $this->assertSame('Fakultas Teknik', $profil->fakultas);
    }

    public function test_admin_can_change_prodi(): void
    {
        $user = User::factory()->create(['level' => 1]);
        $user->profil()->create([
            'nik' => '123456', 'fakultas' => 'Fakultas Teknik', 'prodi' => 'Informatika',
            'jabatan_fungsional' => 'Asisten Ahli', 'jabatan_struktural' => 'Dosen',
        ]);

        $this->submitProfile($user, 'S1 Farmasi', 'Fakultas Farmasi');

        $this->assertSame('S1 Farmasi', $user->fresh()->profil->prodi);
    }

    public function test_dekan_with_empty_prodi_cannot_change_filled_fakultas(): void
    {
        $user = User::factory()->create(['level' => 0]);
        $user->profil()->create([
            'nik' => '123456', 'fakultas' => 'Fakultas Teknik', 'prodi' => 'Kosong',
            'jabatan_fungsional' => 'Asisten Ahli', 'jabatan_struktural' => 'Dekan',
        ]);

        $this->submitProfile($user, 'Informatika', 'Fakultas Farmasi');

        $profil = $user->fresh()->profil;
        $this->assertSame('Fakultas Teknik', $profil->fakultas);
        $this->assertSame('Informatika', $profil->prodi);
    }

    public function test_non_admin_can_fill_empty_fakultas_once(): void
    {
        $user = User::factory()->create(['level' => 0]);
        $user->profil()->create([
            'nik' => '123456', 'fakultas' => '', 'prodi' => 'Kosong',
            'jabatan_fungsional' => 'Asisten Ahli', 'jabatan_struktural' => 'Dosen',
        ]);

        $this->submitProfile($user, 'Informatika', 'Fakultas Teknik');
        $profil = $user->fresh()->profil;
        $this->assertSame('Fakultas Teknik', $profil->fakultas);
        $this->assertSame('Informatika', $profil->prodi);

        $this->submitProfile($user->fresh(), 'S1 Farmasi', 'Fakultas Farmasi');
        $profil = $user->fresh()->profil;
        $this->assertSame('Fakultas Teknik', $profil->fakultas);
        $this->assertSame('Informatika', $profil->prodi);
    }

    public function test_admin_can_still_change_fakultas_freely(): void
    {
        $user = User::factory()->create(['level' => 1]);
        $user->profil()->create([
            'nik' => '123456', 'fakultas' => 'Fakultas Teknik', 'prodi' => 'Informatika',
            'jabatan_fungsional' => 'Asisten Ahli', 'jabatan_struktural' => 'Dosen',
        ]);

        $this->submitProfile($user, 'S1 Farmasi', 'Fakultas Farmasi');

        $this->assertSame('Fakultas Farmasi', $user->fresh()->profil->fakultas);
    }
}
