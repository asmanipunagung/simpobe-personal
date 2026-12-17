<?php

namespace Tests\Feature;

use App\Livewire\RpsList;
use App\Livewire\RpsManager;
use App\Models\MataKuliah;
use App\Models\MkPengampu;
use App\Models\Rps;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class RpsCreateScopeP1BTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'dosen', int $level = 0): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'level' => $level])->save();

        return $user->fresh();
    }

    private function makeMk(string $kode): MataKuliah
    {
        return MataKuliah::create(['kode_mk' => $kode, 'nama_mk' => 'MK '.$kode, 'sks' => 3, 'smt' => 1, 'prodi' => 'Informatika']);
    }

    private function ampu(User $u, string $kode, bool $koord = true): void
    {
        MkPengampu::create([
            'user_id' => $u->id, 'kode_mk' => $kode, 'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil', 'kelas' => 'REG', 'is_koordinator' => $koord,
        ]);
    }

    private function makeRps(User $owner, string $kode): Rps
    {
        return Rps::create(['kode_mk' => $kode, 'koordinator_id' => $owner->id, 'user_id' => $owner->id, 'tahun_ajaran' => '2026/2027']);
    }

    public function test_policy_create_only_for_own_mk_with_legacy_fallback_only_for_unmapped(): void
    {
        $dosen = $this->makeUser();
        $other = $this->makeUser();
        $this->makeMk('MKA');
        $this->makeMk('MKB');
        $this->makeMk('MKC');
        $this->ampu($dosen, 'MKA');
        $this->ampu($other, 'MKB');

        config(['simpobe.legacy_unmapped_mk_visible' => true]);
        $g = Gate::forUser($dosen);
        $this->assertTrue($g->allows('create', [Rps::class, 'MKA']));
        $this->assertFalse($g->allows('create', [Rps::class, 'MKB']), 'MK orang lain ditolak');
        $this->assertFalse($g->allows('create', [Rps::class, null]));
        $this->assertTrue($g->allows('create', [Rps::class, 'MKC']), 'MK tanpa mapping + legacy aktif');

        config(['simpobe.legacy_unmapped_mk_visible' => false]);
        $this->assertFalse($g->allows('create', [Rps::class, 'MKC']));

        foreach (['admin' => 1, 'kaprodi' => 0, 'sekprodi' => 0, 'dekan' => 0] as $role => $lvl) {
            $this->assertTrue(Gate::forUser($this->makeUser($role, $lvl))->allows('create', [Rps::class, 'MKB']), $role);
        }
    }

    public function test_dosen_cannot_duplicate_rps_into_someone_elses_mk(): void
    {
        config(['simpobe.legacy_unmapped_mk_visible' => false]);
        $dosen = $this->makeUser();
        $other = $this->makeUser();
        $this->makeMk('MKA');
        $this->makeMk('MKB');
        $this->ampu($dosen, 'MKA');
        $this->ampu($other, 'MKB');
        $rps = $this->makeRps($dosen, 'MKA');

        Livewire::actingAs($dosen)->test(RpsList::class)
            ->call('showDuplicateForm', $rps->id)
            ->set('duplicateTahunAjaran', '2027/2028')
            ->set('duplicateKodeMk', 'MKB')
            ->set('duplicateKoordinatorId', $dosen->id)
            ->call('saveDuplicate')
            ->assertForbidden();

        $this->assertSame(0, Rps::where('kode_mk', 'MKB')->count());

        Livewire::actingAs($dosen)->test(RpsList::class)
            ->call('showDuplicateForm', $rps->id)
            ->set('duplicateTahunAjaran', '2027/2028')
            ->set('duplicateKodeMk', 'MKA')
            ->set('duplicateKoordinatorId', $dosen->id)
            ->call('saveDuplicate')
            ->assertOk();
        $this->assertSame(2, Rps::where('kode_mk', 'MKA')->count());
    }

    public function test_pengampu_cannot_retarget_existing_rps_to_other_mk(): void
    {
        config(['simpobe.legacy_unmapped_mk_visible' => false]);
        $dosen = $this->makeUser();
        $other = $this->makeUser();
        $this->makeMk('MKA');
        $this->makeMk('MKB');
        $this->ampu($dosen, 'MKA');
        $this->ampu($other, 'MKB');
        $rps = $this->makeRps($dosen, 'MKA');

        Livewire::actingAs($dosen)->test(RpsManager::class, ['id' => $rps->id])
            ->set('kode_mk', 'MKB')
            ->call('save', false)
            ->assertForbidden();

        $this->assertSame('MKA', $rps->fresh()->kode_mk);
    }

    public function test_dosen_cannot_start_new_rps_in_someone_elses_mk(): void
    {
        config(['simpobe.legacy_unmapped_mk_visible' => false]);
        $dosen = $this->makeUser();
        $other = $this->makeUser();
        $this->makeMk('MKB');
        $this->ampu($other, 'MKB');

        Livewire::actingAs($dosen)->test(RpsManager::class)
            ->set('kode_mk', 'MKB')
            ->call('save', false)
            ->assertForbidden();

        $this->assertSame(0, Rps::count());
    }
}
