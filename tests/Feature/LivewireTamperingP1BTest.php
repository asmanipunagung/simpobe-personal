<?php

namespace Tests\Feature;

use App\Livewire\AnalisisCplManager;
use App\Livewire\EvaluasiCpmkManager;
use App\Livewire\FakultasManager;
use App\Livewire\KetercapaianCplManager;
use App\Livewire\ProdiManager;
use App\Models\Fakultas;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireTamperingP1BTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, int $level = 0): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'level' => $level])->save();

        return $user->fresh();
    }

    private function tamper($component, string $prop, mixed $value): void
    {
        try {
            $component->set($prop, $value);
        } catch (\Throwable) {
            // Properti sudah tidak ada/terkunci: payload ditolak, itu yang diharapkan.
        }
    }

    public function test_fakultas_isadmin_payload_mutation_does_not_grant_delete(): void
    {
        $fak = Fakultas::create(['nama_fakultas' => 'Fakultas Uji', 'kode_fakultas' => 'FU']);
        $kaprodi = $this->makeUser('kaprodi');

        $component = Livewire::actingAs($kaprodi)->test(FakultasManager::class);
        $this->tamper($component, 'isAdmin', true);
        $component->call('confirmFakultasDeletion', $fak->id)->call('deleteFakultas');

        $this->assertDatabaseHas('fakultas', ['id' => $fak->id]);
    }

    public function test_fakultas_admin_can_still_delete(): void
    {
        $fak = Fakultas::create(['nama_fakultas' => 'Fakultas Uji', 'kode_fakultas' => 'FU']);
        $admin = $this->makeUser('admin', 1);

        Livewire::actingAs($admin)->test(FakultasManager::class)
            ->call('confirmFakultasDeletion', $fak->id)->call('deleteFakultas');

        $this->assertDatabaseMissing('fakultas', ['id' => $fak->id]);
    }

    public function test_prodi_isadmin_payload_mutation_does_not_grant_delete(): void
    {
        $fak = Fakultas::create(['nama_fakultas' => 'Fakultas Uji', 'kode_fakultas' => 'FU']);
        $prodi = Prodi::create(['fakultas_id' => $fak->id, 'nama_prodi' => 'Prodi Uji', 'kode_prodi' => 'PU', 'jenjang' => 'S1']);
        $kaprodi = $this->makeUser('kaprodi');

        $component = Livewire::actingAs($kaprodi)->test(ProdiManager::class);
        $this->tamper($component, 'isAdmin', true);
        $component->call('confirmProdiDeletion', $prodi->id)->call('deleteProdi');

        $this->assertDatabaseHas('prodi', ['id' => $prodi->id]);
    }

    public function test_prodi_login_and_status_flags_are_locked_against_client_mutation(): void
    {
        $kaprodi = $this->makeUser('kaprodi');

        $cases = [
            [EvaluasiCpmkManager::class, 'prodi_login'],
            [EvaluasiCpmkManager::class, 'status_kaprodi'],
            [EvaluasiCpmkManager::class, 'status_dekan'],
            [AnalisisCplManager::class, 'prodi_login'],
            [KetercapaianCplManager::class, 'prodi_login'],
        ];

        foreach ($cases as [$class, $prop]) {
            $thrown = false;
            try {
                Livewire::actingAs($kaprodi)->test($class)->set($prop, 'Prodi Lain');
            } catch (CannotUpdateLockedPropertyException) {
                $thrown = true;
            }
            $this->assertTrue($thrown, "$class::\$$prop harus #[Locked]");
        }
    }

    public function test_prodi_property_of_curriculum_managers_is_locked(): void
    {
        $kaprodi = $this->makeUser('kaprodi');
        $names = ['BahanKajian', 'BkMk', 'CplBk', 'CplBkMk', 'Cpl', 'CplMk', 'CplPl', 'Cpmk', 'MataKuliah', 'MetodePenilaian', 'ProfilLulusan', 'RelasiCapaian', 'SubCpmk'];

        foreach ($names as $name) {
            $class = "\\App\\Livewire\\{$name}Manager";
            $locked = ! empty((new \ReflectionProperty($class, 'prodi'))->getAttributes(Locked::class));
            $this->assertTrue($locked, "$class::\$prodi harus #[Locked]");
        }
    }
}
