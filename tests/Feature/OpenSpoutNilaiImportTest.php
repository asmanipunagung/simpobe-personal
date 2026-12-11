<?php

namespace Tests\Feature;

use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\PenilaianKomponen;
use App\Services\EdlinkSiakadImportService;
use Database\Seeders\SiUndaPersonalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class OpenSpoutNilaiImportTest extends TestCase
{
    use RefreshDatabase;

    private function seedAuditSiCourse(): void
    {
        $this->seed(SiUndaPersonalSeeder::class);

        MataKuliah::create([
            'kode_mk' => 'SIPT4G16',
            'nama_mk' => 'Audit Sistem Informasi',
            'sks' => 3,
            'smt' => 5,
            'prodi' => 'S1 Sistem Informasi',
            'kategori_pembelajaran' => 'reguler',
            'is_ampu_personal' => true,
        ]);
    }

    public function test_imports_csv_edlink_siakad_format_for_parallel_class_idempotently(): void
    {
        $this->seedAuditSiCourse();

        $csvPath = tempnam(sys_get_temp_dir(), 'edlink_5a_').'.csv';
        file_put_contents($csvPath, implode("\n", [
            'NIM,Nama Mahasiswa,Angkatan,Presensi,Tugas,Kuis,UTS,UAS,Nilai Akhir',
            '2457201001.0,Andi Pratama,2024,95,"88,5",85,84,90,"87,5"',
            '2457201002,Rina Lestari,2024,90,78,75,76,80,79',
        ]));

        try {
            $service = app(EdlinkSiakadImportService::class);
            $res1 = $service->importFromFile($csvPath, 'SIPT4G16', '2026/2027', 'Ganjil', '5A');
            $res2 = $service->importFromFile($csvPath, 'SIPT4G16', '2026/2027', 'Ganjil', '5A');

            $this->assertSame(2, $res1['processed']);
            $this->assertSame(2, $res2['processed']);
            $this->assertSame(2, Mahasiswa::count());
            $this->assertSame(2, Krs::forClass('SIPT4G16', '2026/2027', 'Ganjil', '5A')->count());
            $this->assertSame(2, PenilaianKomponen::forClass('SIPT4G16', '2026/2027', 'Ganjil', '5A')->count());

            $nilaiAndi = PenilaianKomponen::where('nim', '2457201001')->firstOrFail();
            $this->assertSame('5A', $nilaiAndi->kelas);
            $this->assertSame(88.5, (float) $nilaiAndi->tugas);
            $this->assertSame(87.5, (float) $nilaiAndi->nilai_akhir);
            $this->assertSame('A', $nilaiAndi->nilai_huruf);
            $this->assertSame('Agung Purwanto, M.Kom.', $nilaiAndi->dosen1);
        } finally {
            @unlink($csvPath);
        }
    }

    public function test_imports_xlsx_via_openspout_and_artisan_command_for_class_5c(): void
    {
        $this->seedAuditSiCourse();

        $xlsxPath = tempnam(sys_get_temp_dir(), 'edlink_5c_').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($xlsxPath);
        $writer->addRow(Row::fromValues(['NIM', 'Nama', 'Kehadiran', 'Tugas', 'Kuis', 'Praktik', 'UTS', 'UAS']));
        $writer->addRow(Row::fromValues(['2457201051', 'Siti Rahma', 100, 80, 80, 80, 80, 80]));
        $writer->close();

        try {
            $this->artisan('obe:import-nilai', [
                'file' => $xlsxPath,
                '--mk' => 'SIPT4G16',
                '--ta' => '2026/2027',
                '--smt' => 'Ganjil',
                '--kelas' => '5C',
            ])->assertExitCode(0);

            $mhs = Mahasiswa::where('nim', '2457201051')->firstOrFail();
            $this->assertSame('2024', $mhs->angkatan);

            $nilai = PenilaianKomponen::forClass('SIPT4G16', '2026/2027', 'Ganjil', '5C')->firstOrFail();
            $this->assertSame('2457201051', $nilai->nim);
            $this->assertSame(82.0, (float) $nilai->nilai_akhir);
            $this->assertSame('B', $nilai->nilai_huruf);
        } finally {
            @unlink($xlsxPath);
        }
    }
}
