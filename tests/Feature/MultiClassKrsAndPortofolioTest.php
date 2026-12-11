<?php

namespace Tests\Feature;

use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\PenilaianKomponen;
use App\Models\Portofolio;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MultiClassKrsAndPortofolioTest extends TestCase
{
    use RefreshDatabase;

    public function test_personal_obe_tables_have_kelas_and_kategori_columns(): void
    {
        $this->assertTrue(Schema::hasColumn('mata_kuliah', 'kategori_pembelajaran'));
        $this->assertTrue(Schema::hasColumn('mata_kuliah', 'is_ampu_personal'));
        $this->assertTrue(Schema::hasColumn('krs', 'kelas'));
        $this->assertTrue(Schema::hasColumn('penilaian_komponens', 'kelas'));
        $this->assertTrue(Schema::hasColumn('portofolios', 'tahun_akademik'));
        $this->assertTrue(Schema::hasColumn('portofolios', 'semester'));
        $this->assertTrue(Schema::hasColumn('portofolios', 'kelas'));
    }

    public function test_parallel_classes_5a_and_5c_are_isolated_across_krs_nilai_and_portofolio(): void
    {
        MataKuliah::create([
            'kode_mk' => 'SIPT4G16',
            'nama_mk' => 'Audit Sistem Informasi',
            'sks' => 3,
            'smt' => 5,
            'prodi' => 'S1 Sistem Informasi',
            'kategori_pembelajaran' => 'reguler',
            'is_ampu_personal' => true,
        ]);

        $mhs5a = Mahasiswa::create([
            'nim' => '2457201001',
            'nama' => 'Andi Pratama',
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => '2024',
        ]);

        $mhs5c = Mahasiswa::create([
            'nim' => '2457201051',
            'nama' => 'Siti Rahma',
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => '2024',
        ]);

        Krs::create([
            'mahasiswa_id' => $mhs5a->id,
            'kode_mk' => 'SIPT4G16',
            'semester' => 'Ganjil',
            'tahun_akademik' => '2026/2027',
            'kelas' => '5A',
        ]);

        Krs::create([
            'mahasiswa_id' => $mhs5c->id,
            'kode_mk' => 'SIPT4G16',
            'semester' => 'Ganjil',
            'tahun_akademik' => '2026/2027',
            'kelas' => '5C',
        ]);

        PenilaianKomponen::create([
            'nim' => '2457201001',
            'kode_mk' => 'SIPT4G16',
            'smt' => 'Ganjil',
            'tahun_akademik' => '2026/2027',
            'kelas' => '5A',
            'nilai_akhir' => 86.0,
            'nilai_huruf' => 'A',
        ]);

        PenilaianKomponen::create([
            'nim' => '2457201051',
            'kode_mk' => 'SIPT4G16',
            'smt' => 'Ganjil',
            'tahun_akademik' => '2026/2027',
            'kelas' => '5C',
            'nilai_akhir' => 78.5,
            'nilai_huruf' => 'B',
        ]);

        $p5a = Portofolio::create([
            'kode_mk' => 'SIPT4G16',
            'angkatan' => '2024',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => '5A',
        ]);

        $p5c = Portofolio::create([
            'kode_mk' => 'SIPT4G16',
            'angkatan' => '2024',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => '5C',
        ]);

        $this->assertNotSame($p5a->id, $p5c->id);
        $this->assertSame(1, Krs::forClass('SIPT4G16', '2026/2027', 'Ganjil', '5A')->count());
        $this->assertSame(1, Krs::forClass('SIPT4G16', '2026/2027', 'Ganjil', '5C')->count());
        $this->assertSame(1, PenilaianKomponen::forClass('SIPT4G16', '2026/2027', 'Ganjil', '5A')->count());
        $this->assertSame(1, PenilaianKomponen::forClass('SIPT4G16', '2026/2027', 'Ganjil', '5C')->count());

        // Verifikasi 5A tidak mengubah status 5C
        config(['simpobe.personal_mode' => true]);
        $owner = User::factory()->create(['level' => 1, 'role' => 'kaprodi']);

        $this->actingAs($owner)->postJson(route('portofolio.verify'), [
            'kode_mk' => 'SIPT4G16',
            'angkatan' => '2024',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => '5A',
            'role' => 'kaprodi',
            'status' => 'Disetujui',
        ])->assertStatus(200);

        $p5a->refresh();
        $p5c->refresh();
        $this->assertSame('Disetujui', $p5a->status_kaprodi);
        $this->assertNotSame('Disetujui', $p5c->status_kaprodi);

        // Duplikat tepat (kode_mk, angkatan, tahun_akademik, semester, kelas) tetap ditolak
        $this->expectException(QueryException::class);
        Portofolio::create([
            'kode_mk' => 'SIPT4G16',
            'angkatan' => '2024',
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'kelas' => '5A',
        ]);
    }
}
