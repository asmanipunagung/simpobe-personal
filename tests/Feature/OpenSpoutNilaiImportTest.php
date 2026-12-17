<?php

namespace Tests\Feature;

use App\Livewire\NilaiManager;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\PenilaianKomponen;
use App\Models\User;
use App\Services\EdlinkSiakadImportService;
use Database\Seeders\SiUndaPersonalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class OpenSpoutNilaiImportTest extends TestCase
{
    use RefreshDatabase;

    private function seedAuditSiCourse(): void
    {
        config(['simpobe.personal_mode' => true]);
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

    public function test_imports_multi_row_gradebook_with_presensi_poin_012_and_skips_footer_notes(): void
    {
        config(['simpobe.personal_mode' => true]);
        $this->seed(SiUndaPersonalSeeder::class);

        MataKuliah::create([
            'kode_mk' => 'SIPT4G17',
            'nama_mk' => 'Perencanaan Strategis dan Rekayasa Sistem',
            'sks' => 3,
            'smt' => 5,
            'prodi' => 'S1 Sistem Informasi',
            'kategori_pembelajaran' => 'reguler',
            'is_ampu_personal' => true,
        ]);

        $xlsxPath = tempnam(sys_get_temp_dir(), 'gradebook_psrs_').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($xlsxPath);
        $writer->getCurrentSheet()->setName('5A');

        // Row 1: header grup
        $r1 = array_fill(0, 50, '');
        $r1[0] = 'No';
        $r1[1] = 'NPM';
        $r1[2] = 'Nama Mahasiswa';
        $r1[3] = 'Aktivitas';
        $r1[4] = 'Presensi';
        $r1[21] = 'Project/Psikomotor (35%)';
        $r1[41] = 'Sikap (15%)';
        $r1[42] = 'Sikap';
        $r1[43] = 'Psiko';
        $r1[44] = 'Pre test ';
        $r1[45] = 'Post test ';
        $r1[46] = 'UTS';
        $r1[47] = 'UAS';
        $r1[48] = 'Nilai Akhir';

        // Row 2: sub-grup
        $r2 = array_fill(0, 50, '');
        $r2[21] = 1;
        $r2[22] = 2;
        $r2[23] = 3;
        $r2[24] = 4;
        $r2[25] = 5;
        $r2[26] = 'Total';
        $r2[27] = 'Kuis dan Keaktifan';
        $r2[36] = 'Tugas';
        $r2[39] = 'UTS';
        $r2[40] = 'UAS';

        // Row 3: indeks & bobot
        $r3 = array_fill(0, 50, '');
        for ($m = 1; $m <= 16; $m++) {
            $r3[3 + $m] = $m;
        }
        $r3[20] = 'Total';
        $r3[35] = 'Rata-rata';
        $r3[38] = 'Rata-rata';
        $r3[42] = 0.15;
        $r3[43] = 0.35;
        $r3[44] = 0.1;
        $r3[45] = 0.1;
        $r3[46] = 0.15;
        $r3[47] = 0.15;
        $r3[48] = 'Angka';
        $r3[49] = 'Huruf';

        // Row 4: Mahasiswa 1 (31/32 hadir = 96.88%)
        $mhs1 = array_fill(0, 50, '');
        $mhs1[0] = 1;
        $mhs1[1] = '2457201002354';
        $mhs1[2] = 'NASYWA SALSABIILA ROMADHONA';
        for ($m = 0; $m < 16; $m++) {
            $mhs1[4 + $m] = ($m === 3) ? 1 : 2; // 15x2 + 1x1 = 31
        }
        $mhs1[20] = 31;
        $mhs1[21] = 90;
        $mhs1[22] = 90;
        $mhs1[23] = 90;
        $mhs1[24] = 90;
        $mhs1[25] = 90;
        $mhs1[26] = 90;
        $mhs1[35] = 85.875;
        $mhs1[38] = 85;
        $mhs1[39] = 85;  // UTS mentah
        $mhs1[40] = 100; // UAS mentah
        $mhs1[41] = 90;  // Sikap
        $mhs1[42] = 13.5;
        $mhs1[43] = 31.5;
        $mhs1[44] = 8.5875;
        $mhs1[45] = 8.5;
        $mhs1[46] = 12.75; // UTS terbobot (jangan diambil!)
        $mhs1[47] = 15;    // UAS terbobot (jangan diambil!)
        $mhs1[48] = 89.8375;
        $mhs1[49] = 'A';

        // Row 5: Mahasiswa 2 (28/32 hadir = 87.5%, huruf A-)
        $mhs2 = array_fill(0, 50, '');
        $mhs2[0] = 2;
        $mhs2[1] = '2457201002405';
        $mhs2[2] = 'ALYA PINNA APRIANI';
        for ($m = 0; $m < 16; $m++) {
            $mhs2[4 + $m] = in_array($m, [0, 1], true) ? 0 : 2; // 14x2 = 28
        }
        $mhs2[20] = 28;
        $mhs2[26] = 84;
        $mhs2[35] = 80;
        $mhs2[38] = 82;
        $mhs2[39] = 78;
        $mhs2[40] = 86;
        $mhs2[41] = 85;
        $mhs2[48] = 82.4;
        $mhs2[49] = 'A-';

        // Row 6 & 7: catatan bawah / legenda (harus dilewati)
        $note1 = array_fill(0, 50, '');
        $note1[21] = 'P2:10/08/2026';
        $note2 = array_fill(0, 50, '');
        $note2[27] = 'A: Aktif';

        $writer->addRow(Row::fromValues($r1));
        $writer->addRow(Row::fromValues($r2));
        $writer->addRow(Row::fromValues($r3));
        $writer->addRow(Row::fromValues($mhs1));
        $writer->addRow(Row::fromValues($mhs2));
        $writer->addRow(Row::fromValues($note1));
        $writer->addRow(Row::fromValues($note2));
        $writer->close();

        try {
            $summary = app(EdlinkSiakadImportService::class)->importFromFile(
                $xlsxPath,
                'SIPT4G17',
                '2026/2027',
                'Ganjil',
                'AUTO'
            );

            $this->assertSame(2, $summary['processed']);
            $this->assertSame('5A', $summary['kelas']);
            $this->assertSame(2, Mahasiswa::count());
            $this->assertSame(2, Krs::forClass('SIPT4G17', '2026/2027', 'Ganjil', '5A')->count());
            $krs1 = Krs::forClass('SIPT4G17', '2026/2027', 'Ganjil', '5A')
                ->where('mahasiswa_id', '2457201002354')
                ->firstOrFail();
            $this->assertSame('NASYWA SALSABIILA ROMADHONA', $krs1->mahasiswa?->nama);

            $n1 = PenilaianKomponen::forClass('SIPT4G17', '2026/2027', 'Ganjil', '5A')
                ->where('nim', '2457201002354')
                ->firstOrFail();
            $this->assertSame(96.88, (float) $n1->kehadiran);
            $this->assertSame(90.0, (float) $n1->praktik);
            $this->assertSame(85.88, (float) $n1->kuiz);
            $this->assertSame(85.0, (float) $n1->tugas);
            $this->assertSame(85.0, (float) $n1->uts);
            $this->assertSame(100.0, (float) $n1->uas);
            $this->assertSame(89.84, (float) $n1->nilai_akhir);
            $this->assertSame('A', $n1->nilai_huruf);

            $n2 = PenilaianKomponen::forClass('SIPT4G17', '2026/2027', 'Ganjil', '5A')
                ->where('nim', '2457201002405')
                ->firstOrFail();
            $this->assertSame(87.5, (float) $n2->kehadiran);
            $this->assertSame('A-', $n2->nilai_huruf);
        } finally {
            @unlink($xlsxPath);
        }
    }

    public function test_imports_multi_sheet_gradebook_with_partial_meetings_and_ignores_helper_sheet(): void
    {
        $this->seedAuditSiCourse();

        $xlsxPath = tempnam(sys_get_temp_dir(), 'gradebook_multi_').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($xlsxPath);

        $writeSheet = function (string $sheetName, string $nim, string $nama, int $hadirPoin) use ($writer): void {
            $r1 = array_fill(0, 32, '');
            $r1[0] = 'No';
            $r1[1] = 'NPM';
            $r1[2] = 'Nama Mahasiswa';
            $r1[4] = 'Presensi';
            $r1[21] = 'Project/Psikomotor (40%)';
            $r1[25] = 'Sikap (15%)';
            $r1[26] = 'Sikap';
            $r1[27] = 'UTS';
            $r1[28] = 'UAS';
            $r1[29] = 'Nilai Akhir';

            $r2 = array_fill(0, 32, '');
            $r2[21] = 1;
            $r2[22] = 'Total';
            $r2[23] = 'UTS';
            $r2[24] = 'UAS';

            $r3 = array_fill(0, 32, '');
            for ($m = 1; $m <= 16; $m++) {
                $r3[3 + $m] = $m;
            }
            $r3[20] = 'Total';
            $r3[26] = 0.15;
            $r3[27] = 0.15;
            $r3[28] = 0.15;
            $r3[29] = 'Angka';
            $r3[30] = 'Huruf';

            // Hanya 4 pertemuan terlaksana (poin maks 8)
            $row = array_fill(0, 32, '');
            $row[0] = 1;
            $row[1] = $nim;
            $row[2] = $nama;
            $row[4] = 2;
            $row[5] = 2;
            $row[6] = 2;
            $row[7] = $hadirPoin; // 2 -> 8/8 = 100%, 1 -> 7/8 = 87.5%
            $row[20] = 6 + $hadirPoin;
            $row[21] = 85;
            $row[22] = 85;
            $row[23] = 80;
            $row[24] = 88;
            $row[25] = 90;
            $row[29] = 84.5;
            $row[30] = 'A-';

            $writer->addRow(Row::fromValues($r1));
            $writer->addRow(Row::fromValues($r2));
            $writer->addRow(Row::fromValues($r3));
            $writer->addRow(Row::fromValues($row));
        };

        $writer->getCurrentSheet()->setName('5A');
        $writeSheet('5A', '2457201002354', 'NASYWA', 2);

        $sheet5c = $writer->addNewSheetAndMakeItCurrent();
        $sheet5c->setName('5C');
        $writeSheet('5C', '2357201102309', 'NIKKI', 1);

        // Sheet pembantu tanpa header penilaian (harus diabaikan)
        $helper = $writer->addNewSheetAndMakeItCurrent();
        $helper->setName('Sheet2');
        $writer->addRow(Row::fromValues(['', '', '2357201102309', 'NIKKI']));

        $writer->close();

        try {
            $summary = app(EdlinkSiakadImportService::class)->importFromFile(
                $xlsxPath,
                'SIPT4G16',
                '2026/2027',
                'Ganjil',
                'AUTO'
            );

            $this->assertSame(2, $summary['processed']);
            $this->assertEqualsCanonicalizing(['5A', '5C'], $summary['classes']);

            $n5a = PenilaianKomponen::forClass('SIPT4G16', '2026/2027', 'Ganjil', '5A')->firstOrFail();
            $this->assertSame(100.0, (float) $n5a->kehadiran);
            $this->assertSame(80.0, (float) $n5a->uts);

            $n5c = PenilaianKomponen::forClass('SIPT4G16', '2026/2027', 'Ganjil', '5C')->firstOrFail();
            $this->assertSame(87.5, (float) $n5c->kehadiran);
            $this->assertSame('A-', $n5c->nilai_huruf);
        } finally {
            @unlink($xlsxPath);
        }
    }

    public function test_nilai_manager_livewire_auto_detects_and_imports_multi_row_gradebook(): void
    {
        $this->seedAuditSiCourse();
        $owner = User::firstOrFail();

        $xlsxPath = tempnam(sys_get_temp_dir(), 'livewire_gb_').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($xlsxPath);
        $writer->getCurrentSheet()->setName('5A');

        $r1 = array_fill(0, 32, '');
        $r1[0] = 'No';
        $r1[1] = 'NPM';
        $r1[2] = 'Nama Mahasiswa';
        $r1[4] = 'Presensi';
        $r1[21] = 'Project/Psikomotor (35%)';
        $r1[25] = 'Sikap (15%)';
        $r1[26] = 'Sikap';
        $r1[27] = 'UTS';
        $r1[28] = 'UAS';
        $r1[29] = 'Nilai Akhir';

        $r2 = array_fill(0, 32, '');
        $r2[21] = 1;
        $r2[22] = 'Total';
        $r2[23] = 'UTS';
        $r2[24] = 'UAS';

        $r3 = array_fill(0, 32, '');
        for ($m = 1; $m <= 16; $m++) {
            $r3[3 + $m] = $m;
        }
        $r3[20] = 'Total';
        $r3[26] = 0.15;
        $r3[27] = 0.15;
        $r3[28] = 0.15;
        $r3[29] = 'Angka';
        $r3[30] = 'Huruf';

        $row = array_fill(0, 32, '');
        $row[0] = 1;
        $row[1] = '2457201002354';
        $row[2] = 'NASYWA SALSABIILA ROMADHONA';
        for ($m = 0; $m < 16; $m++) {
            $row[4 + $m] = 2;
        }
        $row[20] = 32;
        $row[21] = 90;
        $row[22] = 90;
        $row[23] = 85;
        $row[24] = 95;
        $row[25] = 90;
        $row[29] = 90.0;
        $row[30] = 'A';

        $writer->addRow(Row::fromValues($r1));
        $writer->addRow(Row::fromValues($r2));
        $writer->addRow(Row::fromValues($r3));
        $writer->addRow(Row::fromValues($row));
        $writer->close();

        $uploaded = UploadedFile::fake()->createWithContent(
            'Penilaian Mahasiswa(A).xlsx',
            (string) file_get_contents($xlsxPath)
        );

        try {
            Livewire::actingAs($owner)
                ->test(NilaiManager::class)
                ->set('kode_mk', 'SIPT4G16')
                ->set('tahun_akademik', '2026/2027')
                ->set('smt', 'Ganjil')
                ->set('kelas', '')
                ->set('file_import', $uploaded)
                ->call('importProses')
                ->assertHasNoErrors();

            $nilai = PenilaianKomponen::forClass('SIPT4G16', '2026/2027', 'Ganjil', '5A')
                ->where('nim', '2457201002354')
                ->firstOrFail();

            $this->assertSame(100.0, (float) $nilai->kehadiran);
            $this->assertSame(90.0, (float) $nilai->praktik);
            $this->assertSame(85.0, (float) $nilai->uts);
            $this->assertSame(95.0, (float) $nilai->uas);
            $this->assertSame(90.0, (float) $nilai->nilai_akhir);
            $this->assertSame('A', $nilai->nilai_huruf);
            $this->assertSame(1, Krs::forClass('SIPT4G16', '2026/2027', 'Ganjil', '5A')->count());
        } finally {
            @unlink($xlsxPath);
        }
    }
}
