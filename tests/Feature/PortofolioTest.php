<?php

namespace Tests\Feature;

use App\Livewire\EvaluasiCpmkManager;
use App\Livewire\PortofolioManager;
use App\Models\Cpl;
use App\Models\Cpmk;
use App\Models\Fakultas;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\MetodePenilaian;
use App\Models\MkPengampu;
use App\Models\Portofolio;
use App\Models\Prodi;
use App\Models\RelasiCapaian;
use App\Models\SubCpmk;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class PortofolioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DB::statement('PRAGMA foreign_keys = OFF;');

        if (! Schema::hasTable('penilaian_komponens')) {
            Schema::create('penilaian_komponens', function ($table) {
                $table->id();
                $table->string('nim')->nullable();
                $table->string('kode_mk')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('smt')->nullable();
                $table->string('tahun_akademik')->nullable();
                $table->decimal('kehadiran', 5, 2)->default(0);
                $table->decimal('tugas', 5, 2)->default(0);
                $table->decimal('kuiz', 5, 2)->default(0);
                $table->decimal('praktik', 5, 2)->default(0);
                $table->decimal('uts', 5, 2)->default(0);
                $table->decimal('uas', 5, 2)->default(0);
                $table->decimal('nilai_mbkm', 5, 2)->default(0);
                $table->decimal('nilai_akhir', 5, 2)->default(0);
                $table->string('nilai_huruf')->nullable();
                $table->string('nik')->nullable();
                $table->string('dosen1')->nullable();
                $table->string('dosen2')->nullable();
                $table->string('dosen3')->nullable();
                $table->string('prodi')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('portofolios')) {
            Schema::table('portofolios', function (Blueprint $table) {
                $cols = [
                    'prodi' => fn () => $table->string('prodi')->nullable(),
                    'integrasi_penelitian' => fn () => $table->string('integrasi_penelitian')->nullable(),
                    'integrasi_pengabmas' => fn () => $table->string('integrasi_pengabmas')->nullable(),
                    'lik_jurnal_pengajaran' => fn () => $table->string('lik_jurnal_pengajaran')->nullable(),
                    'link_presensi_kehadiran_mahasiswa' => fn () => $table->string('link_presensi_kehadiran_mahasiswa')->nullable(),
                    'link_bahan_ajar' => fn () => $table->string('link_bahan_ajar')->nullable(),
                    'link_analisis_soal' => fn () => $table->string('link_analisis_soal')->nullable(),
                    'link_sampel_pekerjaan_mahasiswa' => fn () => $table->string('link_sampel_pekerjaan_mahasiswa')->nullable(),
                    'link_nilai_panjang' => fn () => $table->string('link_nilai_panjang')->nullable(),
                    'status_kaprodi' => fn () => $table->string('status_kaprodi')->default('Pending'),
                    'status_dekan' => fn () => $table->string('status_dekan')->default('Pending'),
                    'catatan_kaprodi' => fn () => $table->text('catatan_kaprodi')->nullable(),
                    'catatan_dekan' => fn () => $table->text('catatan_dekan')->nullable(),
                    'verified_kaprodi_at' => fn () => $table->timestamp('verified_kaprodi_at')->nullable(),
                    'verified_dekan_at' => fn () => $table->timestamp('verified_dekan_at')->nullable(),
                    'kelas' => fn () => $table->string('kelas')->nullable(),
                ];

                foreach ($cols as $name => $adder) {
                    if (! Schema::hasColumn('portofolios', $name)) {
                        $adder();
                    }
                }
            });
        }

        try {
            Schema::table('mata_kuliah', function ($table) {
                $table->unique('kode_mk');
            });
        } catch (\Exception $e) {
        }
        try {
            Schema::table('cpl_prodi', function ($table) {
                $table->unique('kode_cpl');
            });
        } catch (\Exception $e) {
        }
        try {
            Schema::table('cpmk', function ($table) {
                $table->unique('kode_cpmk');
            });
        } catch (\Exception $e) {
        }
        try {
            Schema::table('sub_cpmk', function ($table) {
                $table->unique('kode_sub_cpmk');
            });
        } catch (\Exception $e) {
        }
    }

    public function test_user_can_access_portofolio_index(): void
    {
        $user = User::factory()->create();

        $user->profil()->create([
            'prodi' => 'Informatika',
            'fakultas' => 'Fakultas Sains dan Teknologi',
            'jabatan_struktural' => 'Dosen',
            'nidn' => '1234567890',
            'nik' => '987654321',
        ]);

        $this->actingAs($user);

        $response = $this->get('/penilaian-obe/portofolio');

        $response->assertStatus(200);
    }

    public function test_user_can_download_portofolio_with_correct_dynamic_attributes(): void
    {
        // 1. Setup master data
        $fakultas = Fakultas::create([
            'nama_fakultas' => 'Kesehatan',
            'kode_fakultas' => 'FKES',
        ]);

        $prodi = Prodi::create([
            'fakultas_id' => $fakultas->id,
            'nama_prodi' => 'S1 Farmasi',
            'kode_prodi' => 'FAR-S1',
            'jenjang' => 'S1',
        ]);

        $kurikulum = Kurikulum::create([
            'nama_kurikulum' => 'Kurikulum Farmasi 2026',
            'tahun' => 2026,
            'is_aktif' => true,
        ]);

        $mk = MataKuliah::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_mk' => 'FA1104',
            'nama_mk' => 'Kimia Farmasi',
            'deskripsi' => 'Dasar kimia farmasi',
            'sks' => 3,
            'smt' => 1,
            'sks_teori' => 2,
            'sks_praktik' => 1,
            'prodi' => 'S1 Farmasi',
            'is_pilihan' => false,
        ]);

        // Create Cpl, Cpmk, SubCpmk
        $cpl = Cpl::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_cpl' => 'CPL1',
            'deskripsi_cpl' => 'Deskripsi CPL1',
            'prodi' => 'S1 Farmasi',
        ]);

        $cpmk = Cpmk::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_cpmk' => 'CPMK1',
            'deskripsi_cpmk' => 'Deskripsi CPMK1',
            'prodi' => 'S1 Farmasi',
        ]);

        $subCpmk = SubCpmk::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_sub_cpmk' => 'Sub-CPMK1',
            'uraian_sub_cpmk' => 'Uraian Sub-CPMK1',
            'materi_pembelajaran' => 'Materi Kimia Farmasi',
            'prodi' => 'S1 Farmasi',
        ]);

        // Create RelasiCapaian
        RelasiCapaian::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_mk' => 'FA1104',
            'kode_cpl' => 'CPL1',
            'kode_cpmk' => 'CPMK1',
            'kode_sub_cpmk' => 'Sub-CPMK1',
            'prodi' => 'S1 Farmasi',
        ]);

        // Create MetodePenilaian
        MetodePenilaian::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_mk' => 'FA1104',
            'kode_cpmk' => 'CPMK1',
            'kode_sub_cpmk' => 'Sub-CPMK1',
            'prodi' => 'S1 Farmasi',
            'uts' => 50,
            'uas' => 50,
        ]);

        // Create Mahasiswa
        $mahasiswa = Mahasiswa::create([
            'nim' => '111111',
            'nama' => 'Budi',
            'angkatan' => '2024',
            'prodi' => 'S1 Farmasi',
        ]);

        // Create PenilaianKomponen
        DB::table('penilaian_komponens')->insert([
            'nim' => '111111',
            'kode_mk' => 'FA1104',
            'uts' => 80,
            'uas' => 90,
            'prodi' => 'S1 Farmasi',
            'tahun_akademik' => '2024',
        ]);

        // 2. Setup Dean and Kaprodi users
        $dekanUser = User::factory()->create([
            'name' => 'Dr. Dean Kesehatan',
        ]);
        $dekanUser->profil()->create([
            'prodi' => 'S1 Farmasi',
            'fakultas' => 'Kesehatan',
            'jabatan_struktural' => 'Dekan',
            'nidn' => '888888',
            'nik' => '888888',
        ]);

        $kaprodiUser = User::factory()->create([
            'name' => 'Dr. Kaprodi Farmasi',
        ]);
        $kaprodiUser->profil()->create([
            'prodi' => 'S1 Farmasi',
            'fakultas' => 'Kesehatan',
            'jabatan_struktural' => 'Kaprodi',
            'nidn' => '999999',
            'nik' => '999999',
        ]);

        // 3. Setup Portofolio
        $portofolio = Portofolio::create([
            'kode_mk' => 'FA1104',
            'angkatan' => '2024',
            'link_rps' => 'http://example.com/rps',
            'lik_jurnal_pengajaran' => 'http://example.com/jurnal',
            'link_presensi_kehadiran_mahasiswa' => 'http://example.com/presensi',
            'link_bahan_ajar' => 'http://example.com/bahan',
            'link_analisis_soal' => 'http://example.com/soal',
            'link_sampel_pekerjaan_mahasiswa' => 'http://example.com/sampel',
            'link_nilai_panjang' => 'http://example.com/nilai',
        ]);

        // 4. Authenticate and GET the download view
        $this->actingAs($kaprodiUser);

        $response = $this->get('/portofolio/download/FA1104/2024');

        $response->assertStatus(200);
        $response->assertSee('Fakultas Kesehatan');
        $response->assertSee('Dekan FKES');
        $response->assertSee('Dr. Dean Kesehatan');
        $response->assertSee('Dr. Kaprodi Farmasi');
        $response->assertSee('Budi');
        $response->assertSee('85.00'); // (50% * 80) + (50% * 90) = 40 + 45 = 85
        $response->assertSee('Tinggi');
    }

    public function test_profesi_apoteker_portofolio_displays_kelas_and_filters_students_by_kelas(): void
    {
        $user = User::factory()->create();
        $user->profil()->create([
            'prodi' => 'Profesi Apoteker',
            'fakultas' => 'Kesehatan',
            'jabatan_struktural' => 'Dosen',
            'nidn' => '112233',
            'nik' => '112233',
        ]);

        Mahasiswa::create([
            'nim' => 'APT001',
            'nama' => 'Ahmad Apoteker A',
            'angkatan' => '2024',
            'prodi' => 'Profesi Apoteker',
            'kelas' => 'A',
        ]);

        Mahasiswa::create([
            'nim' => 'APT002',
            'nama' => 'Budi Apoteker B',
            'angkatan' => '2024',
            'prodi' => 'Profesi Apoteker',
            'kelas' => 'B',
        ]);

        MataKuliah::create([
            'kode_mk' => 'APT101',
            'nama_mk' => 'Farmasi Klinik',
            'prodi' => 'Profesi Apoteker',
            'sks' => 2,
            'smt' => 1,
        ]);

        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'APT101',
            'tahun_akademik' => '2024/2025',
            'semester' => 'Ganjil',
            'kelas' => 'A',
            'is_koordinator' => true,
        ]);
        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'APT101',
            'tahun_akademik' => '2024/2025',
            'semester' => 'Ganjil',
            'kelas' => 'B',
            'is_koordinator' => true,
        ]);

        DB::table('penilaian_komponens')->insert([
            ['nim' => 'APT001', 'kode_mk' => 'APT101', 'prodi' => 'Profesi Apoteker', 'tahun_akademik' => '2024/2025', 'smt' => '1', 'dosen1' => 'Dr. Apoteker'],
            ['nim' => 'APT002', 'kode_mk' => 'APT101', 'prodi' => 'Profesi Apoteker', 'tahun_akademik' => '2024/2025', 'smt' => '1', 'dosen1' => 'Dr. Apoteker'],
        ]);

        Portofolio::create([
            'kode_mk' => 'APT101',
            'angkatan' => '2024',
            'tahun_akademik' => '2024/2025',
            'semester' => '1',
            'kelas' => 'A',
            'prodi' => 'Profesi Apoteker',
        ]);

        Portofolio::create([
            'kode_mk' => 'APT101',
            'angkatan' => '2024',
            'tahun_akademik' => '2024/2025',
            'semester' => '1',
            'kelas' => 'B',
            'prodi' => 'Profesi Apoteker',
        ]);

        $this->actingAs($user);

        // Test index displays Kelas column and items
        $indexResponse = $this->get('/penilaian-obe/portofolio');
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Kelas');
        $indexResponse->assertSee('Kelas A');
        $indexResponse->assertSee('Kelas B');

        // Test download with kelas=A shows only Ahmad Apoteker A
        $downloadResponseA = $this->get('/portofolio/download/APT101/2024?kelas=A');
        $downloadResponseA->assertStatus(200);
        $downloadResponseA->assertSee('Ahmad Apoteker A');
        $downloadResponseA->assertDontSee('Budi Apoteker B');

        // Test download with kelas=B shows only Budi Apoteker B
        $downloadResponseB = $this->get('/portofolio/download/APT101/2024?kelas=B');
        $downloadResponseB->assertStatus(200);
        $downloadResponseB->assertSee('Budi Apoteker B');
        $downloadResponseB->assertDontSee('Ahmad Apoteker A');
    }

    public function test_non_apoteker_portofolio_does_not_display_kelas_and_groups_per_angkatan(): void
    {
        $user = User::factory()->create();
        $user->profil()->create([
            'prodi' => 'Informatika',
            'fakultas' => 'Fakultas Sains dan Teknologi',
            'jabatan_struktural' => 'Dosen',
            'nidn' => '998877',
            'nik' => '998877',
        ]);

        Mahasiswa::create([
            'nim' => 'IF001',
            'nama' => 'Mhs Class A',
            'angkatan' => '2024',
            'prodi' => 'Informatika',
            'kelas' => 'A',
        ]);

        Mahasiswa::create([
            'nim' => 'IF002',
            'nama' => 'Mhs Class B',
            'angkatan' => '2024',
            'prodi' => 'Informatika',
            'kelas' => 'B',
        ]);

        MataKuliah::create([
            'kode_mk' => 'IF101',
            'nama_mk' => 'Algoritma',
            'prodi' => 'Informatika',
            'sks' => 3,
            'smt' => 1,
        ]);

        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'IF101',
            'tahun_akademik' => '2024/2025',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'is_koordinator' => true,
        ]);
        // Portofolio tanpa periode eksplisit memakai default migrasi (2026/2027 Ganjil REG).
        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'IF101',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'is_koordinator' => true,
        ]);

        DB::table('penilaian_komponens')->insert([
            ['nim' => 'IF001', 'kode_mk' => 'IF101', 'prodi' => 'Informatika', 'tahun_akademik' => '2024/2025', 'smt' => '1', 'dosen1' => 'Dr. Info'],
            ['nim' => 'IF002', 'kode_mk' => 'IF101', 'prodi' => 'Informatika', 'tahun_akademik' => '2024/2025', 'smt' => '1', 'dosen1' => 'Dr. Info'],
        ]);

        Portofolio::create([
            'kode_mk' => 'IF101',
            'angkatan' => '2024',
            'prodi' => 'Informatika',
        ]);

        $this->actingAs($user);

        // Test index for non-Apoteker does NOT display Kelas header or dropdown
        $indexResponse = $this->get('/penilaian-obe/portofolio');
        $indexResponse->assertStatus(200);
        $indexResponse->assertDontSee('-- Semua Kelas --');
        $indexResponse->assertDontSee('Kelas A');
        $indexResponse->assertDontSee('Kelas B');

        // Test download without kelas parameter includes all students of that angkatan
        $downloadResponse = $this->get('/portofolio/download/IF101/2024');
        $downloadResponse->assertStatus(200);
        $downloadResponse->assertSee('Mhs Class A');
        $downloadResponse->assertSee('Mhs Class B');
    }

    public function test_portofolio_verification_records_history_and_timestamps(): void
    {
        $kaprodi = User::factory()->create(['role' => 'kaprodi']);
        $kaprodi->profil()->create([
            'prodi' => 'Informatika',
            'fakultas' => 'Fakultas Sains dan Teknologi',
            'jabatan_struktural' => 'Kaprodi',
            'nik' => '123456789',
            'nidn' => '123456789',
        ]);

        $portofolio = Portofolio::create([
            'kode_mk' => 'IF202',
            'angkatan' => '2024',
            'prodi' => 'Informatika',
            'status_kaprodi' => 'Pending',
        ]);

        $this->actingAs($kaprodi);

        // 1. Kaprodi Rejects portfolio with revision note
        $rejectResponse = $this->postJson('/portofolio/verify', [
            'kode_mk' => 'IF202',
            'angkatan' => '2024',
            'role' => 'kaprodi',
            'status' => 'Ditolak',
            'catatan' => 'Silakan lengkapi link analisis soal.',
        ]);

        $rejectResponse->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseHas('portofolios', [
            'kode_mk' => 'IF202',
            'status_kaprodi' => 'Ditolak',
        ]);

        // 2. Query History Endpoint
        $historyResponse = $this->getJson('/portofolio/history/IF202/2024');
        $historyResponse->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('histories.0.status', 'Ditolak')
            ->assertJsonPath('histories.0.catatan', 'Silakan lengkapi link analisis soal.');
    }

    public function test_portofolio_draft_save_retains_ditolak_status_until_explicitly_resubmitted(): void
    {
        $user = User::factory()->create(['role' => 'dosen']);
        $user->profil()->create(['prodi' => 'Informatika', 'nik' => '1234567890', 'fakultas' => 'Fakultas Kesehatan']);

        MataKuliah::create([
            'kode_mk' => 'IF303',
            'nama_mk' => 'Pemrograman Web',
            'prodi' => 'Informatika',
            'sks' => 3,
            'smt' => '3',
        ]);

        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'IF303',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'is_koordinator' => true,
        ]);

        Mahasiswa::create([
            'nim' => '24303001',
            'nama' => 'Mahasiswa IF303',
            'angkatan' => '2024',
            'prodi' => 'Informatika',
            'kelas' => 'REG',
        ]);

        DB::table('penilaian_komponens')->insert([
            'nim' => '24303001',
            'kode_mk' => 'IF303',
            'tahun_akademik' => '2026/2027',
            'smt' => 'Ganjil',
            'prodi' => 'Informatika',
        ]);

        $portofolio = Portofolio::create([
            'kode_mk' => 'IF303',
            'angkatan' => '2024',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'prodi' => 'Informatika',
            'status_kaprodi' => 'Ditolak',
            'catatan_kaprodi' => 'Refleksi CPMK perlu dilengkapi.',
            'jumlah_revisi' => 0,
        ]);

        $this->actingAs($user);

        // Test Livewire component
        Livewire::test(EvaluasiCpmkManager::class, [
            'angkatan' => '2024',
            'kode_mk' => 'IF303',
        ])
            ->set('link_rps', 'https://drive.google.com/rps')
            ->set('lik_jurnal_pengajaran', 'https://drive.google.com/jurnal')
            ->set('link_presensi_kehadiran_mahasiswa', 'https://drive.google.com/presensi')
            ->set('link_bahan_ajar', 'https://drive.google.com/bahan')
            ->set('link_analisis_soal', 'https://drive.google.com/analisis')
            ->set('link_sampel_pekerjaan_mahasiswa', 'https://drive.google.com/sampel')
            ->set('link_nilai_panjang', 'https://drive.google.com/nilai')
            ->call('savePortofolio');

        // Status should STILL be Ditolak after saving draft
        $portofolio->refresh();
        $this->assertEquals('Ditolak', $portofolio->status_kaprodi);

        // Calling submitPortofolioRevision must change status to Sudah Direvisi and increment jumlah_revisi
        Livewire::test(EvaluasiCpmkManager::class, [
            'angkatan' => '2024',
            'kode_mk' => 'IF303',
        ])
            ->set('link_rps', 'https://drive.google.com/rps')
            ->set('lik_jurnal_pengajaran', 'https://drive.google.com/jurnal')
            ->set('link_presensi_kehadiran_mahasiswa', 'https://drive.google.com/presensi')
            ->set('link_bahan_ajar', 'https://drive.google.com/bahan')
            ->set('link_analisis_soal', 'https://drive.google.com/analisis')
            ->set('link_sampel_pekerjaan_mahasiswa', 'https://drive.google.com/sampel')
            ->set('link_nilai_panjang', 'https://drive.google.com/nilai')
            ->call('submitPortofolioRevision');

        $portofolio->refresh();
        $this->assertEquals('Sudah Direvisi', $portofolio->status_kaprodi);
        $this->assertEquals(1, $portofolio->jumlah_revisi);
    }

    private function createInformatikaUserWithCourse(string $kodeMk): User
    {
        $user = User::factory()->create();
        $user->profil()->create([
            'prodi' => 'Informatika',
            'fakultas' => 'Fakultas Sains dan Teknologi',
            'jabatan_struktural' => 'Dosen',
            'nidn' => '556677',
            'nik' => '556677',
        ]);

        MataKuliah::create([
            'kode_mk' => $kodeMk,
            'nama_mk' => 'Algoritma',
            'prodi' => 'Informatika',
            'sks' => 3,
            'smt' => 1,
        ]);

        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => $kodeMk,
            'tahun_akademik' => '2024/2025',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'is_koordinator' => true,
        ]);
        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => $kodeMk,
            'tahun_akademik' => '2025/2026',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'is_koordinator' => true,
        ]);
        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => $kodeMk,
            'tahun_akademik' => '2025/2026',
            'semester' => 'Genap',
            'kelas' => 'REG',
            'is_koordinator' => true,
        ]);
        foreach ([['2023/2024', 'REG'], ['2024/2025', 'A'], ['2024/2025', 'B']] as [$ta, $kls]) {
            MkPengampu::create([
                'user_id' => $user->id,
                'kode_mk' => $kodeMk,
                'tahun_akademik' => $ta,
                'semester' => 'Ganjil',
                'kelas' => $kls,
                'is_koordinator' => true,
            ]);
        }

        return $user;
    }

    public function test_download_and_history_use_the_requested_period(): void
    {
        $user = $this->createInformatikaUserWithCourse('IF301');

        $lama = Portofolio::create([
            'kode_mk' => 'IF301', 'angkatan' => '2024', 'tahun_akademik' => '2024/2025',
            'semester' => '1', 'kelas' => 'REG', 'prodi' => 'Informatika', 'status_kaprodi' => 'Ditolak',
        ]);
        $baru = Portofolio::create([
            'kode_mk' => 'IF301', 'angkatan' => '2024', 'tahun_akademik' => '2025/2026',
            'semester' => '1', 'kelas' => 'REG', 'prodi' => 'Informatika', 'status_kaprodi' => 'Disetujui',
        ]);

        foreach ([[$lama, 'Catatan periode lama'], [$baru, 'Catatan periode baru']] as [$portofolio, $catatan]) {
            DB::table('portofolio_verifikasis')->insert([
                'portofolio_id' => $portofolio->id, 'kode_mk' => 'IF301', 'angkatan' => '2024',
                'role' => 'kaprodi', 'status' => $portofolio->status_kaprodi, 'catatan' => $catatan,
                'revisi_ke' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->actingAs($user);

        $download = $this->get('/portofolio/download/IF301/2024?tahun_akademik=2024/2025&semester=1');
        $download->assertStatus(200);
        $this->assertSame($lama->id, $download->viewData('portofolio')->id);

        $download = $this->get('/portofolio/download/IF301/2024?tahun_akademik=2025/2026&semester=1');
        $this->assertSame($baru->id, $download->viewData('portofolio')->id);

        $this->get('/portofolio/download/IF301/2024?tahun_akademik=2023/2024&semester=1')->assertNotFound();
        $this->get('/portofolio/download/IF301/2024?tahun_akademik=2024/2025&semester=2')->assertNotFound();

        $this->getJson('/portofolio/history/IF301/2024?tahun_akademik=2024/2025&semester=1')
            ->assertJsonPath('portofolio.status_kaprodi', 'Ditolak')
            ->assertJsonCount(1, 'histories')
            ->assertJsonPath('histories.0.catatan', 'Catatan periode lama');

        $this->getJson('/portofolio/history/IF301/2024?tahun_akademik=2025/2026&semester=1')
            ->assertJsonPath('portofolio.status_kaprodi', 'Disetujui')
            ->assertJsonPath('histories.0.catatan', 'Catatan periode baru');

        $this->getJson('/portofolio/history/IF301/2024?tahun_akademik=2023/2024&semester=1')
            ->assertJsonPath('portofolio', null);
    }

    public function test_download_without_period_params_uses_metadata_from_latest_portofolio(): void
    {
        $user = $this->createInformatikaUserWithCourse('IF302');

        DB::table('penilaian_komponens')->insert([
            [
                'nim' => '2401', 'kode_mk' => 'IF302', 'prodi' => 'Informatika',
                'tahun_akademik' => '2024/2025', 'smt' => '1', 'dosen1' => 'Dr. Lama',
            ],
            [
                'nim' => '2402', 'kode_mk' => 'IF302', 'prodi' => 'Informatika',
                'tahun_akademik' => '2025/2026', 'smt' => '2', 'dosen1' => 'Dr. Baru',
            ],
        ]);

        Portofolio::create([
            'kode_mk' => 'IF302', 'angkatan' => '2024', 'tahun_akademik' => '2024/2025',
            'semester' => '1', 'kelas' => 'REG', 'prodi' => 'Informatika',
        ]);
        $baru = Portofolio::create([
            'kode_mk' => 'IF302', 'angkatan' => '2024', 'tahun_akademik' => '2025/2026',
            'semester' => '2', 'kelas' => 'REG', 'prodi' => 'Informatika',
        ]);

        $this->actingAs($user);

        $download = $this->get('/portofolio/download/IF302/2024');
        $download->assertStatus(200);
        $this->assertSame($baru->id, $download->viewData('portofolio')->id);
        $this->assertSame('2025/2026', $download->viewData('metadata')['tahun_akademik']);
        $this->assertSame('2', $download->viewData('metadata')['semester']);
        $this->assertSame('Dr. Baru', $download->viewData('metadata')['dosen_koordinator']);
    }

    public function test_portofolio_manager_paginates_result_rows_and_keeps_kelas(): void
    {
        $user = $this->createInformatikaUserWithCourse('IF401');

        $rows = [];
        for ($year = 2000; $year < 2018; $year++) {
            for ($mhs = 1; $mhs <= 3; $mhs++) {
                $rows[] = ['nim' => "N{$year}-{$mhs}", 'kode_mk' => 'IF401', 'prodi' => 'Informatika',
                    'tahun_akademik' => "{$year}/".($year + 1), 'smt' => '1', 'dosen1' => 'Dr. Info'];
            }
        }
        DB::table('penilaian_komponens')->insert($rows);

        foreach (['A', 'B'] as $kelas) {
            Portofolio::create([
                'kode_mk' => 'IF401', 'angkatan' => '2024', 'tahun_akademik' => '2017/2018',
                'semester' => '1', 'kelas' => $kelas, 'prodi' => 'Informatika',
            ]);
        }

        $this->actingAs($user);

        $component = Livewire::test(PortofolioManager::class);
        $page1 = $component->viewData('data_portofolio');

        $this->assertSame(19, $page1->total());
        $this->assertSame(2, $page1->lastPage());
        $this->assertCount(15, $page1->items());
        $this->assertSame(['A', 'B'], collect($page1->items())->pluck('kelas')->filter()->values()->all());

        $page2 = $component->call('setPage', 2)->viewData('data_portofolio');
        $this->assertSame(19, $page2->total());
        $this->assertSame(2, $page2->lastPage());
        $this->assertCount(4, $page2->items());
        $this->assertSame(2, $page2->currentPage());
    }

    public function test_history_includes_legacy_null_portofolio_id_rows_matching_scope(): void
    {
        $user = $this->createInformatikaUserWithCourse('IF305');

        $p2024 = Portofolio::create([
            'kode_mk' => 'IF305', 'angkatan' => '2024', 'tahun_akademik' => '2024/2025',
            'semester' => '1', 'kelas' => 'A', 'prodi' => 'Informatika',
        ]);
        $p2025 = Portofolio::create([
            'kode_mk' => 'IF305', 'angkatan' => '2024', 'tahun_akademik' => '2025/2026',
            'semester' => '1', 'kelas' => 'A', 'prodi' => 'Informatika',
        ]);

        DB::table('portofolio_verifikasis')->insert([
            [
                'portofolio_id' => $p2024->id, 'kode_mk' => 'IF305', 'angkatan' => '2024',
                'role' => 'kaprodi', 'status' => 'Disetujui', 'catatan' => 'Riwayat terikat 2024',
                'revisi_ke' => 0, 'created_at' => now()->subMinute(), 'updated_at' => now()->subMinute(),
            ],
            [
                'portofolio_id' => $p2025->id, 'kode_mk' => 'IF305', 'angkatan' => '2024',
                'role' => 'kaprodi', 'status' => 'Ditolak', 'catatan' => 'Riwayat terikat 2025',
                'revisi_ke' => 0, 'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'portofolio_id' => null, 'kode_mk' => 'IF305', 'angkatan' => '2024',
                'role' => 'kaprodi', 'status' => 'Ditolak', 'catatan' => 'Riwayat lama tanpa portofolio_id',
                'revisi_ke' => 0, 'created_at' => now()->subMinutes(2), 'updated_at' => now()->subMinutes(2),
            ],
            [
                'portofolio_id' => null, 'kode_mk' => 'IF999', 'angkatan' => '2024',
                'role' => 'kaprodi', 'status' => 'Ditolak', 'catatan' => 'Riwayat MK lain',
                'revisi_ke' => 0, 'created_at' => now()->subMinutes(3), 'updated_at' => now()->subMinutes(3),
            ],
            [
                'portofolio_id' => null, 'kode_mk' => 'IF305', 'angkatan' => '2023',
                'role' => 'kaprodi', 'status' => 'Ditolak', 'catatan' => 'Riwayat angkatan lain',
                'revisi_ke' => 0, 'created_at' => now()->subMinutes(4), 'updated_at' => now()->subMinutes(4),
            ],
        ]);

        $this->actingAs($user);

        $response = $this->getJson('/portofolio/history/IF305/2024?tahun_akademik=2024/2025&semester=1&kelas=A');
        $response->assertStatus(200)
            ->assertJsonCount(2, 'histories');

        $catatanList = collect($response->json('histories'))->pluck('catatan')->all();
        $this->assertSame(['Riwayat terikat 2024', 'Riwayat lama tanpa portofolio_id'], $catatanList);
    }

    public function test_history_legacy_null_portofolio_id_respects_kelas_column_when_present(): void
    {
        $user = $this->createInformatikaUserWithCourse('IF306');

        if (! Schema::hasColumn('portofolio_verifikasis', 'kelas')) {
            Schema::table('portofolio_verifikasis', function (Blueprint $table) {
                $table->string('kelas')->nullable();
            });
        }

        Portofolio::create([
            'kode_mk' => 'IF306', 'angkatan' => '2024', 'tahun_akademik' => '2024/2025',
            'semester' => '1', 'kelas' => 'A', 'prodi' => 'Informatika',
        ]);
        Portofolio::create([
            'kode_mk' => 'IF306', 'angkatan' => '2024', 'tahun_akademik' => '2024/2025',
            'semester' => '1', 'kelas' => 'B', 'prodi' => 'Informatika',
        ]);

        DB::table('portofolio_verifikasis')->insert([
            [
                'portofolio_id' => null, 'kode_mk' => 'IF306', 'angkatan' => '2024', 'kelas' => 'A',
                'role' => 'kaprodi', 'status' => 'Ditolak', 'catatan' => 'Legacy kelas A',
                'revisi_ke' => 0, 'created_at' => now()->subMinute(), 'updated_at' => now()->subMinute(),
            ],
            [
                'portofolio_id' => null, 'kode_mk' => 'IF306', 'angkatan' => '2024', 'kelas' => 'B',
                'role' => 'kaprodi', 'status' => 'Ditolak', 'catatan' => 'Legacy kelas B',
                'revisi_ke' => 0, 'created_at' => now()->subMinutes(2), 'updated_at' => now()->subMinutes(2),
            ],
            [
                'portofolio_id' => null, 'kode_mk' => 'IF306', 'angkatan' => '2024', 'kelas' => null,
                'role' => 'kaprodi', 'status' => 'Disetujui', 'catatan' => 'Legacy tanpa kelas',
                'revisi_ke' => 0, 'created_at' => now()->subMinutes(3), 'updated_at' => now()->subMinutes(3),
            ],
        ]);

        $this->actingAs($user);

        $resA = $this->getJson('/portofolio/history/IF306/2024?tahun_akademik=2024/2025&semester=1&kelas=A');
        $resA->assertStatus(200)->assertJsonCount(2, 'histories');
        $this->assertSame(['Legacy kelas A', 'Legacy tanpa kelas'], collect($resA->json('histories'))->pluck('catatan')->all());

        $resB = $this->getJson('/portofolio/history/IF306/2024?tahun_akademik=2024/2025&semester=1&kelas=B');
        $resB->assertStatus(200)->assertJsonCount(2, 'histories');
        $this->assertSame(['Legacy kelas B', 'Legacy tanpa kelas'], collect($resB->json('histories'))->pluck('catatan')->all());
    }

    public function test_history_uses_resolved_portofolio_kelas_and_restricts_null_kelas_legacy_rows(): void
    {
        $user = $this->createInformatikaUserWithCourse('IF307');

        if (! Schema::hasColumn('portofolio_verifikasis', 'kelas')) {
            Schema::table('portofolio_verifikasis', function (Blueprint $table) {
                $table->string('kelas')->nullable();
            });
        }

        Portofolio::create([
            'kode_mk' => 'IF307', 'angkatan' => '2024', 'tahun_akademik' => '2024/2025',
            'semester' => '1', 'kelas' => null, 'prodi' => 'Informatika',
        ]);

        DB::table('portofolio_verifikasis')->insert([
            [
                'portofolio_id' => null, 'kode_mk' => 'IF307', 'angkatan' => '2024', 'kelas' => 'A',
                'role' => 'kaprodi', 'status' => 'Ditolak', 'catatan' => 'Legacy kelas A',
                'revisi_ke' => 0, 'created_at' => now()->subMinute(), 'updated_at' => now()->subMinute(),
            ],
            [
                'portofolio_id' => null, 'kode_mk' => 'IF307', 'angkatan' => '2024', 'kelas' => 'B',
                'role' => 'kaprodi', 'status' => 'Ditolak', 'catatan' => 'Legacy kelas B',
                'revisi_ke' => 0, 'created_at' => now()->subMinutes(2), 'updated_at' => now()->subMinutes(2),
            ],
            [
                'portofolio_id' => null, 'kode_mk' => 'IF307', 'angkatan' => '2024', 'kelas' => null,
                'role' => 'kaprodi', 'status' => 'Disetujui', 'catatan' => 'Legacy tanpa kelas',
                'revisi_ke' => 0, 'created_at' => now()->subMinutes(3), 'updated_at' => now()->subMinutes(3),
            ],
        ]);

        $this->actingAs($user);

        // Portofolio memiliki kelas NULL dan request tanpa kelas -> hanya legacy kelas NULL (tidak membocorkan A/B)
        $resNoParam = $this->getJson('/portofolio/history/IF307/2024?tahun_akademik=2024/2025&semester=1');
        $resNoParam->assertStatus(200)->assertJsonCount(1, 'histories');
        $this->assertSame(['Legacy tanpa kelas'], collect($resNoParam->json('histories'))->pluck('catatan')->all());

        // Request mengirim kelas=A namun portofolio hasil resolve memiliki kelas NULL -> target kelas tetap dari portofolio (NULL)
        $resWithParam = $this->getJson('/portofolio/history/IF307/2024?tahun_akademik=2024/2025&semester=1&kelas=A');
        $resWithParam->assertStatus(200)->assertJsonCount(1, 'histories');
        $this->assertSame(['Legacy tanpa kelas'], collect($resWithParam->json('histories'))->pluck('catatan')->all());
    }

    public function test_download_with_null_portofolio_period_orders_metadata_deterministically(): void
    {
        $user = $this->createInformatikaUserWithCourse('IF308');

        // Sisipkan dalam urutan acak agar query tanpa orderBy tidak kebetulan memilih yang terbaru
        DB::table('penilaian_komponens')->insert([
            [
                'nim' => '2411', 'kode_mk' => 'IF308', 'prodi' => 'Informatika',
                'tahun_akademik' => '2023/2024', 'smt' => '1', 'dosen1' => 'Dr. Terlama',
            ],
            [
                'nim' => '2412', 'kode_mk' => 'IF308', 'prodi' => 'Informatika',
                'tahun_akademik' => '2025/2026', 'smt' => '1', 'dosen1' => 'Dr. Terbaru Awal',
            ],
            [
                'nim' => '2413', 'kode_mk' => 'IF308', 'prodi' => 'Informatika',
                'tahun_akademik' => '2024/2025', 'smt' => '2', 'dosen1' => 'Dr. Menengah',
            ],
            [
                'nim' => '2414', 'kode_mk' => 'IF308', 'prodi' => 'Informatika',
                'tahun_akademik' => '2025/2026', 'smt' => '2', 'dosen1' => 'Dr. Terbaru Akhir',
            ],
        ]);

        Portofolio::create([
            'kode_mk' => 'IF308',
            'angkatan' => '2024',
            'tahun_akademik' => '',
            'semester' => '',
            'prodi' => 'Informatika',
        ]);

        $this->actingAs($user);

        $download = $this->get('/portofolio/download/IF308/2024');
        $download->assertStatus(200);
        $this->assertSame('2025/2026', $download->viewData('metadata')['tahun_akademik']);
        $this->assertSame('2', $download->viewData('metadata')['semester']);
        $this->assertSame('Dr. Terbaru Akhir', $download->viewData('metadata')['dosen_koordinator']);
    }

    public function test_history_marks_legacy_null_portofolio_id_rows_with_legacy_flag(): void
    {
        $user = $this->createInformatikaUserWithCourse('IF309');

        $p2024 = Portofolio::create([
            'kode_mk' => 'IF309', 'angkatan' => '2024', 'tahun_akademik' => '2024/2025',
            'semester' => '1', 'kelas' => 'REG', 'prodi' => 'Informatika',
        ]);
        $p2025 = Portofolio::create([
            'kode_mk' => 'IF309', 'angkatan' => '2024', 'tahun_akademik' => '2025/2026',
            'semester' => '1', 'kelas' => 'REG', 'prodi' => 'Informatika',
        ]);

        DB::table('portofolio_verifikasis')->insert([
            [
                'portofolio_id' => $p2024->id, 'kode_mk' => 'IF309', 'angkatan' => '2024',
                'role' => 'kaprodi', 'status' => 'Disetujui', 'catatan' => 'Terikat 2024',
                'revisi_ke' => 0, 'created_at' => now()->subMinute(), 'updated_at' => now()->subMinute(),
            ],
            [
                'portofolio_id' => $p2025->id, 'kode_mk' => 'IF309', 'angkatan' => '2024',
                'role' => 'kaprodi', 'status' => 'Disetujui', 'catatan' => 'Terikat 2025',
                'revisi_ke' => 0, 'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'portofolio_id' => null, 'kode_mk' => 'IF309', 'angkatan' => '2024',
                'role' => 'kaprodi', 'status' => 'Ditolak', 'catatan' => 'Legacy lintas periode',
                'revisi_ke' => 0, 'created_at' => now()->subMinutes(2), 'updated_at' => now()->subMinutes(2),
            ],
        ]);

        $this->actingAs($user);

        $this->getJson('/portofolio/history/IF309/2024?tahun_akademik=2024/2025&semester=1')
            ->assertStatus(200)
            ->assertJsonCount(2, 'histories')
            ->assertJsonPath('histories.0.catatan', 'Terikat 2024')
            ->assertJsonPath('histories.0.legacy', false)
            ->assertJsonPath('histories.1.catatan', 'Legacy lintas periode')
            ->assertJsonPath('histories.1.legacy', true);

        $this->getJson('/portofolio/history/IF309/2024?tahun_akademik=2025/2026&semester=1')
            ->assertStatus(200)
            ->assertJsonCount(2, 'histories')
            ->assertJsonPath('histories.0.catatan', 'Terikat 2025')
            ->assertJsonPath('histories.0.legacy', false)
            ->assertJsonPath('histories.1.catatan', 'Legacy lintas periode')
            ->assertJsonPath('histories.1.legacy', true);
    }

    public function test_portofolio_uses_smt_consistently_when_semester_and_smt_columns_differ(): void
    {
        $user = $this->createInformatikaUserWithCourse('IF310');

        Mahasiswa::create([
            'nim' => '24310001',
            'nama' => 'Mahasiswa IF310',
            'angkatan' => '2024',
            'prodi' => 'Informatika',
            'kelas' => 'REG',
        ]);

        if (! Schema::hasColumn('penilaian_komponens', 'semester')) {
            Schema::table('penilaian_komponens', function (Blueprint $table) {
                $table->string('semester')->nullable();
            });
        }

        DB::table('penilaian_komponens')->insert([
            'nim' => '24310001',
            'kode_mk' => 'IF310',
            'prodi' => 'Informatika',
            'tahun_akademik' => '2025/2026',
            'smt' => 'Ganjil',
            'semester' => '3',
            'dosen1' => 'Dr. Konsisten',
        ]);

        $this->actingAs($user);

        // 1. Simpan portofolio via EvaluasiCpmkManager -> kunci semester harus mengikuti smt ('Ganjil'), bukan kolom semester ('3')
        Livewire::test(EvaluasiCpmkManager::class, [
            'angkatan' => '2024',
            'kode_mk' => 'IF310',
        ])
            ->assertSet('metadata.semester', 'Ganjil')
            ->set('link_rps', 'https://drive.google.com/file/d/if310-rps')
            ->call('savePortofolio')
            ->assertHasNoErrors();

        $saved = Portofolio::where('kode_mk', 'IF310')->firstOrFail();
        $this->assertSame('Ganjil', $saved->semester);
        $this->assertSame('2025/2026', $saved->tahun_akademik);
        $this->assertSame('REG', $saved->kelas);

        // 2. Ditemukan kembali oleh daftar Livewire PortofolioManager beserta link edit
        $manager = Livewire::test(PortofolioManager::class);
        $managerRow = collect($manager->viewData('data_portofolio')->items())->firstWhere('kode_mk', 'IF310');
        $this->assertNotNull($managerRow);
        $this->assertTrue($managerRow->hasPortofolio);
        $this->assertSame($saved->id, $managerRow->portofolio_id);
        $this->assertSame('Ganjil', $managerRow->semester);

        $managerEditUrl = route('penilaian.evaluasi_cpmk_hasil', [
            'kode_mk' => 'IF310',
            'angkatan' => '2024',
            'tahun_akademik' => '2025/2026',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
        ]);
        $manager->assertSee(e($managerEditUrl), false);

        // 3. Ditemukan kembali oleh daftar PortofolioController::index beserta link edit
        $indexResponse = $this->get('/penilaian-obe/portofolio');
        $indexResponse->assertStatus(200);
        $indexRow = collect($indexResponse->viewData('data_portofolio')->items())->firstWhere('kode_mk', 'IF310');
        $this->assertNotNull($indexRow);
        $this->assertTrue($indexRow->hasPortofolio);
        $this->assertSame('Ganjil', (string) $indexRow->semester);

        $indexEditUrl = route('penilaian.evaluasi_cpmk_hasil', [
            'angkatan' => '2024',
            'kode_mk' => 'IF310',
            'tahun_akademik' => '2025/2026',
            'semester' => 'Ganjil',
        ]);
        $indexResponse->assertSee(e($indexEditUrl), false);

        // 4. Membuka link edit (dengan query params dari daftar) memuat kembali data portofolio yang tersimpan
        Livewire::withQueryParams([
            'angkatan' => '2024',
            'kode_mk' => 'IF310',
            'tahun_akademik' => '2025/2026',
            'semester' => (string) $indexRow->semester,
            'kelas' => 'REG',
        ])->test(EvaluasiCpmkManager::class)
            ->assertSet('hasPortofolio', true)
            ->assertSet('metadata.semester', 'Ganjil')
            ->assertSet('link_rps', 'https://drive.google.com/file/d/if310-rps');

        // 5. Link unduh juga menemukan portofolio dan menampilkan metadata semester dari smt ('Ganjil')
        $download = $this->get(route('portofolio.download', [
            'kode_mk' => 'IF310',
            'angkatan' => '2024',
            'tahun_akademik' => '2025/2026',
            'semester' => (string) $indexRow->semester,
        ]));
        $download->assertStatus(200);
        $this->assertSame($saved->id, $download->viewData('portofolio')->id);
        $this->assertSame('Ganjil', $download->viewData('metadata')['semester']);
    }
}
