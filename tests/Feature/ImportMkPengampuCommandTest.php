<?php

namespace Tests\Feature;

use App\Models\DosenProfil;
use App\Models\MkPengampu;
use App\Models\PenilaianKomponen;
use App\Models\User;
use App\Services\MkPengampuImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportMkPengampuCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_normalizes_indonesian_academic_titles_spacing_and_case(): void
    {
        $service = app(MkPengampuImportService::class);

        $this->assertSame('budi santoso', $service->normalizeName('Dr. Budi Santoso, M.Kom.'));
        $this->assertSame('budi santoso', $service->normalizeName('  PROF.  DR.  IR.  H.  BUDI   SANTOSO , S.T., M.T., Ph.D. '));
        $this->assertSame('budi santoso', $service->normalizeName('Budi Santoso S.Kom. M.Kom.'));
        $this->assertSame('m fajar pratama', $service->normalizeName('Dr. M. Fajar Pratama, S.Kom., M.Kom.'));
        $this->assertSame('drajat wibowo', $service->normalizeName('Drajat Wibowo, M.T.'));
        $this->assertSame('irma suryani', $service->normalizeName('Irma Suryani, S.Kom.'));
        $this->assertSame('hendra kusuma', $service->normalizeName('H. Hendra Kusuma, M.Kom.'));
        $this->assertSame('agung purwanto', $service->normalizeName('Agung Purwanto, M.Kom. (1146760661130213)'));
        $this->assertSame('1146760661130213', $service->extractEmbeddedIdentifier('Agung Purwanto, M.Kom. (1146760661130213)'));
        $this->assertSame('1146760661130213', $service->extractEmbeddedIdentifier('NUPTK: 1146760661130213'));
    }

    public function test_dry_run_reports_counts_and_names_without_writing_or_leaking_nim(): void
    {
        $andi = User::factory()->create(['name' => 'Andi Wijaya', 'role' => 'dosen']);
        DosenProfil::create([
            'user_id' => $andi->id,
            'nik' => '1146760661130001',
            'nidn' => '1146760661130001',
            'prodi' => 'S1 Sistem Informasi',
            'fakultas' => 'FIKOM',
        ]);

        $dewi = User::factory()->create(['name' => 'Dewi Lestari, S.Kom., M.T.', 'role' => 'dosen']);
        DosenProfil::create([
            'user_id' => $dewi->id,
            'nik' => '1146760661130002',
            'nidn' => '1146760661130002',
            'prodi' => 'S1 Sistem Informasi',
            'fakultas' => 'FIKOM',
        ]);

        // Dua user dengan nama ternormalisasi identik untuk memicu status ambigu.
        User::factory()->create(['name' => 'Budi Santoso, M.Kom.', 'role' => 'dosen']);
        User::factory()->create(['name' => 'Dr. Budi Santoso, M.T.', 'role' => 'dosen']);

        $secretNim = '2401009999';

        PenilaianKomponen::create([
            'nim' => $secretNim,
            'kode_mk' => 'SIPT101',
            'user_id' => $andi->id,
            'smt' => '1',
            'tahun_akademik' => '2025/2026',
            'kelas' => '1A',
            'nik' => '1146760661130001',
            'dosen1' => '  DR. ANDI   WIJAYA, S.T., M.Kom. ',
            'dosen2' => 'dewi lestari',
            'dosen3' => 'Budi Santoso, S.Kom.',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        PenilaianKomponen::create([
            'nim' => '2401008888',
            'kode_mk' => 'SIPT102',
            'user_id' => $andi->id,
            'smt' => '2',
            'tahun_akademik' => '2025/2026',
            'kelas' => '2A',
            'nik' => '1146760661130001',
            'dosen1' => 'Dosen Tamu Tidak Terdaftar',
            'dosen2' => '-',
            'dosen3' => null,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $this->artisan('obe:import-mk-pengampu', ['--dry-run' => true])
            ->expectsOutputToContain('DRY-RUN')
            ->expectsOutputToContain('Dosen Tamu Tidak Terdaftar')
            ->expectsOutputToContain('Budi Santoso, S.Kom.')
            ->doesntExpectOutputToContain($secretNim)
            ->doesntExpectOutputToContain('2401008888')
            ->assertSuccessful();

        // Mode dry-run tidak boleh menulis data apapun ke mk_pengampu.
        $this->assertSame(0, MkPengampu::count());
    }

    public function test_import_maps_by_normalized_name_and_nuptk_and_is_idempotent(): void
    {
        $agung = User::factory()->create(['name' => 'Agung Purwanto, M.Kom.', 'role' => 'kaprodi']);
        DosenProfil::create([
            'user_id' => $agung->id,
            'nik' => '1146760661130213',
            'nidn' => '1146760661130213',
            'prodi' => 'S1 Sistem Informasi',
            'fakultas' => 'FIKOM',
        ]);

        $rizky = User::factory()->create(['name' => 'Rizky Pratama', 'role' => 'dosen']);
        DosenProfil::create([
            'user_id' => $rizky->id,
            'nik' => '1146760661130214',
            'nidn' => '1146760661130214',
            'prodi' => 'S1 Sistem Informasi',
            'fakultas' => 'FIKOM',
        ]);

        // Dua dosen dengan nama sama, dibedakan oleh NUPTK/NIK.
        $budi1 = User::factory()->create(['name' => 'Budi Santoso', 'role' => 'dosen']);
        DosenProfil::create([
            'user_id' => $budi1->id,
            'nik' => '1146760661130301',
            'nidn' => '1146760661130301',
            'prodi' => 'S1 Sistem Informasi',
            'fakultas' => 'FIKOM',
        ]);

        $budi2 = User::factory()->create(['name' => 'Dr. Budi Santoso, M.T.', 'role' => 'dosen']);
        DosenProfil::create([
            'user_id' => $budi2->id,
            'nik' => '1146760661130302',
            'nidn' => '1146760661130302',
            'prodi' => 'S1 Sistem Informasi',
            'fakultas' => 'FIKOM',
        ]);

        // Dummy user harus diabaikan agar tidak memicu konflik/ambigu palsu.
        $dummyAgung = User::factory()->create(['name' => 'Agung Purwanto', 'role' => 'dosen']);
        DosenProfil::create([
            'user_id' => $dummyAgung->id,
            'nik' => 'DOSEN_99_1',
            'nidn' => 'DOSEN_99_1',
            'prodi' => 'S1 Sistem Informasi',
            'fakultas' => 'FIKOM',
        ]);

        // Baris 1 & 2: dua mahasiswa di kelas yang sama (SIPT4G16, smt 4, kelas 4A).
        // dosen1 cocok lewat NUPTK tertanam meskipun nama disingkat, dosen2 lewat nama ternormalisasi.
        PenilaianKomponen::create([
            'nim' => '24010001',
            'kode_mk' => 'SIPT4G16',
            'user_id' => $agung->id,
            'smt' => '4',
            'tahun_akademik' => '2025/2026',
            'kelas' => '4A',
            'nik' => '1146760661130213',
            'dosen1' => 'Agung P. (1146760661130213)',
            'dosen2' => 'RIZKY PRATAMA, M.Kom.',
            'dosen3' => 'Nama Tidak Cocok',
            'prodi' => 'S1 Sistem Informasi',
        ]);
        PenilaianKomponen::create([
            'nim' => '24010002',
            'kode_mk' => 'SIPT4G16',
            'user_id' => $agung->id,
            'smt' => '4',
            'tahun_akademik' => '2025/2026',
            'kelas' => '4A',
            'nik' => '1146760661130213',
            'dosen1' => 'Agung Purwanto, M.Kom.',
            'dosen2' => 'Rizky Pratama',
            'dosen3' => '-',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        // Baris 3: nama ganda Budi Santoso didisambiguasi lewat nik baris untuk dosen1; kelas kosong -> REG.
        // dosen2 memakai nama ganda Budi Santoso tanpa NUPTK -> harus tetap ambigu.
        PenilaianKomponen::create([
            'nim' => '24010003',
            'kode_mk' => 'SIPT4G17',
            'user_id' => $budi2->id,
            'smt' => 'Ganjil',
            'tahun_akademik' => '2025/2026',
            'kelas' => '',
            'nik' => '1146760661130302',
            'dosen1' => 'Budi Santoso, M.T.',
            'dosen2' => 'Budi Santoso',
            'dosen3' => '1146760661130214',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        // Baris 4: konflik NUPTK milik Agung tetapi nama milik Rizky -> harus dilaporkan ambigu, bukan ditebak.
        PenilaianKomponen::create([
            'nim' => '24010004',
            'kode_mk' => 'SIPT4G18',
            'user_id' => $agung->id,
            'smt' => '4',
            'tahun_akademik' => '2025/2026',
            'kelas' => '4B',
            'nik' => '1146760661130213',
            'dosen1' => 'Rizky Pratama (1146760661130213)',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $service = app(MkPengampuImportService::class);
        $firstReport = $service->import(false);

        $this->assertSame(4, $firstReport['mapped']);
        $this->assertSame(4, $firstReport['created']);
        $this->assertSame(0, $firstReport['updated']);
        $this->assertSame(0, $firstReport['unchanged']);
        $this->assertSame(1, $firstReport['unmatched_count']);
        $this->assertSame(['Nama Tidak Cocok'], $firstReport['unmatched_names']);
        $this->assertSame(2, $firstReport['ambiguous_count']);

        $this->assertSame(4, MkPengampu::count());
        $this->assertDatabaseHas('mk_pengampu', [
            'user_id' => $agung->id,
            'kode_mk' => 'SIPT4G16',
            'tahun_akademik' => '2025/2026',
            'semester' => '4',
            'kelas' => '4A',
            'is_koordinator' => true,
        ]);
        $this->assertDatabaseHas('mk_pengampu', [
            'user_id' => $rizky->id,
            'kode_mk' => 'SIPT4G16',
            'tahun_akademik' => '2025/2026',
            'semester' => '4',
            'kelas' => '4A',
            'is_koordinator' => false,
        ]);
        $this->assertDatabaseHas('mk_pengampu', [
            'user_id' => $budi2->id,
            'kode_mk' => 'SIPT4G17',
            'tahun_akademik' => '2025/2026',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'is_koordinator' => true,
        ]);
        $this->assertDatabaseHas('mk_pengampu', [
            'user_id' => $rizky->id,
            'kode_mk' => 'SIPT4G17',
            'tahun_akademik' => '2025/2026',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'is_koordinator' => false,
        ]);

        // Menjalankan perintah kedua kalinya tidak boleh menduplikasi baris.
        $this->artisan('obe:import-mk-pengampu')
            ->expectsOutputToContain('LIVE')
            ->assertSuccessful();

        $secondReport = $service->import(false);
        $this->assertSame(4, MkPengampu::count());
        $this->assertSame(0, $secondReport['created']);
        $this->assertSame(0, $secondReport['updated']);
        $this->assertSame(4, $secondReport['unchanged']);
    }

    public function test_promotes_existing_member_to_koordinator_without_duplicating(): void
    {
        $dosen = User::factory()->create(['name' => 'Siti Aminah', 'role' => 'dosen']);

        MkPengampu::create([
            'user_id' => $dosen->id,
            'kode_mk' => 'SIPT201',
            'tahun_akademik' => '2025/2026',
            'semester' => '2',
            'kelas' => '2A',
            'is_koordinator' => false,
        ]);

        PenilaianKomponen::create([
            'nim' => '24010010',
            'kode_mk' => 'SIPT201',
            'user_id' => $dosen->id,
            'smt' => '2',
            'tahun_akademik' => '2025/2026',
            'kelas' => '2A',
            'dosen1' => 'Dr. Siti Aminah, M.Kom.',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $report = app(MkPengampuImportService::class)->import(false);

        $this->assertSame(1, MkPengampu::count());
        $this->assertSame(0, $report['created']);
        $this->assertSame(1, $report['updated']);
        $this->assertTrue(MkPengampu::first()->is_koordinator);
    }
}
