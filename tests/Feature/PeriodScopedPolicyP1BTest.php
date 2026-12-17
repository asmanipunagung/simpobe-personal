<?php

namespace Tests\Feature;

use App\Models\MataKuliah;
use App\Models\MkPengampu;
use App\Models\PenilaianKomponen;
use App\Models\Portofolio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PeriodScopedPolicyP1BTest extends TestCase
{
    use RefreshDatabase;

    private function dosen(): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => 'dosen', 'level' => 0])->save();

        return $u->fresh();
    }

    private function ampu(User $u, string $ta, string $smt, string $kelas): void
    {
        MkPengampu::create([
            'user_id' => $u->id, 'kode_mk' => 'IF500', 'tahun_akademik' => $ta,
            'semester' => $smt, 'kelas' => $kelas, 'is_koordinator' => true,
        ]);
    }

    private function setupMk(): void
    {
        MataKuliah::create(['kode_mk' => 'IF500', 'nama_mk' => 'MK 500', 'sks' => 3, 'smt' => 1, 'prodi' => 'Informatika']);
        config(['simpobe.legacy_unmapped_mk_visible' => true]);
    }

    public function test_portofolio_other_period_or_class_is_denied_even_if_user_teaches_mk_elsewhere(): void
    {
        $this->setupMk();
        $a = $this->dosen();
        $b = $this->dosen();
        $this->ampu($a, '2025/2026', 'Ganjil', 'A');
        $this->ampu($b, '2026/2027', 'Ganjil', 'B');

        $mine = Portofolio::create(['kode_mk' => 'IF500', 'angkatan' => '2024', 'tahun_akademik' => '2025/2026', 'semester' => 'Ganjil', 'kelas' => 'A', 'prodi' => 'Informatika']);
        $otherYear = Portofolio::create(['kode_mk' => 'IF500', 'angkatan' => '2024', 'tahun_akademik' => '2026/2027', 'semester' => 'Ganjil', 'kelas' => 'B', 'prodi' => 'Informatika']);
        $otherClass = Portofolio::create(['kode_mk' => 'IF500', 'angkatan' => '2024', 'tahun_akademik' => '2025/2026', 'semester' => 'Ganjil', 'kelas' => 'B', 'prodi' => 'Informatika']);

        $g = Gate::forUser($a);
        $this->assertTrue($g->allows('view', $mine));
        $this->assertTrue($g->allows('update', $mine));
        $this->assertFalse($g->allows('view', $otherYear), 'periode lain');
        $this->assertFalse($g->allows('update', $otherYear));
        $this->assertFalse($g->allows('view', $otherClass), 'kelas lain');
        $this->assertFalse($g->allows('update', $otherClass));

        $this->assertFalse($g->allows('viewCourse', [Portofolio::class, 'IF500', '2026/2027', 'Ganjil', 'B']));
        $this->assertFalse($g->allows('create', [Portofolio::class, 'IF500', '2025/2026', 'Ganjil', 'B']));
        $this->assertTrue($g->allows('create', [Portofolio::class, 'IF500', '2025/2026', 'Ganjil', 'A']));
        // nomor semester kurikulum ('1') bukan term dan tidak membuka kelas/periode lain
        $this->assertFalse($g->allows('viewCourse', [Portofolio::class, 'IF500', '2026/2027', '1', 'B']));
    }

    public function test_penilaian_other_period_or_class_is_denied(): void
    {
        $this->setupMk();
        $a = $this->dosen();
        $b = $this->dosen();
        $this->ampu($a, '2025/2026', 'Ganjil', 'A');
        $this->ampu($b, '2026/2027', 'Ganjil', 'B');

        $row = fn (string $ta, string $kelas) => PenilaianKomponen::create(['nim' => '2401'.$kelas.substr($ta, 2, 2), 'kode_mk' => 'IF500', 'tahun_akademik' => $ta, 'smt' => 'Ganjil', 'kelas' => $kelas, 'prodi' => 'Informatika']);

        $mine = $row('2025/2026', 'A');
        $otherYear = $row('2026/2027', 'B');
        $otherClass = $row('2025/2026', 'B');

        $g = Gate::forUser($a);
        foreach (['view', 'update', 'delete'] as $ability) {
            $this->assertTrue($g->allows($ability, $mine), "$ability milik sendiri");
            $this->assertFalse($g->allows($ability, $otherYear), "$ability periode lain");
            $this->assertFalse($g->allows($ability, $otherClass), "$ability kelas lain");
        }
        $this->assertFalse($g->allows('create', [PenilaianKomponen::class, 'IF500', '2026/2027', 'Ganjil', 'B']));
        $this->assertTrue($g->allows('create', [PenilaianKomponen::class, 'IF500', '2025/2026', 'Ganjil', 'A']));
    }

    public function test_unmapped_mk_falls_back_only_when_legacy_enabled(): void
    {
        MataKuliah::create(['kode_mk' => 'IF500', 'nama_mk' => 'MK 500', 'sks' => 3, 'smt' => 1, 'prodi' => 'Informatika']);
        $a = $this->dosen();
        $p = Portofolio::create(['kode_mk' => 'IF500', 'angkatan' => '2024', 'tahun_akademik' => '2025/2026', 'semester' => 'Ganjil', 'kelas' => 'A', 'prodi' => 'Informatika']);

        config(['simpobe.legacy_unmapped_mk_visible' => true]);
        $this->assertTrue(Gate::forUser($a)->allows('view', $p));
        config(['simpobe.legacy_unmapped_mk_visible' => false]);
        $this->assertFalse(Gate::forUser($a)->allows('view', $p));
    }
}
