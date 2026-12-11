<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CplAnalysisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartialCplAnalysisTest extends TestCase
{
    use RefreshDatabase;

    public function test_cpl_analysis_service_marks_partial_scope_only_in_personal_mode(): void
    {
        $service = app(CplAnalysisService::class);
        $listCpl = [
            (object) ['kode_cpl' => 'CPL07', 'deskripsi_cpl' => 'Tata kelola TI'],
            (object) ['kode_cpl' => 'CPL09', 'deskripsi_cpl' => 'Risiko sistem informasi'],
        ];
        $searchResults = [
            ['nim' => '2457201001', 'nama' => 'Andi', 'cpl' => ['CPL07' => 84.0, 'CPL09' => 0.0]],
        ];

        config(['simpobe.personal_mode' => true]);
        $personal = $service->generateAnalysis($listCpl, $searchResults);
        $this->assertTrue($personal['summary']['is_partial_scope']);
        $this->assertStringContainsString('Capaian CPL Parsial', (string) $personal['summary']['scope_note']);
        $this->assertSame(84.0, (float) $personal['summary']['rata_rata_keseluruhan']);

        config(['simpobe.personal_mode' => false]);
        $prodi = $service->generateAnalysis($listCpl, $searchResults);
        $this->assertFalse($prodi['summary']['is_partial_scope']);
        $this->assertNull($prodi['summary']['scope_note']);
    }

    public function test_analisis_and_ketercapaian_views_show_partial_cpl_banner_in_personal_mode(): void
    {
        $owner = User::factory()->create(['level' => 1, 'role' => 'kaprodi']);

        config(['simpobe.personal_mode' => true]);
        $this->actingAs($owner)->get(route('cpl.analisis'))
            ->assertStatus(200)
            ->assertSee('Capaian CPL Parsial');

        $this->actingAs($owner)->get(route('cpl.ketercapaian'))
            ->assertStatus(200)
            ->assertSee('Capaian CPL Parsial');

        config(['simpobe.personal_mode' => false]);
        $this->actingAs($owner)->get(route('cpl.analisis'))
            ->assertStatus(200)
            ->assertDontSee('Capaian CPL Parsial');
    }
}
