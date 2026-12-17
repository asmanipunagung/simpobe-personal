<?php

namespace Tests\Feature;

use App\Models\Kurikulum;
use App\Models\MataKuliah;
use App\Models\MkPengampu;
use App\Models\PenilaianKomponen;
use App\Models\Portofolio;
use App\Models\Rps;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MkPengampuModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_is_idempotent_and_reversible(): void
    {
        $migration = require database_path('migrations/2026_12_17_000001_create_mk_pengampu_table.php');

        $this->assertTrue(Schema::hasTable('mk_pengampu'));
        $this->assertTrue(Schema::hasColumns('mk_pengampu', [
            'id',
            'user_id',
            'kode_mk',
            'tahun_akademik',
            'semester',
            'kelas',
            'is_koordinator',
            'created_at',
            'updated_at',
        ]));

        $user = User::factory()->create(['role' => 'dosen']);
        $record = MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'SI101',
            'tahun_akademik' => '2025/2026',
            'semester' => '1',
            'kelas' => 'REG',
            'is_koordinator' => true,
        ]);

        // Re-running up() on an existing table should be a safe no-op that preserves data.
        $migration->up();

        $this->assertTrue(Schema::hasTable('mk_pengampu'));
        $this->assertDatabaseHas('mk_pengampu', ['id' => $record->id, 'kode_mk' => 'SI101']);

        // Reversing should drop the table, and calling down() again remains safe.
        $migration->down();
        $this->assertFalse(Schema::hasTable('mk_pengampu'));
        $migration->down();

        // Re-applying up() restores the table cleanly.
        $migration->up();
        $this->assertTrue(Schema::hasTable('mk_pengampu'));
        $this->assertTrue(Schema::hasIndex('mk_pengampu', 'mk_pengampu_scope_unique'));
    }

    public function test_unique_constraint_prevents_duplicate_user_offering_assignment(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen']);

        MkPengampu::create([
            'user_id' => $dosen->id,
            'kode_mk' => 'SI201',
            'tahun_akademik' => '2025/2026',
            'semester' => '3',
            'kelas' => '3A',
            'is_koordinator' => true,
        ]);

        // Different class for the same dosen & course is allowed.
        MkPengampu::create([
            'user_id' => $dosen->id,
            'kode_mk' => 'SI201',
            'tahun_akademik' => '2025/2026',
            'semester' => '3',
            'kelas' => '3B',
            'is_koordinator' => false,
        ]);

        // Different semester for the same dosen & course is allowed.
        MkPengampu::create([
            'user_id' => $dosen->id,
            'kode_mk' => 'SI201',
            'tahun_akademik' => '2025/2026',
            'semester' => '4',
            'kelas' => '3A',
            'is_koordinator' => false,
        ]);

        $this->assertSame(3, MkPengampu::count());

        $this->expectException(QueryException::class);

        MkPengampu::create([
            'user_id' => $dosen->id,
            'kode_mk' => 'SI201',
            'tahun_akademik' => '2025/2026',
            'semester' => '3',
            'kelas' => '3A',
            'is_koordinator' => false,
        ]);
    }

    public function test_model_relations_connect_users_courses_and_academic_records(): void
    {
        $kurikulum = Kurikulum::create([
            'nama_kurikulum' => 'Kurikulum SI 2025',
            'tahun' => 2025,
            'is_aktif' => true,
        ]);

        $mk = MataKuliah::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_mk' => 'SIPT4G16',
            'nama_mk' => 'Pemrograman Web',
            'sks' => 3,
            'smt' => 4,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $koordinator = User::factory()->create(['role' => 'dosen']);
        $anggota = User::factory()->create(['role' => 'dosen']);

        $assignmentKoordinator = MkPengampu::factory()->koordinator()->create([
            'user_id' => $koordinator->id,
            'kode_mk' => $mk->kode_mk,
            'tahun_akademik' => '2025/2026',
            'semester' => '4',
            'kelas' => '4A',
        ]);

        $assignmentAnggota = MkPengampu::factory()->create([
            'user_id' => $anggota->id,
            'kode_mk' => $mk->kode_mk,
            'tahun_akademik' => '2025/2026',
            'semester' => '4',
            'kelas' => '4A',
            'is_koordinator' => false,
        ]);

        $penilaian = PenilaianKomponen::create([
            'nim' => '24010001',
            'kode_mk' => $mk->kode_mk,
            'user_id' => $koordinator->id,
            'smt' => '4',
            'tahun_akademik' => '2025/2026',
            'kelas' => '4A',
            'nilai_akhir' => 85,
            'nilai_huruf' => 'A',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $portofolio = Portofolio::create([
            'kode_mk' => $mk->kode_mk,
            'angkatan' => '2024',
            'tahun_akademik' => '2025/2026',
            'semester' => '4',
            'kelas' => '4A',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $rps = Rps::create([
            'kode_mk' => $mk->kode_mk,
            'koordinator_id' => $koordinator->id,
            'tahun_ajaran' => '2025/2026',
        ]);

        $this->assertTrue($assignmentKoordinator->is_koordinator);
        $this->assertFalse($assignmentAnggota->is_koordinator);
        $this->assertSame($koordinator->id, $assignmentKoordinator->user->id);
        $this->assertSame($mk->id, $assignmentKoordinator->mataKuliah->id);

        $this->assertCount(1, $koordinator->mkPengampu);
        $this->assertCount(1, $koordinator->mataKuliahDiampu);
        $this->assertSame('SIPT4G16', $koordinator->mataKuliahDiampu->first()->kode_mk);
        $this->assertEquals(1, $koordinator->mataKuliahDiampu->first()->pivot->is_koordinator);
        $this->assertSame('4A', $koordinator->mataKuliahDiampu->first()->pivot->kelas);

        $this->assertCount(2, $mk->mkPengampu);
        $this->assertCount(2, $mk->dosenPengampu);
        $this->assertEqualsCanonicalizing(
            [$koordinator->id, $anggota->id],
            $mk->dosenPengampu->pluck('id')->all()
        );

        $this->assertCount(2, $penilaian->mkPengampu);
        $this->assertCount(2, $portofolio->mkPengampu);
        $this->assertSame($mk->id, $portofolio->mataKuliah->id);
        $this->assertCount(2, $rps->mkPengampu);
    }
}
