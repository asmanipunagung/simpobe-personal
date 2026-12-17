<?php

namespace Tests\Feature;

use App\Models\MataKuliah;
use App\Models\MkPengampu;
use App\Models\PenilaianKomponen;
use App\Models\Portofolio;
use App\Models\Rps;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RpsPortofolioPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, int $level = 0): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'level' => $level])->save();

        return $user->fresh();
    }

    private function makeMk(string $kode = 'IF100'): MataKuliah
    {
        return MataKuliah::create([
            'kode_mk' => $kode,
            'nama_mk' => 'MK '.$kode,
            'sks' => 3,
            'smt' => 1,
            'prodi' => 'Informatika',
        ]);
    }

    public function test_rps_policy_matrix_view_and_update(): void
    {
        $mk = $this->makeMk('IF201');
        $owner = $this->makeUser('dosen');
        $pengampu = $this->makeUser('dosen');
        $nonPengampu = $this->makeUser('dosen');
        $sekprodi = $this->makeUser('sekprodi');
        $kaprodi = $this->makeUser('kaprodi');
        $dekan = $this->makeUser('dekan');
        $admin = $this->makeUser('admin', 1);

        MkPengampu::create([
            'user_id' => $pengampu->id,
            'kode_mk' => $mk->kode_mk,
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'is_koordinator' => true,
        ]);

        $rps = Rps::create([
            'kode_mk' => $mk->kode_mk,
            'koordinator_id' => $owner->id,
            'user_id' => $owner->id,
            'tahun_ajaran' => '2026/2027',
        ]);

        // view
        $this->assertTrue(Gate::forUser($owner)->allows('view', $rps));
        $this->assertTrue(Gate::forUser($pengampu)->allows('view', $rps));
        $this->assertFalse(Gate::forUser($nonPengampu)->allows('view', $rps));
        $this->assertTrue(Gate::forUser($sekprodi)->allows('view', $rps));
        $this->assertTrue(Gate::forUser($kaprodi)->allows('view', $rps));
        $this->assertTrue(Gate::forUser($dekan)->allows('view', $rps));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $rps));

        // update
        $this->assertTrue(Gate::forUser($owner)->allows('update', $rps));
        $this->assertTrue(Gate::forUser($pengampu)->allows('update', $rps));
        $this->assertFalse(Gate::forUser($nonPengampu)->allows('update', $rps));
        $this->assertTrue(Gate::forUser($sekprodi)->allows('update', $rps));
        $this->assertTrue(Gate::forUser($kaprodi)->allows('update', $rps));
        $this->assertTrue(Gate::forUser($dekan)->allows('update', $rps));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $rps));
    }

    public function test_portofolio_policy_matrix_view_and_update(): void
    {
        $mk = $this->makeMk('IF202');
        $pengampu = $this->makeUser('dosen');
        $nonPengampu = $this->makeUser('dosen');
        $sekprodi = $this->makeUser('sekprodi');
        $kaprodi = $this->makeUser('kaprodi');
        $dekan = $this->makeUser('dekan');
        $admin = $this->makeUser('admin', 1);

        MkPengampu::create([
            'user_id' => $pengampu->id,
            'kode_mk' => $mk->kode_mk,
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'is_koordinator' => true,
        ]);

        $portofolio = Portofolio::create([
            'kode_mk' => $mk->kode_mk,
            'angkatan' => '2024',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'prodi' => 'Informatika',
        ]);

        $this->assertTrue(Gate::forUser($pengampu)->allows('view', $portofolio));
        $this->assertFalse(Gate::forUser($nonPengampu)->allows('view', $portofolio));
        $this->assertTrue(Gate::forUser($sekprodi)->allows('view', $portofolio));
        $this->assertTrue(Gate::forUser($kaprodi)->allows('view', $portofolio));
        $this->assertTrue(Gate::forUser($dekan)->allows('view', $portofolio));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $portofolio));

        $this->assertTrue(Gate::forUser($pengampu)->allows('update', $portofolio));
        $this->assertFalse(Gate::forUser($nonPengampu)->allows('update', $portofolio));
        $this->assertTrue(Gate::forUser($sekprodi)->allows('update', $portofolio));
        $this->assertTrue(Gate::forUser($kaprodi)->allows('update', $portofolio));
        $this->assertTrue(Gate::forUser($dekan)->allows('update', $portofolio));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $portofolio));
    }

    public function test_penilaian_policy_denies_non_pengampu_update(): void
    {
        $mk = $this->makeMk('IF203');
        $pengampu = $this->makeUser('dosen');
        $nonPengampu = $this->makeUser('dosen');
        $admin = $this->makeUser('admin', 1);

        MkPengampu::create([
            'user_id' => $pengampu->id,
            'kode_mk' => $mk->kode_mk,
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'is_koordinator' => true,
        ]);

        $nilai = PenilaianKomponen::create([
            'nim' => '2401',
            'kode_mk' => $mk->kode_mk,
            'tahun_akademik' => '2026/2027',
            'smt' => 'Ganjil',
            'kelas' => 'REG',
            'prodi' => 'Informatika',
            'dosen1' => 'Dosen',
            'kehadiran' => 100,
            'tugas' => 80,
            'uts' => 80,
            'uas' => 80,
            'nilai_akhir' => 85,
            'nilai_huruf' => 'A',
        ]);

        $this->assertTrue(Gate::forUser($pengampu)->allows('update', $nilai));
        $this->assertFalse(Gate::forUser($nonPengampu)->allows('update', $nilai));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $nilai));
    }

    public function test_rps_pdf_forbidden_for_non_pengampu_dosen(): void
    {
        $mk = $this->makeMk('IF204');
        $owner = $this->makeUser('dosen');
        $nonPengampu = $this->makeUser('dosen');
        $sekprodi = $this->makeUser('sekprodi');
        $kaprodi = $this->makeUser('kaprodi');
        $dekan = $this->makeUser('dekan');

        $rps = Rps::create([
            'kode_mk' => $mk->kode_mk,
            'koordinator_id' => $owner->id,
            'user_id' => $owner->id,
            'tahun_ajaran' => '2026/2027',
        ]);

        $this->actingAs($owner)->get(route('rps.pdf', $rps->id))->assertStatus(200);
        $this->actingAs($nonPengampu)->get(route('rps.pdf', $rps->id))->assertForbidden();
        $this->actingAs($sekprodi)->get(route('rps.pdf', $rps->id))->assertStatus(200);
        $this->actingAs($kaprodi)->get(route('rps.pdf', $rps->id))->assertStatus(200);
        $this->actingAs($dekan)->get(route('rps.pdf', $rps->id))->assertStatus(200);
    }

    public function test_portofolio_history_forbidden_for_non_pengampu_dosen(): void
    {
        $mk = $this->makeMk('IF205');
        $pengampu = $this->makeUser('dosen');
        $nonPengampu = $this->makeUser('dosen');
        $kaprodi = $this->makeUser('kaprodi');

        MkPengampu::create([
            'user_id' => $pengampu->id,
            'kode_mk' => $mk->kode_mk,
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'is_koordinator' => true,
        ]);

        Portofolio::create([
            'kode_mk' => $mk->kode_mk,
            'angkatan' => '2024',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'prodi' => 'Informatika',
        ]);

        $url = '/portofolio/history/'.$mk->kode_mk.'/2024?tahun_akademik=2026/2027&semester=Ganjil&kelas=REG';

        $this->actingAs($nonPengampu)->getJson($url)->assertForbidden();
        $this->actingAs($pengampu)->getJson($url)->assertOk();
        $this->actingAs($kaprodi)->getJson($url)->assertOk();
    }
}
