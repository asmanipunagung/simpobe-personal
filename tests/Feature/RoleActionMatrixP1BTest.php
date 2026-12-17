<?php

namespace Tests\Feature;

use App\Models\MataKuliah;
use App\Models\MkPengampu;
use App\Models\Portofolio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Matriks: 6 peran (dosen pengampu, dosen non-pengampu, sekprodi, kaprodi, dekan, anonim)
 * x aksi (lihat, ubah, verifikasi, ubah koordinator) pada portofolio.
 */
class RoleActionMatrixP1BTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'level' => 0])->save();

        return $user->fresh();
    }

    public function test_role_action_matrix(): void
    {
        config(['simpobe.personal_mode' => false, 'simpobe.legacy_unmapped_mk_visible' => false]);

        MataKuliah::create(['kode_mk' => 'IF950', 'nama_mk' => 'MK', 'sks' => 3, 'smt' => 1, 'prodi' => 'Informatika']);
        $users = [
            'pengampu' => $this->makeUser('dosen'),
            'non_pengampu' => $this->makeUser('dosen'),
            'sekprodi' => $this->makeUser('sekprodi'),
            'kaprodi' => $this->makeUser('kaprodi'),
            'dekan' => $this->makeUser('dekan'),
        ];
        MkPengampu::create([
            'user_id' => $users['pengampu']->id, 'kode_mk' => 'IF950', 'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil', 'kelas' => 'REG', 'is_koordinator' => true,
        ]);
        $porto = Portofolio::create([
            'kode_mk' => 'IF950', 'angkatan' => '2024', 'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil', 'kelas' => 'REG', 'prodi' => 'Informatika',
        ]);

        // Anonim
        $this->get(route('portofolio.history', ['kode_mk' => 'IF950', 'angkatan' => '2024']))->assertRedirect(route('login'));
        $this->postJson(route('portofolio.verify'), ['kode_mk' => 'IF950'])->assertUnauthorized();
        $this->postJson(route('portofolio.update_koordinator'), ['kode_mk' => 'IF950'])->assertUnauthorized();
        $this->assertFalse(Gate::allows('view', $porto));

        // [lihat, ubah, verifikasi sebagai kaprodi, verifikasi sebagai dekan, ubah koordinator]
        $expected = [
            'pengampu' => [true, true, false, false, false],
            'non_pengampu' => [false, false, false, false, false],
            'sekprodi' => [true, true, false, false, true],
            'kaprodi' => [true, true, true, false, true],
            'dekan' => [true, true, false, true, true],
        ];

        foreach ($expected as $key => [$view, $update, $verKaprodi, $verDekan, $koord]) {
            $g = Gate::forUser($users[$key]);
            $this->assertSame($view, $g->allows('view', $porto), "$key view");
            $this->assertSame($update, $g->allows('update', $porto), "$key update");
            $this->assertSame($verKaprodi, $g->allows('verify', [$porto, 'kaprodi']), "$key verify kaprodi");
            $this->assertSame($verDekan, $g->allows('verify', [$porto, 'dekan']), "$key verify dekan");
            $this->assertSame($koord, $g->allows('updateKoordinator', Portofolio::class), "$key koordinator");

            // HTTP: lihat (history), verifikasi, ubah koordinator
            $this->actingAs($users[$key]);
            $this->get(route('portofolio.history', ['kode_mk' => 'IF950', 'angkatan' => '2024']))
                ->assertStatus($view ? 200 : 403);
            $verifyPayload = ['kode_mk' => 'IF950', 'angkatan' => '2024', 'role' => 'kaprodi', 'status' => 'Disetujui'];
            $this->postJson(route('portofolio.verify'), $verifyPayload)->assertStatus($verKaprodi ? 200 : 403);
            $this->postJson(route('portofolio.verify'), ['role' => 'dekan'] + $verifyPayload)->assertStatus($verDekan ? 200 : 403);
            $this->postJson(route('portofolio.update_koordinator'), [
                'kode_mk' => 'IF950', 'tahun_akademik' => '2026/2027', 'dosen_koordinator' => 'X',
            ])->assertStatus($koord ? 200 : 403);
        }
    }
}
