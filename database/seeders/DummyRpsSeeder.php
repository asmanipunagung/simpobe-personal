<?php

namespace Database\Seeders;

use App\Models\DosenProfil;
use App\Models\Kurikulum;
use App\Models\MataKuliah;
use App\Models\SubCpmk;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DummyRpsSeeder extends Seeder
{
    public function run(): void
    {
        $kurikulum = Kurikulum::firstOrCreate(
            ['nama_kurikulum' => 'Kurikulum OBE - S1 Informatika'],
            [
                'tahun' => 2023,
                'is_aktif' => true,
                'deskripsi' => 'Kurikulum Outcome-Based Education (OBE) untuk Program Studi S1 Informatika',
            ]
        );

        $dosen1 = User::updateOrCreate(
            ['email' => 'budi.santoso@simpobe.ac.id'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
            ]
        );
        $dosen1->forceFill([
            'role' => 'Kaprodi',
            'level' => 1,
        ])->save();

        DosenProfil::updateOrCreate(
            ['user_id' => $dosen1->id],
            [
                'nik' => '110101001',
                'nidn' => '0601018501',
                'gelar_depan' => 'Dr.',
                'gelar_belakang' => 'M.Kom.',
                'prodi' => 'S1 Informatika',
                'fakultas' => 'Sains dan Teknologi',
                'jabatan_fungsional' => 'Lektor Kepala',
                'jabatan_struktural' => 'Kaprodi',
            ]
        );

        $dosen2 = User::updateOrCreate(
            ['email' => 'andi.wijaya@simpobe.ac.id'],
            [
                'name' => 'Andi Wijaya',
                'password' => Hash::make('password'),
            ]
        );
        $dosen2->forceFill([
            'role' => 'dosen',
            'level' => 0,
        ])->save();

        DosenProfil::updateOrCreate(
            ['user_id' => $dosen2->id],
            [
                'nik' => '110101003',
                'nidn' => '0603039003',
                'gelar_belakang' => 'S.T., M.Kom.',
                'prodi' => 'S1 Informatika',
                'fakultas' => 'Sains dan Teknologi',
                'jabatan_fungsional' => 'Asisten Ahli',
            ]
        );

        MataKuliah::updateOrCreate(
            ['kode_mk' => 'IK2201'],
            [
                'kurikulum_id' => $kurikulum->id,
                'nama_mk' => 'Pemrograman berbasis Web',
                'sks' => 3,
                'smt' => 4,
                'sks_teori' => 2,
                'sks_praktik' => 1,
                'prodi' => 'S1 Informatika',
            ]
        );

        $topics = [
            1 => 'dasar web',
            2 => 'HTML/CSS',
            3 => 'Javascript',
            4 => 'Backend PHP',
        ];

        foreach ($topics as $i => $topic) {
            SubCpmk::updateOrCreate(
                [
                    'kurikulum_id' => $kurikulum->id,
                    'kode_sub_cpmk' => 'SUB-CPMK-'.$i,
                ],
                [
                    'uraian_sub_cpmk' => 'Mahasiswa mampu memahami konsep '.$topic,
                    'materi_pembelajaran' => 'Materi '.$topic,
                    'prodi' => 'S1 Informatika',
                ]
            );
        }

        $this->command->info('Dummy data S1 Informatika for IK2201 created successfully!');
    }
}
