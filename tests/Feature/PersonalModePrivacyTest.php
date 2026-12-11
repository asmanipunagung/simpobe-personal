<?php

namespace Tests\Feature;

use App\Models\Portofolio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonalModePrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_personal_mode_blocks_public_registration_and_locks_public_routes(): void
    {
        config(['simpobe.personal_mode' => true]);

        $this->get('/register')->assertStatus(404);
        $this->post('/register', [
            'name' => 'Penyusup',
            'email' => 'intruder@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(404);

        $this->get('/')->assertRedirect(route('login'));
        $this->get('/informasi-kurikulum')->assertRedirect(route('login'));
        $this->get('/panduan')->assertRedirect(route('login'));
        $this->get('/rps/1/pdf')->assertRedirect(route('login'));
        $this->get('/lihat/pengunjung')->assertRedirect(route('login'));
    }

    public function test_personal_mode_redirects_authenticated_root_to_dashboard(): void
    {
        config(['simpobe.personal_mode' => true]);

        $user = User::factory()->create(['level' => 1, 'role' => 'kaprodi']);

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_personal_mode_hides_multi_user_menus_and_whatsapp_button(): void
    {
        config(['simpobe.personal_mode' => true]);

        $user = User::factory()->create(['level' => 1, 'role' => 'kaprodi']);

        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertDontSee('Data Fakultas');
        $response->assertDontSee('Data Prodi');
        $response->assertDontSee('Data Dosen');
        $response->assertDontSee('Catatan Pengunjung');
        $response->assertDontSee('wa.me/');
        $response->assertSee('Pengaturan Situs');
        $response->assertSee('Visi &amp; Misi', false);
    }

    public function test_personal_mode_allows_owner_self_verification_for_portofolio(): void
    {
        config(['simpobe.personal_mode' => true]);

        $owner = User::factory()->create([
            'name' => 'Agung Purwanto, M.Kom.',
            'level' => 1,
            'role' => 'kaprodi',
        ]);

        Portofolio::create([
            'kode_mk' => 'SIPT4G16',
            'angkatan' => '2024',
            'tebal_rps' => 16,
        ]);

        $response = $this->actingAs($owner)->postJson(route('portofolio.verify'), [
            'kode_mk' => 'SIPT4G16',
            'angkatan' => '2024',
            'role' => 'dekan',
            'status' => 'Disetujui',
            'catatan' => 'Self-verified oleh pemilik mode personal',
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('portofolios', [
            'kode_mk' => 'SIPT4G16',
            'angkatan' => '2024',
            'status_dekan' => 'Disetujui',
        ]);
    }

    public function test_prodi_mode_keeps_public_routes_and_registration_accessible(): void
    {
        config(['simpobe.personal_mode' => false]);

        $this->get('/register')->assertStatus(200);
        $this->get('/')->assertStatus(200);
    }
}
