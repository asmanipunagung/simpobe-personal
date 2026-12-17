<?php

namespace Tests\Feature;

use App\Livewire\RpsList;
use App\Models\MataKuliah;
use App\Models\Rps;
use App\Models\User;
use App\Services\RpsDocxImporter;
use Database\Seeders\SiUndaPersonalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class RpsDocxImporterTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleRpsDocx(): string
    {
        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:body>
    <w:tbl>
      <w:tr>
        <w:tc><w:p><w:r><w:t>MATA KULIAH (MK)</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>KODE</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>RUMPUN MK</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>BOBOT (SKS)</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>SEMESTER</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>TGL PENYUSUNAN</w:t></w:r></w:p></w:tc>
      </w:tr>
      <w:tr>
        <w:tc><w:p><w:r><w:t>Audit Sistem Informasi</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>SIPT4G16</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>Sistem Informasi</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>T=3</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>P=0</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>5</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>31 Agustus 2026</w:t></w:r></w:p></w:tc>
      </w:tr>
      <w:tr>
        <w:tc><w:p><w:r><w:t>Deskripsi Singkat MK</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>Mata kuliah Audit Sistem Informasi membahas standar ISACA dan ISO 27001.</w:t></w:r></w:p></w:tc>
      </w:tr>
      <w:tr>
        <w:tc><w:p><w:r><w:t>Bahan Kajian : Materi Pembelajaran</w:t></w:r></w:p></w:tc>
        <w:tc>
          <w:p><w:r><w:t>Bahan Kajian:</w:t></w:r></w:p>
          <w:p><w:r><w:t>1. BK08 - Information Security and Risk Management</w:t></w:r></w:p>
          <w:p><w:r><w:t>2. BK06 - IT Governance and Management</w:t></w:r></w:p>
        </w:tc>
      </w:tr>
      <w:tr>
        <w:tc><w:p><w:r><w:t>Pustaka</w:t></w:r></w:p></w:tc>
        <w:tc>
          <w:p><w:r><w:t>Utama:</w:t></w:r></w:p>
          <w:p><w:r><w:t>1. Weber, R. (2013). Information Systems Control and Audit.</w:t></w:r></w:p>
          <w:p><w:r><w:t>2. ISACA. (2019). COBIT 2019 Framework.</w:t></w:r></w:p>
        </w:tc>
      </w:tr>
      <w:tr>
        <w:tc><w:p><w:r><w:t></w:t></w:r></w:p></w:tc>
        <w:tc>
          <w:p><w:r><w:t>Pendukung:</w:t></w:r></w:p>
          <w:p><w:r><w:t>1. Arens et al. (2020). Auditing and Assurance Services.</w:t></w:r></w:p>
        </w:tc>
      </w:tr>
      <w:tr>
        <w:tc><w:p><w:r><w:t>Matakuliah Syarat</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>-</w:t></w:r></w:p></w:tc>
      </w:tr>
      <w:tr>
        <w:tc><w:p><w:r><w:t>(1)</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>(2)</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>(3)</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>(4)</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>(5)</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>(6)</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>(7)</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>(8)</w:t></w:r></w:p></w:tc>
      </w:tr>
      <w:tr>
        <w:tc><w:p><w:r><w:t>1</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>Sub-CPMK1-CPMK1-SIPT4G16</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>Mampu membandingkan kode etik auditor ISACA.</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>Dokumen telaah kode etik; rubrik lulus >= 75.</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>Kuliah interaktif (PB: 1 mg x (3 SKS x 50 menit))</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>LMS Edlink: forum diskusi &amp; unggah tugas</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>Prinsip pengauditan SI [Weber 2013 Bab 1]</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>40%</w:t></w:r></w:p></w:tc>
      </w:tr>
      <w:tr>
        <w:tc><w:p><w:r><w:t>8</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>Evaluasi Tengah Semester / Ujian Tengah Semester (UTS)</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t></w:t></w:r></w:p></w:tc>
      </w:tr>
      <w:tr>
        <w:tc><w:p><w:r><w:t>9</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>Sub-CPMK1-CPMK4-SIPT4G16</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>Mampu memvalidasi temuan audit bersama auditee.</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>Berita acara klarifikasi temuan; lulus >= 75.</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>Simulasi rapat klarifikasi (PB: 1 mg x (3 SKS x 50 menit))</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>LMS Edlink: unggah berita acara</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>Komunikasi temuan audit [Arens 2020 Bab 10]</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>60%</w:t></w:r></w:p></w:tc>
      </w:tr>
      <w:tr>
        <w:tc><w:p><w:r><w:t>16</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>Evaluasi Akhir Semester / Ujian Akhir Semester (UAS)</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t></w:t></w:r></w:p></w:tc>
      </w:tr>
    </w:tbl>
  </w:body>
</w:document>
XML;

        $path = tempnam(sys_get_temp_dir(), 'rps_test_').'.docx';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', $xml);
        $zip->close();

        return $path;
    }

    public function test_imports_si_unda_rps_docx_parses_weeks_and_stores_original_attachment(): void
    {
        Storage::fake('local');
        config(['simpobe.personal_mode' => true]);
        $this->seed(SiUndaPersonalSeeder::class);

        MataKuliah::create([
            'kode_mk' => 'SIPT4G16',
            'nama_mk' => 'Audit Sistem Informasi',
            'sks' => 3,
            'smt' => 5,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $docxPath = $this->createSampleRpsDocx();

        try {
            $importer = app(RpsDocxImporter::class);
            $rps = $importer->importFromFile($docxPath, null, '2026/2027', null, 'RPS_SIPT4G16_Audit.docx');

            $this->assertSame('SIPT4G16', $rps->kode_mk);
            $this->assertSame('2026/2027', $rps->tahun_ajaran);
            $this->assertStringContainsString('ISACA dan ISO 27001', (string) $rps->deskripsi);
            $this->assertCount(2, $rps->bahan_kajian ?? []);
            $this->assertCount(3, $rps->pustaka ?? []);
            $this->assertSame(4, $rps->details()->count());
            $this->assertSame(100.0, (float) $rps->details()->sum('bobot'));

            $this->assertNotEmpty($rps->docx_path);
            $this->assertSame('RPS_SIPT4G16_Audit.docx', $rps->docx_original_name);
            Storage::disk('local')->assertExists($rps->docx_path);

            // Download lampiran asli memerlukan login & mengembalikan berkas docx
            $owner = User::firstOrFail();
            $this->actingAs($owner)
                ->get(route('rps.docx-original', ['id' => $rps->id]))
                ->assertStatus(200)
                ->assertDownload('RPS_SIPT4G16_Audit.docx');
        } finally {
            @unlink($docxPath);
        }
    }

    public function test_artisan_command_imports_rps_docx(): void
    {
        Storage::fake('local');
        config(['simpobe.personal_mode' => true]);
        $this->seed(SiUndaPersonalSeeder::class);

        MataKuliah::create([
            'kode_mk' => 'SIPT4G16',
            'nama_mk' => 'Audit Sistem Informasi',
            'sks' => 3,
            'smt' => 5,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $docxPath = $this->createSampleRpsDocx();

        try {
            $this->artisan('obe:import-rps-docx', [
                'file' => $docxPath,
                '--ta' => '2026/2027',
            ])->assertExitCode(0);

            $rps = Rps::where('kode_mk', 'SIPT4G16')->firstOrFail();
            $this->assertSame(4, $rps->details()->count());
            $this->assertNotEmpty($rps->docx_path);
        } finally {
            @unlink($docxPath);
        }
    }

    public function test_rps_list_livewire_can_upload_and_import_docx(): void
    {
        Storage::fake('local');
        config(['simpobe.personal_mode' => true]);
        $this->seed(SiUndaPersonalSeeder::class);
        $owner = User::firstOrFail();

        MataKuliah::create([
            'kode_mk' => 'SIPT4G16',
            'nama_mk' => 'Audit Sistem Informasi',
            'sks' => 3,
            'smt' => 5,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $docxPath = $this->createSampleRpsDocx();
        $uploaded = UploadedFile::fake()->createWithContent(
            'RPS_SIPT4G16_Audit Sistem Informasi.docx',
            (string) file_get_contents($docxPath)
        );

        try {
            Livewire::actingAs($owner)
                ->test(RpsList::class)
                ->call('openUploadDocxModal')
                ->set('docxTahunAjaran', '2026/2027')
                ->set('docxFile', $uploaded)
                ->call('importDocxRps')
                ->assertSet('showUploadDocxModal', false)
                ->assertSee('DOCX Asli');

            $rps = Rps::where('kode_mk', 'SIPT4G16')->firstOrFail();
            $this->assertSame(4, $rps->details()->count());
            $this->assertSame('RPS_SIPT4G16_Audit Sistem Informasi.docx', $rps->docx_original_name);
        } finally {
            @unlink($docxPath);
        }
    }
    public function test_docx_import_into_mk_taught_by_others_is_forbidden_even_without_kode_override(): void
    {
        Storage::fake('local');
        config(['simpobe.personal_mode' => false, 'simpobe.legacy_unmapped_mk_visible' => false]);

        MataKuliah::create(['kode_mk' => 'SIPT4G16', 'nama_mk' => 'Audit Sistem Informasi', 'sks' => 3, 'smt' => 5, 'prodi' => 'S1 Sistem Informasi']);
        $pengampu = User::factory()->create();
        $dosen = User::factory()->create();
        foreach ([$pengampu, $dosen] as $u) {
            $u->forceFill(['role' => 'dosen', 'level' => 0])->save();
        }
        \App\Models\MkPengampu::create(['user_id' => $pengampu->id, 'kode_mk' => 'SIPT4G16', 'tahun_akademik' => '2026/2027', 'semester' => 'Ganjil', 'kelas' => 'REG', 'is_koordinator' => true]);

        $docxPath = $this->createSampleRpsDocx();
        $uploaded = UploadedFile::fake()->createWithContent('RPS_SIPT4G16_x.docx', (string) file_get_contents($docxPath));

        try {
            Livewire::actingAs($dosen->fresh())
                ->test(RpsList::class)
                ->set('docxTahunAjaran', '2026/2027')
                ->set('docxFile', $uploaded)
                ->call('importDocxRps')
                ->assertForbidden();

            $this->assertSame(0, Rps::where('kode_mk', 'SIPT4G16')->count());
        } finally {
            @unlink($docxPath);
        }
    }
}
