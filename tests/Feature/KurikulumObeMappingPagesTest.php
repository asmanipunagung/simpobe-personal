<?php

namespace Tests\Feature;

use App\Models\BahanKajian;
use App\Models\BkMk;
use App\Models\Cpl;
use App\Models\CplBk;
use App\Models\CplBkMk;
use App\Models\CplMk;
use App\Models\CplPl;
use App\Models\Kurikulum;
use App\Models\MataKuliah;
use App\Models\ProfilLulusan;
use App\Models\User;
use Database\Seeders\SiUndaPersonalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KurikulumObeMappingPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_kurikulum_obe_mapping_pages_render_without_missing_prodi_column_errors(): void
    {
        config(['simpobe.personal_mode' => true]);
        $this->seed(SiUndaPersonalSeeder::class);

        $user = User::firstOrFail();
        $kurikulum = Kurikulum::firstOrFail();
        $prodi = $user->profil->prodi;

        ProfilLulusan::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_pl' => 'PL01',
            'profesi' => 'System Analyst',
            'deskripsi_pl' => 'Analis Sistem Informasi',
            'prodi' => $prodi,
        ]);

        Cpl::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_cpl' => 'CPL01',
            'deskripsi_cpl' => 'Menunjukkan sikap profesional dan etis',
            'prodi' => $prodi,
        ]);

        BahanKajian::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_bk' => 'BK01',
            'bahan_kajian' => 'Etika dan Tata Kelola TI',
            'deskripsi' => 'Ruang lingkup etika profesi dan tata kelola TI',
            'knowledge_area' => 'IS Governance',
            'prodi' => $prodi,
        ]);

        MataKuliah::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_mk' => 'SIPT1J02',
            'nama_mk' => 'Etika Profesi dan Isu Sosial',
            'sks' => 3,
            'sks_teori' => 3,
            'sks_praktik' => 0,
            'smt' => 1,
            'prodi' => $prodi,
        ]);

        $this->assertTrue(Schema::hasColumn('cpl_pl', 'prodi'));
        $this->assertTrue(Schema::hasColumn('cpl_bk', 'prodi'));
        $this->assertTrue(Schema::hasColumn('bk_mk', 'prodi'));
        $this->assertTrue(Schema::hasColumn('cpl_mk', 'prodi'));
        $this->assertTrue(Schema::hasColumn('cpl_bk_mk', 'prodi'));

        CplPl::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_cpl' => 'CPL01',
            'kode_pl' => 'PL01',
            'prodi' => $prodi,
        ]);

        CplBk::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_cpl' => 'CPL01',
            'kode_bk' => 'BK01',
            'prodi' => $prodi,
        ]);

        BkMk::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_bk' => 'BK01',
            'kode_mk' => 'SIPT1J02',
            'prodi' => $prodi,
        ]);

        CplMk::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_cpl' => 'CPL01',
            'kode_mk' => 'SIPT1J02',
            'prodi' => $prodi,
        ]);

        CplBkMk::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_cpl' => 'CPL01',
            'kode_bk' => 'BK01',
            'kode_mk' => 'SIPT1J02',
            'prodi' => $prodi,
        ]);

        $this->actingAs($user)
            ->get('/kurikulum-obe/cpl-pl')
            ->assertOk()
            ->assertSee('CPL01')
            ->assertSee('PL01');

        $this->actingAs($user)
            ->get('/kurikulum-obe/cpl-bk')
            ->assertOk()
            ->assertSee('CPL01')
            ->assertSee('BK01');

        $this->actingAs($user)
            ->get('/kurikulum-obe/bk-mk')
            ->assertOk()
            ->assertSee('BK01')
            ->assertSee('SIPT1J02');

        $this->actingAs($user)
            ->get('/kurikulum-obe/cpl-mk')
            ->assertOk()
            ->assertSee('CPL01')
            ->assertSee('SIPT1J02')
            ->assertSee('Etika Profesi dan Isu Sosial');

        $this->actingAs($user)
            ->get('/kurikulum-obe/cplbk-mk')
            ->assertOk()
            ->assertSee('CPL01')
            ->assertSee('BK01')
            ->assertSee('SIPT1J02');
    }
}
