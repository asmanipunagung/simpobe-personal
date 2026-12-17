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

class RouteAuthorizationP1BTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, int $level = 0): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'level' => $level])->save();

        return $user->fresh();
    }

    private function makeMk(string $kode = 'IF900'): MataKuliah
    {
        return MataKuliah::create([
            'kode_mk' => $kode,
            'nama_mk' => 'MK '.$kode,
            'sks' => 3,
            'smt' => 1,
            'prodi' => 'Informatika',
        ]);
    }

    public function test_rps_pdf_and_manual_require_authentication(): void
    {
        config(['simpobe.personal_mode' => false]);

        $this->get(route('rps.pdf', 1))->assertRedirect(route('login'));
        $this->get(route('rps.manual', 1))->assertRedirect(route('login'));
    }

    public function test_rps_manual_forbidden_for_non_pengampu_and_allowed_for_pengampu(): void
    {
        config(['simpobe.personal_mode' => false]);

        $mk = $this->makeMk('IF901');
        $owner = $this->makeUser('dosen');
        $nonPengampu = $this->makeUser('dosen');
        $pengampu = $this->makeUser('dosen');
        $kaprodi = $this->makeUser('kaprodi');
        $dekan = $this->makeUser('dekan');

        MkPengampu::create([
            'user_id' => $pengampu->id,
            'kode_mk' => $mk->kode_mk,
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'is_koordinator' => false,
        ]);

        $rps = Rps::create([
            'kode_mk' => $mk->kode_mk,
            'koordinator_id' => $owner->id,
            'user_id' => $owner->id,
            'tahun_ajaran' => '2026/2027',
        ]);

        $this->actingAs($owner)->get(route('rps.manual', $rps->id))->assertStatus(200);
        $this->actingAs($pengampu)->get(route('rps.manual', $rps->id))->assertStatus(200);
        $this->actingAs($nonPengampu)->get(route('rps.manual', $rps->id))->assertForbidden();
        $this->actingAs($kaprodi)->get(route('rps.manual', $rps->id))->assertStatus(200);
        $this->actingAs($dekan)->get(route('rps.manual', $rps->id))->assertStatus(200);
    }

    public function test_sensitive_admin_pages_require_route_role(): void
    {
        config(['simpobe.personal_mode' => false]);

        $admin = $this->makeUser('admin', 1);
        $kaprodi = $this->makeUser('kaprodi');
        $sekprodi = $this->makeUser('sekprodi');
        $dekan = $this->makeUser('dekan');
        $dosen = $this->makeUser('dosen');

        // /sessions hanya admin
        $this->actingAs($dosen)->get(route('session.index'))->assertForbidden();
        $this->actingAs($kaprodi)->get(route('session.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('session.index'))->assertOk();

        // /site-settings admin/kaprodi_or_setara
        $this->actingAs($dosen)->get(route('site-settings.index'))->assertForbidden();
        $this->actingAs($kaprodi)->get(route('site-settings.index'))->assertOk();
        $this->actingAs($sekprodi)->get(route('site-settings.index'))->assertOk();
        $this->actingAs($dekan)->get(route('site-settings.index'))->assertOk();
        $this->actingAs($admin)->get(route('site-settings.index'))->assertOk();

        // /users/dosen
        $this->actingAs($dosen)->get(route('users.dosen'))->assertForbidden();
        $this->actingAs($kaprodi)->get(route('users.dosen'))->assertOk();

        // /fakultas dan /prodi
        $this->actingAs($dosen)->get(route('fakultas.index'))->assertForbidden();
        $this->actingAs($dosen)->get(route('prodi.index'))->assertForbidden();
        $this->actingAs($kaprodi)->get(route('fakultas.index'))->assertOk();
        $this->actingAs($kaprodi)->get(route('prodi.index'))->assertOk();

        // /krs
        $this->actingAs($dosen)->get(route('krs.index'))->assertForbidden();
        $this->actingAs($kaprodi)->get(route('krs.index'))->assertOk();

        // visi-misi & cpl analitik
        $this->actingAs($dosen)->get(route('visi-misi.index'))->assertForbidden();
        $this->actingAs($dosen)->get(route('cpl.ketercapaian'))->assertForbidden();
        $this->actingAs($dosen)->get(route('cpl.analisis'))->assertForbidden();
        $this->actingAs($kaprodi)->get(route('visi-misi.index'))->assertOk();
        $this->actingAs($kaprodi)->get(route('cpl.ketercapaian'))->assertOk();
        $this->actingAs($kaprodi)->get(route('cpl.analisis'))->assertOk();
    }

    public function test_legacy_unmapped_mk_visibility_can_be_turned_off_for_portofolio_and_penilaian(): void
    {
        config(['simpobe.personal_mode' => false, 'simpobe.legacy_unmapped_mk_visible' => false]);

        $mk = $this->makeMk('IF902');
        $dosen = $this->makeUser('dosen');
        $pengampu = $this->makeUser('dosen');

        // No mk_pengampu mapping exists for IF902.
        $portofolio = Portofolio::create([
            'kode_mk' => $mk->kode_mk,
            'angkatan' => '2024',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'prodi' => 'Informatika',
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

        $this->assertFalse(Gate::forUser($dosen)->allows('view', $portofolio));
        $this->assertFalse(Gate::forUser($dosen)->allows('update', $portofolio));
        $this->assertFalse(Gate::forUser($dosen)->allows('view', $nilai));
        $this->assertFalse(Gate::forUser($dosen)->allows('update', $nilai));

        MkPengampu::create([
            'user_id' => $pengampu->id,
            'kode_mk' => $mk->kode_mk,
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'is_koordinator' => true,
        ]);

        $this->assertTrue(Gate::forUser($pengampu)->allows('view', $portofolio));
        $this->assertTrue(Gate::forUser($pengampu)->allows('update', $portofolio));
        $this->assertTrue(Gate::forUser($pengampu)->allows('view', $nilai));
        $this->assertTrue(Gate::forUser($pengampu)->allows('update', $nilai));
    }
}
