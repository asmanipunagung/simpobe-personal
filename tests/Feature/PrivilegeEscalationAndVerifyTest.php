<?php

namespace Tests\Feature;

use App\Models\Portofolio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PrivilegeEscalationAndVerifyTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_and_level_cannot_be_mass_assigned_on_user_create_or_update(): void
    {
        $created = User::create([
            'name' => 'Penyusup',
            'email' => 'penyusup@example.com',
            'password' => Hash::make('password123'),
            'role' => 'kaprodi',
            'level' => 1,
        ]);

        $this->assertNull($created->fresh()->role);
        $this->assertNull($created->fresh()->level);

        $user = User::factory()->create([
            'role' => 'dosen',
            'level' => 0,
        ]);

        $user->update([
            'name' => 'Dosen Biasa',
            'role' => 'dekan',
            'level' => 1,
        ]);

        $user->refresh();
        $this->assertSame('Dosen Biasa', $user->name);
        $this->assertSame('dosen', $user->role);
        $this->assertEquals(0, (int) $user->level);
    }

    public function test_update_koordinator_rejects_dosen_and_allows_authorized_roles(): void
    {
        $prodi = 'S1 Informatika';

        DB::table('penilaian_komponens')->insert([
            'nim' => '2401001',
            'kode_mk' => 'IF101',
            'tahun_akademik' => '2026/2027',
            'smt' => 'Ganjil',
            'prodi' => $prodi,
            'dosen1' => 'Koordinator Awal',
        ]);

        $dosen = User::factory()->create(['role' => 'dosen', 'level' => 0]);
        $dosen->profil()->create(['nik' => '1001', 'prodi' => $prodi, 'fakultas' => 'FST']);

        $this->actingAs($dosen)
            ->postJson(route('portofolio.update_koordinator'), [
                'kode_mk' => 'IF101',
                'tahun_akademik' => '2026/2027',
                'dosen_koordinator' => 'Dosen Tidak Berwenang',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('penilaian_komponens', [
            'kode_mk' => 'IF101',
            'dosen1' => 'Koordinator Awal',
        ]);

        foreach (['kaprodi', 'sekprodi', 'dekan'] as $role) {
            $actor = User::factory()->create(['role' => $role, 'level' => 0]);
            $actor->profil()->create(['nik' => '200'.$actor->id, 'prodi' => $prodi, 'fakultas' => 'FST']);

            $this->actingAs($actor)
                ->postJson(route('portofolio.update_koordinator'), [
                    'kode_mk' => 'IF101',
                    'tahun_akademik' => '2026/2027',
                    'dosen_koordinator' => 'Koordinator Oleh '.ucfirst($role),
                ])
                ->assertOk()
                ->assertJson(['success' => true]);

            $this->assertDatabaseHas('penilaian_komponens', [
                'kode_mk' => 'IF101',
                'dosen1' => 'Koordinator Oleh '.ucfirst($role),
            ]);
        }
    }

    public function test_portofolio_verify_forbids_sekprodi_as_kaprodi_and_enforces_exact_role(): void
    {
        config(['simpobe.personal_mode' => false]);

        $portofolio = Portofolio::create([
            'kode_mk' => 'IF201',
            'angkatan' => '2024',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'prodi' => 'S1 Informatika',
            'status_kaprodi' => 'Pending',
            'status_dekan' => 'Pending',
        ]);

        $dosen = User::factory()->create(['role' => 'dosen', 'level' => 0]);
        $sekprodi = User::factory()->create(['role' => 'sekprodi', 'level' => 0]);
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'level' => 0]);
        $dekan = User::factory()->create(['role' => 'dekan', 'level' => 0]);

        $payloadKaprodi = [
            'kode_mk' => $portofolio->kode_mk,
            'angkatan' => $portofolio->angkatan,
            'role' => 'kaprodi',
            'status' => 'Disetujui',
        ];
        $payloadDekan = [
            'kode_mk' => $portofolio->kode_mk,
            'angkatan' => $portofolio->angkatan,
            'role' => 'dekan',
            'status' => 'Disetujui',
        ];

        $this->actingAs($dosen)->postJson(route('portofolio.verify'), $payloadKaprodi)->assertForbidden();
        $this->actingAs($sekprodi)->postJson(route('portofolio.verify'), $payloadKaprodi)->assertForbidden();
        $this->actingAs($sekprodi)->postJson(route('portofolio.verify'), $payloadDekan)->assertForbidden();
        $this->actingAs($dekan)->postJson(route('portofolio.verify'), $payloadKaprodi)->assertForbidden();
        $this->actingAs($kaprodi)->postJson(route('portofolio.verify'), $payloadDekan)->assertForbidden();

        $this->actingAs($kaprodi)->postJson(route('portofolio.verify'), $payloadKaprodi)->assertOk();
        $this->actingAs($dekan)->postJson(route('portofolio.verify'), $payloadDekan)->assertOk();

        $portofolio->refresh();
        $this->assertSame('Disetujui', $portofolio->status_kaprodi);
        $this->assertSame('Disetujui', $portofolio->status_dekan);
    }
}
