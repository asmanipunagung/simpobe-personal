<?php

namespace Tests\Feature;

use App\Livewire\EvaluasiCpmkManager;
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
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class EvaluasiCpmkPortofolioTest extends TestCase
{
    use RefreshDatabase;

    private function attachPengampu(User $user, string $kodeMk, ?string $tahun = null, ?string $semester = null, ?string $kelas = null): void
    {
        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => $kodeMk,
            'tahun_akademik' => $tahun ?? '2026/2027',
            'semester' => $semester ?? 'Ganjil',
            'kelas' => $kelas ?? 'REG',
            'is_koordinator' => true,
        ]);
    }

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
                $table->string('dosen3')->nullable();
                $table->string('prodi')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('portofolio_details')) {
            Schema::create('portofolio_details', function ($table) {
                $table->id();
                $table->unsignedBigInteger('portofolio_id');
                $table->string('kode_cpmk');
                $table->string('prodi')->nullable();
                $table->text('refleksi_analisis')->nullable();
                $table->text('program_perbaikan')->nullable();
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

    public function test_evaluasi_cpmk_loads_list_cpmk_and_populates_cpmk_inputs_for_ap1101(): void
    {
        $user = User::factory()->create();
        $user->profil()->create([
            'prodi' => 'profesi apoteker',
            'fakultas' => 'Fakultas Kesehatan',
            'jabatan_struktural' => 'Dosen',
            'nidn' => '1234567890',
            'nik' => '987654321',
        ]);

        $fakultas = Fakultas::create([
            'nama_fakultas' => 'Kesehatan',
            'kode_fakultas' => 'FKES',
        ]);

        $prodi = Prodi::create([
            'fakultas_id' => $fakultas->id,
            'nama_prodi' => 'profesi apoteker',
            'kode_prodi' => 'APT',
            'jenjang' => 'Profesi',
        ]);

        $kurikulum = Kurikulum::create([
            'nama_kurikulum' => 'Kurikulum Apoteker 2024',
            'tahun' => 2024,
            'is_aktif' => true,
        ]);

        $mk = MataKuliah::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_mk' => 'AP1101',
            'nama_mk' => 'PKPA Rumah Sakit',
            'sks' => 4,
            'smt' => 1,
            'prodi' => 'profesi apoteker',
        ]);

        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'AP1101',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'A',
            'is_koordinator' => true,
        ]);

        $cpl1 = Cpl::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_cpl' => 'CPL01',
            'deskripsi_cpl' => 'Deskripsi CPL 01',
            'prodi' => 'profesi apoteker',
        ]);

        $cpl2 = Cpl::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_cpl' => 'CPL02',
            'deskripsi_cpl' => 'Deskripsi CPL 02',
            'prodi' => 'profesi apoteker',
        ]);

        $cpmk1 = Cpmk::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_cpmk' => 'CPMK01',
            'deskripsi_cpmk' => 'Mampu memahami manajemen obat',
            'prodi' => 'profesi apoteker',
        ]);

        $cpmk2 = Cpmk::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_cpmk' => 'CPMK02',
            'deskripsi_cpmk' => 'Mampu mengelola pelayanan farmasi klinik',
            'prodi' => 'profesi apoteker',
        ]);

        $subCpmk1 = SubCpmk::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_sub_cpmk' => 'Sub-CPMK01',
            'uraian_sub_cpmk' => 'Uraian Sub CPMK 01',
            'materi_pembelajaran' => 'Materi Sub CPMK 01',
            'prodi' => 'profesi apoteker',
        ]);

        $subCpmk2 = SubCpmk::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_sub_cpmk' => 'Sub-CPMK02',
            'uraian_sub_cpmk' => 'Uraian Sub CPMK 02',
            'materi_pembelajaran' => 'Materi Sub CPMK 02',
            'prodi' => 'profesi apoteker',
        ]);

        RelasiCapaian::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_mk' => 'AP1101',
            'kode_cpl' => 'CPL01',
            'kode_cpmk' => 'CPMK01',
            'kode_sub_cpmk' => 'Sub-CPMK01',
            'prodi' => '',
        ]);

        RelasiCapaian::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_mk' => 'AP1101',
            'kode_cpl' => 'CPL02',
            'kode_cpmk' => 'CPMK02',
            'kode_sub_cpmk' => 'Sub-CPMK02',
            'prodi' => 'profesi apoteker',
        ]);

        Mahasiswa::create([
            'nim' => '2401001',
            'nama' => 'Ahmad Apoteker',
            'angkatan' => '2024',
            'prodi' => 'profesi apoteker',
            'kelas' => 'A',
        ]);

        DB::table('penilaian_komponens')->insert([
            'nim' => '2401001',
            'kode_mk' => 'AP1101',
            'tahun_akademik' => '2026/2027',
            'smt' => 'Ganjil',
            'prodi' => 'profesi apoteker',
        ]);

        $this->actingAs($user);

        Livewire::test(EvaluasiCpmkManager::class, [
            'angkatan' => '2024',
            'kode_mk' => 'AP1101',
            'kelas' => 'A',
        ])
            ->assertSet('kode_mk', 'AP1101')
            ->assertSet('angkatan', '2024')
            ->assertCount('list_cpmk', 2)
            ->set('confirmingPortofolio', true)
            ->assertCount('list_cpmk', 2)
            ->assertSet('cpmk_inputs.CPMK01.refleksi', '')
            ->assertSet('cpmk_inputs.CPMK01.perbaikan', '')
            ->set('link_rps', 'drive.google.com/file/d/rps')
            ->set('lik_jurnal_pengajaran', 'drive.google.com/file/d/jurnal')
            ->set('link_presensi_kehadiran_mahasiswa', 'drive.google.com/file/d/presensi')
            ->set('link_bahan_ajar', 'drive.google.com/file/d/bahan')
            ->set('link_analisis_soal', 'drive.google.com/file/d/soal')
            ->set('link_sampel_pekerjaan_mahasiswa', 'drive.google.com/file/d/sampel')
            ->set('link_nilai_panjang', 'drive.google.com/file/d/nilai')
            ->set('cpmk_inputs.CPMK01.refleksi', 'Refleksi CPMK01 dengan format CKEditor')
            ->set('cpmk_inputs.CPMK01.perbaikan', 'Perbaikan CPMK01 dengan format CKEditor')
            ->set('cpmk_inputs.CPMK02.refleksi', 'Refleksi CPMK02 dengan format CKEditor')
            ->set('cpmk_inputs.CPMK02.perbaikan', 'Perbaikan CPMK02 dengan format CKEditor')
            ->call('savePortofolio')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('portofolios', [
            'kode_mk' => 'AP1101',
            'angkatan' => '2024',
            'kelas' => 'A',
        ]);

        $portofolio = Portofolio::where('kode_mk', 'AP1101')->first();
        $this->assertNotNull($portofolio);
        $this->assertDatabaseHas('portofolio_details', [
            'portofolio_id' => $portofolio->id,
            'kode_cpmk' => 'CPMK01',
            'refleksi_analisis' => 'Refleksi CPMK01 dengan format CKEditor',
            'program_perbaikan' => 'Perbaikan CPMK01 dengan format CKEditor',
        ]);
    }

    public function test_fill_dummy_portofolio_populates_contextual_drive_links_and_dynamic_reflections(): void
    {
        $user = User::factory()->create();
        $user->profil()->create([
            'prodi' => 'profesi apoteker',
            'fakultas' => 'Fakultas Kesehatan',
            'jabatan_struktural' => 'Dosen',
            'nidn' => '1234567890',
            'nik' => '987654321',
        ]);

        $fakultas = Fakultas::create([
            'nama_fakultas' => 'Kesehatan',
            'kode_fakultas' => 'FKES',
        ]);

        $prodi = Prodi::create([
            'fakultas_id' => $fakultas->id,
            'nama_prodi' => 'profesi apoteker',
            'kode_prodi' => 'APT',
            'jenjang' => 'Profesi',
        ]);

        $kurikulum = Kurikulum::create([
            'nama_kurikulum' => 'Kurikulum 2024',
            'tahun' => 2024,
            'is_aktif' => true,
        ]);

        MataKuliah::create([
            'kode_mk' => 'IK2105',
            'nama_mk' => 'Pemrograman Web',
            'kurikulum_id' => $kurikulum->id,
            'prodi' => 'profesi apoteker',
            'sks' => 3,
            'smt' => 2,
        ]);

        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'IK2105',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'is_koordinator' => true,
        ]);

        Cpl::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_cpl' => 'CPL01',
            'deskripsi_cpl' => 'Deskripsi CPL 01',
            'prodi' => 'profesi apoteker',
        ]);

        Cpmk::create(['kode_cpmk' => 'CPMK01', 'deskripsi_cpmk' => 'CPMK 1 Pemrograman Web', 'kurikulum_id' => $kurikulum->id, 'prodi' => 'profesi apoteker']);

        SubCpmk::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_sub_cpmk' => 'Sub-CPMK01',
            'uraian_sub_cpmk' => 'Uraian Sub CPMK 01',
            'materi_pembelajaran' => 'Materi Sub CPMK 01',
            'prodi' => 'profesi apoteker',
        ]);

        RelasiCapaian::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_mk' => 'IK2105',
            'kode_cpl' => 'CPL01',
            'kode_cpmk' => 'CPMK01',
            'kode_sub_cpmk' => 'Sub-CPMK01',
            'prodi' => 'profesi apoteker',
        ]);

        $this->actingAs($user);

        $test = Livewire::test(EvaluasiCpmkManager::class, [
            'angkatan' => '2024',
            'kode_mk' => 'IK2105',
        ])
            ->set('confirmingPortofolio', true)
            ->set('useDummyData', true)
            ->assertSet('link_rps', 'https://drive.google.com/file/d/1RPS-IK2105-2024-RPS-Kurikulum/view?usp=sharing')
            ->assertSet('link_presensi_kehadiran_mahasiswa', 'https://docs.google.com/spreadsheets/d/1PRS-IK2105-2024-Presensi-Kehadiran-Mahasiswa/edit?usp=sharing');

        $refleksi = $test->get('cpmk_inputs.CPMK01.refleksi');
        $this->assertStringContainsString('Partisipasi mahasiswa cenderung kurang aktif', $refleksi);
        $this->assertStringContainsString('Persiapan UTS kurang', $refleksi);

        $perbaikan = $test->get('cpmk_inputs.CPMK01.perbaikan');
        $this->assertStringContainsString('Mengubah Strategi Pembelajaran', $perbaikan);
        $this->assertStringContainsString('Penguatan Persiapan Ujian', $perbaikan);
    }

    public function test_fill_dummy_portofolio_evaluates_both_rerata_and_persentase_criteria(): void
    {
        $user = User::factory()->create();
        $user->profil()->create([
            'prodi' => 'profesi apoteker',
            'fakultas' => 'Fakultas Kesehatan',
            'jabatan_struktural' => 'Dosen',
            'nidn' => '1234567890',
            'nik' => '987654321',
        ]);

        $fakultas = Fakultas::create([
            'nama_fakultas' => 'Kesehatan',
            'kode_fakultas' => 'FKES',
        ]);

        $prodi = Prodi::create([
            'fakultas_id' => $fakultas->id,
            'nama_prodi' => 'profesi apoteker',
            'kode_prodi' => 'APT',
            'jenjang' => 'Profesi',
        ]);

        $kurikulum = Kurikulum::create([
            'nama_kurikulum' => 'Kurikulum 2024',
            'tahun' => 2024,
            'is_aktif' => true,
        ]);

        MataKuliah::create([
            'kode_mk' => 'IK2105',
            'nama_mk' => 'Pemrograman Web',
            'kurikulum_id' => $kurikulum->id,
            'prodi' => 'profesi apoteker',
            'sks' => 3,
            'smt' => 2,
        ]);

        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'IK2105',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'is_koordinator' => true,
        ]);

        Cpmk::create(['kode_cpmk' => 'CPMK01', 'deskripsi_cpmk' => 'CPMK 1 Pemrograman Web', 'kurikulum_id' => $kurikulum->id, 'prodi' => 'profesi apoteker']);

        SubCpmk::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_sub_cpmk' => 'Sub-CPMK01',
            'uraian_sub_cpmk' => 'Uraian Sub CPMK 01',
            'materi_pembelajaran' => 'Materi Sub CPMK 01',
            'prodi' => 'profesi apoteker',
        ]);

        MetodePenilaian::create([
            'kode_mk' => 'IK2105',
            'kode_cpmk' => 'CPMK01',
            'kode_sub_cpmk' => 'Sub-CPMK01',
            'prodi' => 'profesi apoteker',
            'uts' => 100,
        ]);

        Mahasiswa::create([
            'nim' => '2401002',
            'nama' => 'Budi Mhs',
            'angkatan' => '2024',
            'prodi' => 'profesi apoteker',
        ]);

        DB::table('penilaian_komponens')->insert([
            'nim' => '2401002',
            'kode_mk' => 'IK2105',
            'uts' => 65, // Rerata = 65 (< 70), Kat = Sedang (>= 60), Persentase = 100% (>= 60%)
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Cpl::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_cpl' => 'CPL01',
            'deskripsi_cpl' => 'Deskripsi CPL 01',
            'prodi' => 'profesi apoteker',
        ]);

        RelasiCapaian::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_mk' => 'IK2105',
            'kode_cpl' => 'CPL01',
            'kode_cpmk' => 'CPMK01',
            'kode_sub_cpmk' => 'Sub-CPMK01',
            'prodi' => 'profesi apoteker',
        ]);

        $this->actingAs($user);

        $test = Livewire::test(EvaluasiCpmkManager::class, [
            'angkatan' => '2024',
            'kode_mk' => 'IK2105',
        ])
            ->set('confirmingPortofolio', true)
            ->set('useDummyData', true);

        // Memastikan karena Rerata Nilai (65) < 70, maka status dianggap Belum Tercapai
        $refleksi = $test->get('cpmk_inputs.CPMK01.refleksi');
        $this->assertStringContainsString('Partisipasi mahasiswa cenderung kurang aktif', $refleksi);
        $this->assertStringContainsString('Persiapan UTS kurang', $refleksi);
    }

    public function test_auto_fill_data_can_be_used_during_edit_mode(): void
    {
        $user = User::factory()->create();
        $user->profil()->create([
            'prodi' => 'profesi apoteker',
            'fakultas' => 'Fakultas Kesehatan',
            'jabatan_struktural' => 'Dosen',
            'nidn' => '1234567890',
            'nik' => '987654321',
        ]);

        $fakultas = Fakultas::create([
            'nama_fakultas' => 'Kesehatan',
            'kode_fakultas' => 'FKES',
        ]);

        $prodi = Prodi::create([
            'fakultas_id' => $fakultas->id,
            'nama_prodi' => 'profesi apoteker',
            'kode_prodi' => 'APT',
            'jenjang' => 'Profesi',
        ]);

        $kurikulum = Kurikulum::create([
            'nama_kurikulum' => 'Kurikulum 2024',
            'tahun' => 2024,
            'is_aktif' => true,
        ]);

        MataKuliah::create([
            'kode_mk' => 'IK2105',
            'nama_mk' => 'Pemrograman Web',
            'kurikulum_id' => $kurikulum->id,
            'prodi' => 'profesi apoteker',
            'sks' => 3,
            'smt' => 2,
        ]);

        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'IK2105',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'is_koordinator' => true,
        ]);

        Mahasiswa::create([
            'nim' => '2401099',
            'nama' => 'Mhs Auto',
            'angkatan' => '2024',
            'prodi' => 'profesi apoteker',
            'kelas' => 'REG',
        ]);

        DB::table('penilaian_komponens')->insert([
            'nim' => '2401099',
            'kode_mk' => 'IK2105',
            'tahun_akademik' => '2026/2027',
            'smt' => 'Ganjil',
            'prodi' => 'profesi apoteker',
        ]);

        Portofolio::create([
            'kode_mk' => 'IK2105',
            'angkatan' => '2024',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'prodi' => 'profesi apoteker',
            'link_rps' => 'https://old-link.com/rps',
            'lik_jurnal_pengajaran' => 'https://old-link.com/jurnal',
            'link_presensi_kehadiran_mahasiswa' => 'https://old-link.com/presensi',
            'link_bahan_ajar' => 'https://old-link.com/bahan',
            'link_analisis_soal' => 'https://old-link.com/analisis',
            'link_sampel_pekerjaan_mahasiswa' => 'https://old-link.com/sampel',
            'link_nilai_panjang' => 'https://old-link.com/nilai',
        ]);

        $this->actingAs($user);

        Livewire::test(EvaluasiCpmkManager::class, [
            'angkatan' => '2024',
            'kode_mk' => 'IK2105',
        ])
            ->assertSet('hasPortofolio', true)
            ->assertSet('link_rps', 'https://old-link.com/rps')
            // Aktifkan auto fill saat edit
            ->set('useDummyData', true)
            ->assertSet('link_rps', 'https://drive.google.com/file/d/1RPS-IK2105-2024-RPS-Kurikulum/view?usp=sharing')
            // Matikan auto fill saat edit -> mengembalikan data asli
            ->set('useDummyData', false)
            ->assertSet('link_rps', 'https://old-link.com/rps');
    }

    public function test_can_save_portofolio_with_optional_document_links_left_empty(): void
    {
        $user = User::factory()->create(['role' => 'dosen']);
        $user->profil()->create([
            'prodi' => 'S1 Sistem Informasi',
            'fakultas' => 'Fakultas Ilmu Komputer',
            'jabatan_struktural' => 'Dosen',
            'nidn' => '0000000000000000',
            'nik' => '0000000000000000',
        ]);

        $kurikulum = Kurikulum::create([
            'nama_kurikulum' => 'Kurikulum OBE SI UNDA',
            'tahun' => '2026',
            'is_active' => true,
        ]);

        MataKuliah::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_mk' => 'SIPT4G17',
            'nama_mk' => 'Perencanaan Strategis dan Rekayasa Sistem',
            'sks' => 3,
            'smt' => 5,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'SIPT4G17',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => '5A',
            'is_koordinator' => true,
        ]);
        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'SIPT4G17',
            'tahun_akademik' => '2025/2026',
            'semester' => 'Ganjil',
            'kelas' => '5A',
            'is_koordinator' => true,
        ]);
        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'SIPT4G17',
            'tahun_akademik' => '2025/2026',
            'semester' => 'Genap',
            'kelas' => '5A',
            'is_koordinator' => true,
        ]);
        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'SIPT4G17',
            'tahun_akademik' => '2025/2026',
            'semester' => 'Ganjil',
            'kelas' => '5B',
            'is_koordinator' => true,
        ]);
        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'SIPT4G17',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => '5B',
            'is_koordinator' => true,
        ]);

        Cpmk::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_cpmk' => 'CPMK1-SIPT4G17',
            'deskripsi_cpmk' => 'Mampu menganalisis keselarasan bisnis-TI',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        SubCpmk::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_sub_cpmk' => 'Sub-CPMK1-CPMK1-SIPT4G17',
            'uraian_sub_cpmk' => 'Uraian',
            'materi_pembelajaran' => 'Materi',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        RelasiCapaian::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_mk' => 'SIPT4G17',
            'kode_cpl' => 'CPL07',
            'kode_cpmk' => 'CPMK1-SIPT4G17',
            'kode_sub_cpmk' => 'Sub-CPMK1-CPMK1-SIPT4G17',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        Mahasiswa::create([
            'nim' => '2457201002354',
            'nama' => 'Nasywa',
            'angkatan' => '2024',
            'prodi' => 'S1 Sistem Informasi',
            'kelas' => '5A',
        ]);

        DB::table('penilaian_komponens')->insert([
            'nim' => '2457201002354',
            'kode_mk' => 'SIPT4G17',
            'tahun_akademik' => '2026/2027',
            'smt' => 'Ganjil',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $this->actingAs($user);

        Livewire::test(EvaluasiCpmkManager::class, [
            'angkatan' => '2024',
            'kode_mk' => 'SIPT4G17',
            'kelas' => '5A',
        ])
            ->set('confirmingPortofolio', true)
            ->set('link_rps', '')
            ->set('lik_jurnal_pengajaran', '')
            ->set('link_presensi_kehadiran_mahasiswa', '')
            ->set('link_bahan_ajar', '')
            ->set('link_analisis_soal', '')
            ->set('link_sampel_pekerjaan_mahasiswa', '')
            ->set('link_nilai_panjang', '')
            ->set('cpmk_inputs.CPMK1-SIPT4G17.refleksi', 'Refleksi capaian CPMK1 kelas 5A sudah baik.')
            ->set('cpmk_inputs.CPMK1-SIPT4G17.perbaikan', 'Perkaya studi kasus arsitektur sistem di semester berikutnya.')
            ->call('savePortofolio')
            ->assertHasNoErrors();

        $portofolio = Portofolio::where('kode_mk', 'SIPT4G17')->firstOrFail();
        $this->assertNull($portofolio->link_analisis_soal);
        $this->assertNull($portofolio->link_nilai_panjang);
        $this->assertSame('5A', $portofolio->kelas);
    }

    private function savePortofolioFor(string $kelas, string $tahun, string $semester): void
    {
        DB::table('penilaian_komponens')->updateOrInsert([
            'nim' => '2457201002354',
            'kode_mk' => 'SIPT4G17',
            'tahun_akademik' => $tahun,
            'smt' => $semester,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        Livewire::test(EvaluasiCpmkManager::class, [
            'angkatan' => '2024',
            'kode_mk' => 'SIPT4G17',
            'kelas' => $kelas,
            'tahun_akademik' => $tahun,
            'semester' => $semester,
        ])
            ->set('confirmingPortofolio', true)
            ->set('link_rps', '')
            ->set('lik_jurnal_pengajaran', '')
            ->set('link_presensi_kehadiran_mahasiswa', '')
            ->set('link_bahan_ajar', '')
            ->set('link_analisis_soal', '')
            ->set('link_sampel_pekerjaan_mahasiswa', '')
            ->set('link_nilai_panjang', '')
            ->set('cpmk_inputs.CPMK1-SIPT4G17.refleksi', "Refleksi {$kelas} {$tahun} {$semester} sudah baik.")
            ->set('cpmk_inputs.CPMK1-SIPT4G17.perbaikan', "Perbaikan {$kelas} {$tahun} {$semester} dilanjutkan.")
            ->call('savePortofolio')
            ->assertHasNoErrors();
    }

    public function test_portofolio_for_different_kelas_semester_and_tahun_are_stored_as_separate_rows(): void
    {

        $user = User::factory()->create(['role' => 'dosen']);
        $user->profil()->create([
            'prodi' => 'S1 Sistem Informasi',
            'fakultas' => 'Fakultas Ilmu Komputer',
            'jabatan_struktural' => 'Dosen',
            'nidn' => '1146760661130213',
            'nik' => '1146760661130213',
        ]);

        $kurikulum = Kurikulum::create([
            'nama_kurikulum' => 'Kurikulum OBE SI UNDA',
            'tahun' => '2026',
            'is_active' => true,
        ]);

        MataKuliah::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_mk' => 'SIPT4G17',
            'nama_mk' => 'Perencanaan Strategis dan Rekayasa Sistem',
            'sks' => 3,
            'smt' => 5,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'SIPT4G17',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => '5A',
            'is_koordinator' => true,
        ]);
        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'SIPT4G17',
            'tahun_akademik' => '2025/2026',
            'semester' => 'Ganjil',
            'kelas' => '5A',
            'is_koordinator' => true,
        ]);
        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'SIPT4G17',
            'tahun_akademik' => '2025/2026',
            'semester' => 'Genap',
            'kelas' => '5A',
            'is_koordinator' => true,
        ]);
        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'SIPT4G17',
            'tahun_akademik' => '2025/2026',
            'semester' => 'Ganjil',
            'kelas' => '5B',
            'is_koordinator' => true,
        ]);
        MkPengampu::create([
            'user_id' => $user->id,
            'kode_mk' => 'SIPT4G17',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => '5B',
            'is_koordinator' => true,
        ]);

        Cpmk::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_cpmk' => 'CPMK1-SIPT4G17',
            'deskripsi_cpmk' => 'Mampu menganalisis keselarasan bisnis-TI',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        SubCpmk::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_sub_cpmk' => 'Sub-CPMK1-CPMK1-SIPT4G17',
            'uraian_sub_cpmk' => 'Uraian',
            'materi_pembelajaran' => 'Materi',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        RelasiCapaian::create([
            'kurikulum_id' => $kurikulum->id,
            'kode_mk' => 'SIPT4G17',
            'kode_cpl' => 'CPL07',
            'kode_cpmk' => 'CPMK1-SIPT4G17',
            'kode_sub_cpmk' => 'Sub-CPMK1-CPMK1-SIPT4G17',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        Mahasiswa::create([
            'nim' => '2457201002354',
            'nama' => 'Nasywa',
            'angkatan' => '2024',
            'prodi' => 'S1 Sistem Informasi',
            'kelas' => '5A',
        ]);

        $this->actingAs($user);

        $this->savePortofolioFor('5A', '2025/2026', 'Ganjil');
        $this->savePortofolioFor('5B', '2025/2026', 'Ganjil');
        $this->savePortofolioFor('5A', '2025/2026', 'Genap');
        $this->savePortofolioFor('5A', '2026/2027', 'Ganjil');

        $this->assertSame(4, Portofolio::where('kode_mk', 'SIPT4G17')->count());

        $this->savePortofolioFor('5A', '2025/2026', 'Ganjil');
        $this->assertSame(4, Portofolio::where('kode_mk', 'SIPT4G17')->count());

        $rows = Portofolio::where('kode_mk', 'SIPT4G17')
            ->get(['kelas', 'tahun_akademik', 'semester'])
            ->map(fn ($p) => "{$p->kelas}|{$p->tahun_akademik}|{$p->semester}")
            ->sort()->values()->all();
        $this->assertSame([
            '5A|2025/2026|Ganjil',
            '5A|2025/2026|Genap',
            '5A|2026/2027|Ganjil',
            '5B|2025/2026|Ganjil',
        ], $rows);
    }

    public function test_save_portofolio_is_rejected_without_valid_academic_period(): void
    {
        $user = User::factory()->create(['role' => 'dosen']);
        $user->profil()->create(['prodi' => 'S1 Sistem Informasi', 'nik' => '777001', 'nidn' => '777001', 'fakultas' => 'FST']);
        MataKuliah::create(['kode_mk' => 'SIX101', 'nama_mk' => 'X', 'prodi' => 'S1 Sistem Informasi', 'sks' => 2, 'smt' => 1]);

        $this->actingAs($user);

        Livewire::test(EvaluasiCpmkManager::class, ['angkatan' => '2024', 'kode_mk' => 'SIX101'])
            ->assertSet('metadata.tahun_akademik', '-')
            ->assertSet('metadata.semester', '-')
            ->set('link_rps', '')
            ->set('lik_jurnal_pengajaran', '')
            ->set('link_presensi_kehadiran_mahasiswa', '')
            ->set('link_bahan_ajar', '')
            ->set('link_analisis_soal', '')
            ->set('link_sampel_pekerjaan_mahasiswa', '')
            ->set('link_nilai_panjang', '')
            ->call('savePortofolio')
            ->assertHasErrors(['metadata']);

        $this->assertSame(0, Portofolio::count());
    }

    public function test_mount_uses_tahun_akademik_and_semester_query_params_without_fallback(): void
    {
        $user = User::factory()->create(['role' => 'dosen']);
        $user->profil()->create([
            'prodi' => 'S1 Sistem Informasi',
            'nik' => '777002',
            'nidn' => '777002',
            'fakultas' => 'FST',
        ]);

        MataKuliah::create([
            'kode_mk' => 'SIX202',
            'nama_mk' => 'Basis Data',
            'prodi' => 'S1 Sistem Informasi',
            'sks' => 3,
            'smt' => 2,
        ]);

        Mahasiswa::create([
            'nim' => '2457201999',
            'nama' => 'Rina',
            'angkatan' => '2024',
            'prodi' => 'S1 Sistem Informasi',
            'kelas' => 'REG',
        ]);

        if (! Schema::hasColumn('penilaian_komponens', 'dosen1')) {
            Schema::table('penilaian_komponens', function (Blueprint $table) {
                $table->string('dosen1')->nullable();
                $table->string('dosen2')->nullable();
            });
        }

        DB::table('penilaian_komponens')->insert([
            [
                'nim' => '2457201999',
                'kode_mk' => 'SIX202',
                'tahun_akademik' => '2024/2025',
                'smt' => 'Ganjil',
                'dosen1' => 'Dr. Periode Lama',
                'prodi' => 'S1 Sistem Informasi',
            ],
            [
                'nim' => '2457201999',
                'kode_mk' => 'SIX202',
                'tahun_akademik' => '2025/2026',
                'smt' => 'Genap',
                'dosen1' => 'Dr. Periode Baru',
                'prodi' => 'S1 Sistem Informasi',
            ],
        ]);

        Portofolio::create([
            'kode_mk' => 'SIX202',
            'angkatan' => '2024',
            'tahun_akademik' => '2024/2025',
            'semester' => 'Ganjil',
            'kelas' => 'REG',
            'prodi' => 'S1 Sistem Informasi',
            'link_rps' => 'https://example.com/rps-lama',
        ]);

        Portofolio::create([
            'kode_mk' => 'SIX202',
            'angkatan' => '2024',
            'tahun_akademik' => '2025/2026',
            'semester' => 'Genap',
            'kelas' => 'REG',
            'prodi' => 'S1 Sistem Informasi',
            'link_rps' => 'https://example.com/rps-baru',
        ]);

        $this->actingAs($user);

        // Query string periode lama memuat metadata & portofolio periode lama
        Livewire::withQueryParams([
            'angkatan' => '2024',
            'kode_mk' => 'SIX202',
            'tahun_akademik' => '2024/2025',
            'semester' => 'Ganjil',
        ])->test(EvaluasiCpmkManager::class)
            ->assertSet('metadata.tahun_akademik', '2024/2025')
            ->assertSet('metadata.semester', 'Ganjil')
            ->assertSet('metadata.dosen_koordinator', 'Dr. Periode Lama')
            ->assertSet('hasPortofolio', true)
            ->assertSet('link_rps', 'https://example.com/rps-lama');

        // Query string periode baru memuat metadata & portofolio periode baru
        Livewire::withQueryParams([
            'angkatan' => '2024',
            'kode_mk' => 'SIX202',
            'tahun_akademik' => '2025/2026',
            'semester' => 'Genap',
        ])->test(EvaluasiCpmkManager::class)
            ->assertSet('metadata.tahun_akademik', '2025/2026')
            ->assertSet('metadata.semester', 'Genap')
            ->assertSet('metadata.dosen_koordinator', 'Dr. Periode Baru')
            ->assertSet('hasPortofolio', true)
            ->assertSet('link_rps', 'https://example.com/rps-baru');

        // Query string periode yang tidak ada datanya tidak boleh fallback ke periode lain
        Livewire::withQueryParams([
            'angkatan' => '2024',
            'kode_mk' => 'SIX202',
            'tahun_akademik' => '2023/2024',
            'semester' => 'Ganjil',
        ])->test(EvaluasiCpmkManager::class)
            ->assertSet('metadata.tahun_akademik', '-')
            ->assertSet('metadata.semester', '-')
            ->assertSet('metadata.dosen_koordinator', '-')
            ->assertSet('hasPortofolio', false)
            ->assertSet('link_rps', null);

        // Parameter non-string tidak boleh fallback ke periode lain
        Livewire::withQueryParams([
            'angkatan' => '2024',
            'kode_mk' => 'SIX202',
            'tahun_akademik' => ['2024/2025'],
            'semester' => 'Ganjil',
        ])->test(EvaluasiCpmkManager::class)
            ->assertSet('metadata.tahun_akademik', '-')
            ->assertSet('metadata.semester', '-')
            ->assertSet('hasPortofolio', false);
    }

    public function test_locked_period_properties_reject_client_payload_mutations(): void
    {
        $user = User::factory()->create(['role' => 'dosen']);
        $user->profil()->create([
            'prodi' => 'S1 Sistem Informasi',
            'nik' => '777003',
            'nidn' => '777003',
            'fakultas' => 'FST',
        ]);

        MataKuliah::create([
            'kode_mk' => 'SIX203',
            'nama_mk' => 'Jaringan Komputer',
            'prodi' => 'S1 Sistem Informasi',
            'sks' => 3,
            'smt' => 3,
        ]);

        Mahasiswa::create([
            'nim' => '2457201888',
            'nama' => 'Sari',
            'angkatan' => '2024',
            'prodi' => 'S1 Sistem Informasi',
            'kelas' => 'REG',
        ]);

        DB::table('penilaian_komponens')->insert([
            'nim' => '2457201888',
            'kode_mk' => 'SIX203',
            'tahun_akademik' => '2024/2025',
            'smt' => 'Ganjil',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $this->actingAs($user);

        $cases = [
            ['tahun_akademik', ['2024/2025']],
            ['tahun_akademik', str_repeat('2', 25)],
            ['semester', ['Ganjil']],
            ['semester', str_repeat('G', 25)],
        ];

        foreach ($cases as [$property, $payload]) {
            $component = Livewire::withQueryParams([
                'angkatan' => '2024',
                'kode_mk' => 'SIX203',
                'tahun_akademik' => '2024/2025',
                'semester' => 'Ganjil',
            ])->test(EvaluasiCpmkManager::class);

            try {
                $component->set($property, $payload);
                $this->fail("Expected CannotUpdateLockedPropertyException for {$property}.");
            } catch (CannotUpdateLockedPropertyException $e) {
                $this->assertSame($property, $e->property);
            }
        }

        // Klien tidak dapat mereset hasInvalidPeriodParam dari true menjadi false
        $invalidComponent = Livewire::withQueryParams([
            'angkatan' => '2024',
            'kode_mk' => 'SIX203',
            'tahun_akademik' => ['2024/2025'],
            'semester' => 'Ganjil',
        ])->test(EvaluasiCpmkManager::class)
            ->assertSet('hasInvalidPeriodParam', true)
            ->assertSet('metadata.tahun_akademik', '-');

        try {
            $invalidComponent->set('hasInvalidPeriodParam', false);
            $this->fail('Expected CannotUpdateLockedPropertyException for hasInvalidPeriodParam.');
        } catch (CannotUpdateLockedPropertyException $e) {
            $this->assertSame('hasInvalidPeriodParam', $e->property);
        }
    }

    public function test_locked_metadata_and_kelas_reject_client_mutations_while_server_updates_work(): void
    {
        $user = User::factory()->create(['role' => 'dosen']);
        $user->profil()->create([
            'prodi' => 'S1 Sistem Informasi',
            'nik' => '777004',
            'nidn' => '777004',
            'fakultas' => 'FST',
        ]);

        MataKuliah::create([
            'kode_mk' => 'SIX204',
            'nama_mk' => 'Keamanan Informasi',
            'prodi' => 'S1 Sistem Informasi',
            'sks' => 3,
            'smt' => 5,
        ]);

        Mahasiswa::create([
            'nim' => '2457201889',
            'nama' => 'Budi',
            'angkatan' => '2024',
            'prodi' => 'S1 Sistem Informasi',
            'kelas' => 'A',
        ]);

        DB::table('penilaian_komponens')->insert([
            'nim' => '2457201889',
            'kode_mk' => 'SIX204',
            'tahun_akademik' => '2024/2025',
            'smt' => 'Ganjil',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $this->actingAs($user);

        $cases = [
            ['kelas', 'B', 'kelas'],
            ['metadata', ['tahun_akademik' => '2099/2100', 'semester' => 'Genap'], 'metadata'],
            ['metadata.tahun_akademik', '2099/2100', 'metadata'],
            ['metadata.semester', 'Genap', 'metadata'],
        ];

        foreach ($cases as [$property, $payload, $expectedLockedProperty]) {
            $component = Livewire::withQueryParams([
                'angkatan' => '2024',
                'kode_mk' => 'SIX204',
                'kelas' => 'A',
                'tahun_akademik' => '2024/2025',
                'semester' => 'Ganjil',
            ])->test(EvaluasiCpmkManager::class)
                ->assertSet('kelas', 'A')
                ->assertSet('metadata.tahun_akademik', '2024/2025')
                ->assertSet('metadata.semester', 'Ganjil');

            try {
                $component->set($property, $payload);
                $this->fail("Expected CannotUpdateLockedPropertyException for {$property}.");
            } catch (CannotUpdateLockedPropertyException $e) {
                $this->assertSame($expectedLockedProperty, $e->property);
            }
        }

        // Komponen tetap dapat mengubah $metadata di sisi server saat loadData() dipanggil
        $serverComponent = Livewire::withQueryParams([
            'angkatan' => '2024',
            'kode_mk' => 'SIX204',
            'kelas' => 'A',
        ])->test(EvaluasiCpmkManager::class)
            ->assertSet('kelas', 'A')
            ->assertSet('metadata.tahun_akademik', '2024/2025')
            ->assertSet('metadata.semester', 'Ganjil');

        DB::table('penilaian_komponens')->insert([
            'nim' => '2457201889',
            'kode_mk' => 'SIX204',
            'tahun_akademik' => '2025/2026',
            'smt' => 'Genap',
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $serverComponent->call('loadData')
            ->assertSet('metadata.tahun_akademik', '2025/2026')
            ->assertSet('metadata.semester', 'Genap');
    }
}
