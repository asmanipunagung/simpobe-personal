<?php

namespace Database\Seeders;

use App\Models\DosenProfil;
use App\Models\Fakultas;
use App\Models\Kurikulum;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DosenInformatikaSeeder extends Seeder
{
    /**
     * Seed single-prodi S1 Informatika metadata and dummy Informatika lecturers.
     */
    public function run(): void
    {
        $fakultas = Fakultas::firstOrCreate(
            ['kode_fakultas' => 'FST'],
            ['nama_fakultas' => 'Sains dan Teknologi']
        );

        $prodi = Prodi::updateOrCreate(
            ['kode_prodi' => 'INF-S1'],
            [
                'fakultas_id' => $fakultas->id,
                'nama_prodi' => 'S1 Informatika',
                'jenjang' => 'S1',
            ]
        );

        Prodi::where('id', '!=', $prodi->id)->delete();

        if (Schema::hasTable('visi_misi')) {
            DB::table('visi_misi')
                ->whereNotNull('fakultas_id')
                ->where('fakultas_id', '!=', $fakultas->id)
                ->delete();
        }

        Fakultas::where('id', '!=', $fakultas->id)->delete();

        $removedKurikulumIds = Kurikulum::where('nama_kurikulum', 'not like', '%Informatika%')
            ->pluck('id')
            ->all();

        $this->cleanupNonInformatikaKurikulumData($removedKurikulumIds);

        if (! empty($removedKurikulumIds)) {
            Kurikulum::whereIn('id', $removedKurikulumIds)->delete();
        }

        if (! Kurikulum::exists()) {
            Kurikulum::create([
                'nama_kurikulum' => 'Kurikulum OBE - S1 Informatika',
                'tahun' => 2023,
                'is_aktif' => true,
                'deskripsi' => 'Kurikulum Outcome-Based Education (OBE) untuk Program Studi S1 Informatika',
            ]);
        }

        $password = Hash::make('password');

        $dummyDosens = [
            [
                'name' => 'Budi Santoso',
                'email' => 'budi.santoso@simpobe.ac.id',
                'role' => 'Kaprodi',
                'level' => 1,
                'nik' => '110101001',
                'nidn' => '0601018501',
                'gelar_depan' => 'Dr.',
                'gelar_belakang' => 'M.Kom.',
                'jabatan_fungsional' => 'Lektor Kepala',
                'jabatan_struktural' => 'Kaprodi',
            ],
            [
                'name' => 'Siti Aminah',
                'email' => 'siti.aminah@simpobe.ac.id',
                'role' => 'Sekprodi',
                'level' => 0,
                'nik' => '110101002',
                'nidn' => '0602028802',
                'gelar_depan' => null,
                'gelar_belakang' => 'S.Kom., M.Cs.',
                'jabatan_fungsional' => 'Lektor',
                'jabatan_struktural' => 'Sekprodi',
            ],
            [
                'name' => 'Andi Wijaya',
                'email' => 'andi.wijaya@simpobe.ac.id',
                'role' => 'dosen',
                'level' => 0,
                'nik' => '110101003',
                'nidn' => '0603039003',
                'gelar_depan' => null,
                'gelar_belakang' => 'S.T., M.Kom.',
                'jabatan_fungsional' => 'Asisten Ahli',
                'jabatan_struktural' => null,
            ],
            [
                'name' => 'Dewi Lestari',
                'email' => 'dewi.lestari@simpobe.ac.id',
                'role' => 'dosen',
                'level' => 0,
                'nik' => '110101004',
                'nidn' => '0604049204',
                'gelar_depan' => null,
                'gelar_belakang' => 'S.Kom., M.T.',
                'jabatan_fungsional' => 'Lektor',
                'jabatan_struktural' => null,
            ],
            [
                'name' => 'Rizky Pratama',
                'email' => 'rizky.pratama@simpobe.ac.id',
                'role' => 'dosen',
                'level' => 0,
                'nik' => '110101005',
                'nidn' => '0605059405',
                'gelar_depan' => null,
                'gelar_belakang' => 'M.Kom.',
                'jabatan_fungsional' => 'Asisten Ahli',
                'jabatan_struktural' => null,
            ],
            [
                'name' => 'OBE Informatika',
                'email' => 'obe-informatika@simpobe.ac.id',
                'role' => 'Kaprodi',
                'level' => 1,
                'nik' => '110101006',
                'nidn' => '0606068606',
                'gelar_depan' => null,
                'gelar_belakang' => null,
                'jabatan_fungsional' => 'Lektor',
                'jabatan_struktural' => 'Admin OBE',
            ],
        ];

        $emails = array_column($dummyDosens, 'email');
        $createdUsers = [];

        foreach ($dummyDosens as $dosen) {
            $user = User::updateOrCreate(
                ['email' => $dosen['email']],
                [
                    'name' => $dosen['name'],
                    'password' => $password,
                ]
            );
            $user->forceFill([
                'email_verified_at' => $user->email_verified_at ?? now(),
                'role' => $dosen['role'],
                'level' => $dosen['level'],
            ])->save();

            DosenProfil::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nik' => $dosen['nik'],
                    'nidn' => $dosen['nidn'],
                    'gelar_depan' => $dosen['gelar_depan'],
                    'gelar_belakang' => $dosen['gelar_belakang'],
                    'prodi' => 'S1 Informatika',
                    'fakultas' => 'Sains dan Teknologi',
                    'jabatan_fungsional' => $dosen['jabatan_fungsional'],
                    'jabatan_struktural' => $dosen['jabatan_struktural'],
                ]
            );

            $createdUsers[] = $user;
        }

        $keepUserIds = collect($createdUsers)->pluck('id')->all();
        $primaryUserId = $createdUsers[0]->id;

        if (Schema::hasTable('rps')) {
            DB::table('rps')->whereNotIn('koordinator_id', $keepUserIds)->update([
                'koordinator_id' => $primaryUserId,
            ]);
            DB::table('rps')->whereNotIn('user_id', $keepUserIds)->update([
                'user_id' => $primaryUserId,
            ]);
        }

        if (Schema::hasTable('rps_details')) {
            DB::table('rps_details')->whereNotIn('pengampu_id', $keepUserIds)->update([
                'pengampu_id' => $primaryUserId,
            ]);
        }

        if (Schema::hasTable('rps_ujians')) {
            DB::table('rps_ujians')->whereNotNull('pembuat_id')->whereNotIn('pembuat_id', $keepUserIds)->update([
                'pembuat_id' => $primaryUserId,
            ]);
        }

        if (Schema::hasTable('rps_pengampu')) {
            DB::table('rps_pengampu')->whereNotIn('user_id', $keepUserIds)->delete();
        }

        if (Schema::hasTable('rps_review_logs')) {
            DB::table('rps_review_logs')->whereNotIn('user_id', $keepUserIds)->delete();
        }

        if (Schema::hasTable('user_access_logs')) {
            DB::table('user_access_logs')->whereNotIn('user_id', $keepUserIds)->delete();
        }

        if (Schema::hasTable('penilaian_komponens')) {
            DB::table('penilaian_komponens')->whereNotNull('user_id')->whereNotIn('user_id', $keepUserIds)->update([
                'user_id' => null,
            ]);
        }

        if (Schema::hasTable('dosen_profils')) {
            DB::table('dosen_profils')->whereNotIn('user_id', $keepUserIds)->delete();
        }

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->delete();
        }

        if (Schema::hasTable('password_reset_tokens')) {
            DB::table('password_reset_tokens')->delete();
        }

        User::whereNotIn('email', $emails)->delete();
    }

    /**
     * Remove OBE and academic data belonging to non-Informatika curriculums or prodis.
     *
     * @param  array<int, int|string>  $removedKurikulumIds
     */
    private function cleanupNonInformatikaKurikulumData(array $removedKurikulumIds): void
    {
        $obeTables = [
            'relasi_capaian',
            'metode_penilaian',
            'pemetaan_mk_cpl_cpmk',
            'cpl_bk_mk',
            'cpl_cpmk',
            'cpl_mk',
            'bk_mk',
            'cpl_bk',
            'cpl_pl',
            'organisasi_mk',
            'sub_cpmk',
            'cpmk',
            'bahan_kajian',
            'profil_lulusan',
            'cpl_prodi',
            'mata_kuliah',
        ];

        $allowedProdi = ['S1 Informatika', 'Informatika'];

        foreach ($obeTables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if (! empty($removedKurikulumIds) && Schema::hasColumn($table, 'kurikulum_id')) {
                DB::table($table)->whereIn('kurikulum_id', $removedKurikulumIds)->delete();
            }

            if (Schema::hasColumn($table, 'prodi')) {
                DB::table($table)
                    ->whereNotNull('prodi')
                    ->where('prodi', '!=', '')
                    ->whereNotIn('prodi', $allowedProdi)
                    ->delete();
            }
        }

        foreach (['mahasiswas', 'penilaian_komponens', 'portofolios'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'prodi')) {
                DB::table($table)
                    ->whereNotNull('prodi')
                    ->where('prodi', '!=', '')
                    ->whereNotIn('prodi', $allowedProdi)
                    ->delete();
            }
        }

        if (Schema::hasTable('portofolios') && Schema::hasTable('portofolio_details')) {
            $keepPortfolioIds = DB::table('portofolios')->pluck('id')->all();
            DB::table('portofolio_details')->whereNotIn('portofolio_id', $keepPortfolioIds)->delete();
            if (Schema::hasTable('portofolio_verifikasis')) {
                DB::table('portofolio_verifikasis')->whereNotIn('portofolio_id', $keepPortfolioIds)->delete();
            }
        }
    }
}
