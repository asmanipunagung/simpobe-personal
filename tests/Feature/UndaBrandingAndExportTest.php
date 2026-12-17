<?php

namespace Tests\Feature;

use App\Models\MataKuliah;
use App\Models\Rps;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\SiUndaPersonalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UndaBrandingAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_assigns_existing_unda_and_prodi_logo_files(): void
    {
        config(['simpobe.personal_mode' => true]);
        $this->seed(SiUndaPersonalSeeder::class);

        $setting = SiteSetting::get();
        $this->assertSame('logo-sisfo-navbar.png', $setting->logo);
        $this->assertSame('logo-unda-si.png', $setting->university_logo);
        $this->assertSame('logo-unda-si.png', $setting->favicon);
        $this->assertFileExists(public_path('img/'.$setting->logo));
        $this->assertFileExists(public_path('img/'.$setting->university_logo));
    }

    public function test_login_page_uses_unda_branding_and_logos(): void
    {
        config(['simpobe.personal_mode' => true]);
        $this->seed(SiUndaPersonalSeeder::class);

        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Universitas Darwan Ali');
        $response->assertSee('logo-unda-si.png');
        $response->assertSee('logo-sisfo-navbar.png');
        $response->assertDontSee('Universitas Harapan Bangsa');
        $response->assertDontSee('Purwokerto');
    }

    public function test_rps_manual_and_pdf_templates_use_dynamic_unda_institution_identity(): void
    {
        config(['simpobe.personal_mode' => true]);
        $this->seed(SiUndaPersonalSeeder::class);
        $owner = User::firstOrFail();

        $mk = MataKuliah::create([
            'kode_mk' => 'SIPT4G16',
            'nama_mk' => 'Audit Sistem Informasi',
            'sks' => 3,
            'smt' => 5,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $rps = Rps::create([
            'kode_mk' => $mk->kode_mk,
            'koordinator_id' => $owner->id,
            'user_id' => $owner->id,
            'tahun_ajaran' => '2026/2027',
            'deskripsi' => 'Mata kuliah Audit Sistem Informasi Prodi SI UNDA.',
        ]);

        $response = $this->actingAs($owner)->get(route('rps.manual', ['id' => $rps->id]));
        $response->assertStatus(200);
        $response->assertSee('UNIVERSITAS DARWAN ALI');
        $response->assertSee('Sampit');
        $response->assertSee('UNDA.FIKOM.SI.RPS');
        $response->assertDontSee('UNIVERSITAS HARAPAN BANGSA');
        $response->assertDontSee('Purwokerto');
        $response->assertDontSee('UHB.FR03.06.02.02');
    }

    public function test_kelengkapan_and_portofolio_blade_sources_have_no_hardcoded_uhb_strings(): void
    {
        $kelengkapan = file_get_contents(resource_path('views/pdf/kelengkapan-pdf.blade.php'));
        $portofolio = file_get_contents(resource_path('views/pdf/portofolio_full.blade.php'));

        $this->assertStringNotContainsString('UNIVERSITAS HARAPAN BANGSA', (string) $kelengkapan);
        $this->assertStringNotContainsString('Purwokerto', (string) $kelengkapan);
        $this->assertStringNotContainsString('Universitas Harapan Bangsa', (string) $portofolio);
    }
}
