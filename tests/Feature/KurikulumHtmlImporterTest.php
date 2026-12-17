<?php

namespace Tests\Feature;

use App\Models\BahanKajian;
use App\Models\BkMk;
use App\Models\Cpl;
use App\Models\CplBk;
use App\Models\CplMk;
use App\Models\CplPl;
use App\Models\Cpmk;
use App\Models\MataKuliah;
use App\Models\PemetaanMkCplCpmk;
use App\Models\ProfilLulusan;
use App\Models\RelasiCapaian;
use App\Models\SubCpmk;
use App\Services\KurikulumHtmlImporter;
use Database\Seeders\SiUndaPersonalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KurikulumHtmlImporterTest extends TestCase
{
    use RefreshDatabase;

    private function sampleKurikulumHtml(): string
    {
        return <<<'HTML'
<!DOCTYPE html>
<html>
<body>
<table>
  <tr><th>#</th><th>Kode</th><th>Rumusan</th><th>Profesi</th></tr>
  <tr><td>1</td><td>PL01</td><td>Lulusan mampu menganalisis data organisasi.</td><td>Associate Data Scientist</td></tr>
  <tr><td>2</td><td>PL03</td><td>Lulusan mampu mengelola risiko proyek SI.</td><td>ICT PM, System Analyst</td></tr>
</table>
<table>
  <tr><th>#</th><th>Kode</th><th>Rumusan</th></tr>
  <tr><td>1</td><td><span>CPL01</span></td><td>Mampu menunjukkan<span class="lvtag lv-A5">A5</span> sikap profesional dan beretika.</td></tr>
  <tr><td>2</td><td><span>CPL07</span></td><td>Mampu mengevaluasi<span class="lvtag lv-C5">C5</span> tata kelola TI organisasi.</td></tr>
  <tr><td>3</td><td><span>CPL09</span></td><td>Mampu menganalisis<span class="lvtag lv-C4">C4</span> risiko sistem informasi.</td></tr>
</table>
<table>
  <tr><th>Kode CPL</th><th>Rumusan Singkat</th><th>PL01</th><th>PL03</th></tr>
  <tr><td>CPL01</td><td>Etika</td><td>✔</td><td>✔</td></tr>
  <tr><td>CPL07</td><td>Tata Kelola</td><td>—</td><td>✔</td></tr>
  <tr><td>CPL09</td><td>Risiko SI</td><td>—</td><td>✔</td></tr>
</table>
<table>
  <tr><th>Bahan Kajian</th><th>CPL01</th><th>CPL07</th><th>CPL09</th></tr>
  <tr><td>BK06<span>IT Governance and Management</span></td><td>—</td><td>✔</td><td>✔</td></tr>
  <tr><td>BK08<span>Information Security and Audit</span></td><td>✔</td><td>✔</td><td>✔</td></tr>
</table>
<script>
const DATA = {
  "step1": [
    {"kode": "SIPT2G14", "nama": "Tata Kelola Teknologi Informasi", "smt": 2, "pl": "PL03", "bk1": "BK06", "bk2": ""},
    {"kode": "SIPT4G16", "nama": "Audit Sistem Informasi", "smt": 4, "pl": "PL03", "bk1": "BK08", "bk2": "BK06"},
    {"kode": "MKW110181", "nama": "Pendidikan Agama", "smt": 1, "pl": "PL01,PL03", "bk1": "BK06", "bk2": ""}
  ],
  "step2": [
    {"kode": "SIPT2G14", "nama": "Tata Kelola Teknologi Informasi", "smt": 2, "pl": "PL03", "c1": "CPL07", "c2": "CPL09", "c3": ""},
    {"kode": "SIPT4G16", "nama": "Audit Sistem Informasi", "smt": 4, "pl": "PL03", "c1": "CPL07", "c2": "CPL09", "c3": ""},
    {"kode": "MKW110181", "nama": "Pendidikan Agama", "smt": 1, "pl": "PL01,PL03", "c1": "CPL01", "c2": "", "c3": ""}
  ],
  "step5": [
    {"kode": "SIPT2G14", "nama": "Tata Kelola Teknologi Informasi", "smt": 2, "cpmk": [
      {"code": "CPMK1-SIPT2G14", "bloom": "C4", "cpl": "CPL07", "text": "Mampu menganalisis kerangka COBIT dan ITIL."}
    ]},
    {"kode": "SIPT4G16", "nama": "Audit Sistem Informasi", "smt": 4, "cpmk": [
      {"code": "CPMK1-SIPT4G16", "bloom": "C4", "cpl": "CPL07", "text": "Mampu menganalisis standar audit ISACA dan ISO 27001."},
      {"code": "CPMK2-SIPT4G16", "bloom": "C4", "cpl": "CPL09", "text": "Mampu menganalisis pengendalian internal SI."}
    ]}
  ],
  "step6": [
    {"kode": "SIPT2G14", "nama": "Tata Kelola Teknologi Informasi", "smt": "2", "pl": "PL03", "sub": [
      {"code": "Sub-CPMK1-CPMK1-SIPT2G14", "bloom": "C4", "text": "Mampu membandingkan domain COBIT dan ITIL."}
    ]},
    {"kode": "SIPT4G16", "nama": "Audit Sistem Informasi", "smt": "4", "pl": "PL03", "sub": [
      {"code": "Sub-CPMK1-CPMK1-SIPT4G16", "bloom": "C4", "text": "Mampu membandingkan kode etik ISACA dengan Annex A ISO 27001."},
      {"code": "Sub-CPMK1-CPMK2-SIPT4G16", "bloom": "C4", "text": "Mampu merancang kontrol risiko aplikasi."}
    ]}
  ]
};
</script>
</body>
</html>
HTML;
    }

    public function test_importer_strips_bloom_badges_and_imports_filtered_courses_idempotently(): void
    {
        config(['simpobe.personal_mode' => true]);
        $this->seed(SiUndaPersonalSeeder::class);

        $importer = app(KurikulumHtmlImporter::class);
        $html = $this->sampleKurikulumHtml();

        $summary1 = $importer->importFromHtml($html, null, ['SIPT2G14', 'SIPT4G16']);
        $summary2 = $importer->importFromHtml($html, null, ['SIPT2G14', 'SIPT4G16']);

        $this->assertSame(2, ProfilLulusan::count());
        $this->assertSame(3, Cpl::count());
        $this->assertSame(4, CplPl::count());
        $this->assertSame(2, BahanKajian::count());
        $this->assertSame(5, CplBk::count());

        // Hanya 2 MK terfilter yang masuk, MKW110181 tidak ikut masuk
        $this->assertSame(2, MataKuliah::count());
        $this->assertDatabaseMissing('mata_kuliah', ['kode_mk' => 'MKW110181']);
        $this->assertDatabaseHas('mata_kuliah', ['kode_mk' => 'SIPT4G16', 'sks' => 3]);

        // CPL verbatim bersih tanpa tag lvtag "A5"/"C5"/"C4"
        $cpl01 = Cpl::where('kode_cpl', 'CPL01')->firstOrFail();
        $this->assertSame('Mampu menunjukkan sikap profesional dan beretika.', $cpl01->deskripsi_cpl);

        // Pemetaan & Capaian lengkap
        $this->assertSame(3, BkMk::count());
        $this->assertSame(4, CplMk::count());
        $this->assertSame(3, Cpmk::count());
        $this->assertSame(3, PemetaanMkCplCpmk::count());
        $this->assertSame(3, SubCpmk::count());
        $this->assertSame(3, RelasiCapaian::count());
        $this->assertSame($summary1['mk'], $summary2['mk']);
    }

    public function test_artisan_command_imports_from_html_file(): void
    {
        config(['simpobe.personal_mode' => true]);
        $this->seed(SiUndaPersonalSeeder::class);

        $tmpFile = tempnam(sys_get_temp_dir(), 'si_unda_kur_');
        file_put_contents($tmpFile, $this->sampleKurikulumHtml());

        try {
            $this->artisan('obe:import-si-unda', [
                'file' => $tmpFile,
                '--mk' => 'SIPT4G16',
            ])->assertExitCode(0);

            $this->assertSame(1, MataKuliah::count());
            $this->assertDatabaseHas('mata_kuliah', ['kode_mk' => 'SIPT4G16']);
            $this->assertSame(2, Cpmk::count());
            $this->assertSame(2, SubCpmk::count());
        } finally {
            @unlink($tmpFile);
        }
    }
}
