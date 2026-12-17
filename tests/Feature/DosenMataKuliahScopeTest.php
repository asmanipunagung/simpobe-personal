<?php

namespace Tests\Feature;

use App\Models\Kurikulum;
use App\Models\MataKuliah;
use App\Models\MkPengampu;
use App\Models\PenilaianKomponen;
use App\Models\Portofolio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DosenMataKuliahScopeTest extends TestCase
{
    use RefreshDatabase;

    private Kurikulum $kurikulum;

    private MataKuliah $mkA;

    private MataKuliah $mkB;

    private MataKuliah $mkBersama;

    private User $dosenA;

    private User $dosenB;

    private User $dosenTanpaMk;

    private User $kaprodi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kurikulum = Kurikulum::create([
            'nama_kurikulum' => 'Kurikulum OBE SI 2025',
            'tahun' => 2025,
            'is_aktif' => true,
        ]);

        $this->mkA = MataKuliah::create([
            'kurikulum_id' => $this->kurikulum->id,
            'kode_mk' => 'SI101',
            'nama_mk' => 'Basis Data',
            'sks' => 3,
            'smt' => 3,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $this->mkB = MataKuliah::create([
            'kurikulum_id' => $this->kurikulum->id,
            'kode_mk' => 'SI102',
            'nama_mk' => 'Jaringan Komputer',
            'sks' => 3,
            'smt' => 3,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $this->mkBersama = MataKuliah::create([
            'kurikulum_id' => $this->kurikulum->id,
            'kode_mk' => 'SI201',
            'nama_mk' => 'Rekayasa Perangkat Lunak',
            'sks' => 3,
            'smt' => 4,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $this->dosenA = User::factory()->create(['name' => 'Dosen A', 'role' => 'dosen', 'level' => 0]);
        $this->dosenB = User::factory()->create(['name' => 'Dosen B', 'role' => 'dosen', 'level' => 0]);
        $this->dosenTanpaMk = User::factory()->create(['name' => 'Dosen C', 'role' => 'dosen', 'level' => 0]);
        $this->kaprodi = User::factory()->create(['name' => 'Kaprodi SI', 'role' => 'kaprodi', 'level' => 1]);

        // Dosen A mengampu SI101 di dua kelas (3A dan 3B) sebagai koordinator.
        MkPengampu::create([
            'user_id' => $this->dosenA->id,
            'kode_mk' => $this->mkA->kode_mk,
            'tahun_akademik' => '2025/2026',
            'semester' => '3',
            'kelas' => '3A',
            'is_koordinator' => true,
        ]);
        MkPengampu::create([
            'user_id' => $this->dosenA->id,
            'kode_mk' => $this->mkA->kode_mk,
            'tahun_akademik' => '2025/2026',
            'semester' => '3',
            'kelas' => '3B',
            'is_koordinator' => true,
        ]);

        // Dosen B mengampu SI102 kelas 3A sebagai koordinator.
        MkPengampu::create([
            'user_id' => $this->dosenB->id,
            'kode_mk' => $this->mkB->kode_mk,
            'tahun_akademik' => '2025/2026',
            'semester' => '3',
            'kelas' => '3A',
            'is_koordinator' => true,
        ]);

        // Team teaching pada SI201 kelas 4A: Dosen A koordinator, Dosen B anggota.
        MkPengampu::create([
            'user_id' => $this->dosenA->id,
            'kode_mk' => $this->mkBersama->kode_mk,
            'tahun_akademik' => '2025/2026',
            'semester' => '4',
            'kelas' => '4A',
            'is_koordinator' => true,
        ]);
        MkPengampu::create([
            'user_id' => $this->dosenB->id,
            'kode_mk' => $this->mkBersama->kode_mk,
            'tahun_akademik' => '2025/2026',
            'semester' => '4',
            'kelas' => '4A',
            'is_koordinator' => false,
        ]);
    }

    public function test_dosen_a_only_sees_own_courses_and_never_dosen_b_courses(): void
    {
        // Scope diampuOleh pada MataKuliah (mengembalikan baris MataKuliah unik tanpa duplikasi kelas).
        $mkForA = MataKuliah::query()->diampuOleh($this->dosenA)->orderBy('kode_mk')->pluck('kode_mk')->all();
        $mkForB = MataKuliah::query()->diampuOleh($this->dosenB)->orderBy('kode_mk')->pluck('kode_mk')->all();
        $mkForC = MataKuliah::query()->diampuOleh($this->dosenTanpaMk)->pluck('kode_mk')->all();

        $this->assertSame(['SI101', 'SI201'], $mkForA);
        $this->assertNotContains('SI102', $mkForA);

        $this->assertSame(['SI102', 'SI201'], $mkForB);
        $this->assertNotContains('SI101', $mkForB);

        $this->assertSame([], $mkForC);

        // Helper pada User::mataKuliahQuery() konsisten dengan scope.
        $this->assertSame(
            ['SI101', 'SI201'],
            $this->dosenA->mataKuliahQuery()->orderBy('kode_mk')->pluck('kode_mk')->all()
        );
        $this->assertSame(
            ['SI102', 'SI201'],
            $this->dosenB->mataKuliahQuery()->orderBy('kode_mk')->pluck('kode_mk')->all()
        );
    }

    public function test_scope_filters_by_period_class_and_koordinator_flag(): void
    {
        $this->assertSame(
            ['SI101'],
            MataKuliah::query()->diampuOleh($this->dosenA, '2025/2026', '3', '3B')->pluck('kode_mk')->all()
        );

        $this->assertSame(
            [],
            MataKuliah::query()->diampuOleh($this->dosenA, '2024/2025', '3')->pluck('kode_mk')->all()
        );

        // Pada SI201, Dosen A adalah koordinator sedangkan Dosen B hanya anggota.
        $this->assertSame(
            ['SI201'],
            MataKuliah::query()->diampuOleh($this->dosenA, '2025/2026', '4', '4A', true)->pluck('kode_mk')->all()
        );
        $this->assertSame(
            [],
            MataKuliah::query()->diampuOleh($this->dosenB, '2025/2026', '4', '4A', true)->pluck('kode_mk')->all()
        );

        $this->assertTrue($this->dosenA->mengampuMataKuliah('SI101', '2025/2026', '3', '3A', true));
        $this->assertFalse($this->dosenA->mengampuMataKuliah('SI102'));
        $this->assertTrue($this->dosenB->mengampuMataKuliah('SI201', '2025/2026', '4', '4A', false));
        $this->assertFalse($this->dosenB->mengampuMataKuliah('SI201', '2025/2026', '4', '4A', true));
    }

    public function test_visible_for_scope_restricts_regular_dosen_but_allows_kaprodi(): void
    {
        $visibleForDosenA = MataKuliah::query()->visibleFor($this->dosenA)->orderBy('kode_mk')->pluck('kode_mk')->all();
        $visibleForDosenB = MataKuliah::query()->visibleFor($this->dosenB)->orderBy('kode_mk')->pluck('kode_mk')->all();
        $visibleForKaprodi = MataKuliah::query()->visibleFor($this->kaprodi)->orderBy('kode_mk')->pluck('kode_mk')->all();

        $this->assertSame(['SI101', 'SI201'], $visibleForDosenA);
        $this->assertSame(['SI102', 'SI201'], $visibleForDosenB);
        $this->assertSame(['SI101', 'SI102', 'SI201'], $visibleForKaprodi);
    }

    public function test_portofolio_and_penilaian_scopes_isolate_by_offering_and_class(): void
    {
        // Dosen B juga mengampu SI101 tetapi HANYA di kelas 3C (bukan 3A/3B milik Dosen A).
        MkPengampu::create([
            'user_id' => $this->dosenB->id,
            'kode_mk' => $this->mkA->kode_mk,
            'tahun_akademik' => '2025/2026',
            'semester' => '3',
            'kelas' => '3C',
            'is_koordinator' => true,
        ]);

        $portoA = Portofolio::create([
            'kode_mk' => 'SI101',
            'angkatan' => '2024',
            'tahun_akademik' => '2025/2026',
            'semester' => '3',
            'kelas' => '3A',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $portoB = Portofolio::create([
            'kode_mk' => 'SI101',
            'angkatan' => '2024',
            'tahun_akademik' => '2025/2026',
            'semester' => '3',
            'kelas' => '3C',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $nilaiA = PenilaianKomponen::create([
            'nim' => '24010001',
            'kode_mk' => 'SI101',
            'user_id' => $this->dosenA->id,
            'smt' => '3',
            'tahun_akademik' => '2025/2026',
            'kelas' => '3A',
            'nilai_akhir' => 88,
            'nilai_huruf' => 'A',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $nilaiB = PenilaianKomponen::create([
            'nim' => '24010002',
            'kode_mk' => 'SI101',
            'user_id' => $this->dosenB->id,
            'smt' => '3',
            'tahun_akademik' => '2025/2026',
            'kelas' => '3C',
            'nilai_akhir' => 80,
            'nilai_huruf' => 'B+',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $this->assertSame([$portoA->id], Portofolio::query()->diampuOleh($this->dosenA)->pluck('id')->all());
        $this->assertSame([$portoB->id], Portofolio::query()->diampuOleh($this->dosenB)->pluck('id')->all());

        $this->assertSame([$nilaiA->id], PenilaianKomponen::query()->diampuOleh($this->dosenA)->pluck('id')->all());
        $this->assertSame([$nilaiB->id], PenilaianKomponen::query()->diampuOleh($this->dosenB)->pluck('id')->all());
    }
}
