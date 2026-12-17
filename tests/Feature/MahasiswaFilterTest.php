<?php

namespace Tests\Feature;

use App\Livewire\MahasiswaManager;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MahasiswaFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_manager_initial_filter_based_on_user_prodi(): void
    {
        $user = User::factory()->create(['role' => 'kaprodi']);
        $user->profil()->create([
            'prodi' => 'S1 Informatika',
            'fakultas' => 'Fakultas Kesehatan dan Teknologi',
            'jabatan_struktural' => 'Dosen',
            'nidn' => '1234567890',
            'nik' => '987654321',
        ]);

        $mahasiswa1 = Mahasiswa::create([
            'nim' => '22101',
            'nama' => 'Budi Utomo',
            'angkatan' => '2022',
            'prodi' => 'S1 Informatika',
            'kelas' => 'A',
        ]);

        $mahasiswa2 = Mahasiswa::create([
            'nim' => '22102',
            'nama' => 'Ani Wijaya',
            'angkatan' => '2022',
            'prodi' => 'S1 Sistem Informasi',
            'kelas' => 'B',
        ]);

        Livewire::actingAs($user)
            ->test(MahasiswaManager::class)
            ->assertSet('filterProdi', 'S1 Informatika')
            ->assertSee('Budi Utomo')
            ->assertDontSee('Ani Wijaya');
    }

    public function test_mahasiswa_manager_filter_prodi_can_be_changed(): void
    {
        $user = User::factory()->create(['role' => 'kaprodi']);
        $user->profil()->create([
            'prodi' => '',
            'fakultas' => 'Fakultas Kesehatan dan Teknologi',
            'jabatan_struktural' => 'Dosen',
            'nidn' => '1234567890',
            'nik' => '987654321',
        ]);

        $mahasiswa1 = Mahasiswa::create([
            'nim' => '22101',
            'nama' => 'Budi Utomo',
            'angkatan' => '2022',
            'prodi' => 'S1 Informatika',
            'kelas' => 'A',
        ]);

        $mahasiswa2 = Mahasiswa::create([
            'nim' => '22102',
            'nama' => 'Ani Wijaya',
            'angkatan' => '2022',
            'prodi' => 'S1 Sistem Informasi',
            'kelas' => 'B',
        ]);

        Livewire::actingAs($user)
            ->test(MahasiswaManager::class)
            ->assertSet('filterProdi', '')
            ->assertSee('Budi Utomo')
            ->assertSee('Ani Wijaya')
            ->set('filterProdi', 'S1 Sistem Informasi')
            ->assertSee('Ani Wijaya')
            ->assertDontSee('Budi Utomo')
            ->set('filterProdi', 'S1 Informatika')
            ->assertSee('Budi Utomo')
            ->assertDontSee('Ani Wijaya');
    }
}
