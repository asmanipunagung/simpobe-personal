<?php

namespace Database\Seeders;

use App\Models\DosenProfil;
use App\Models\Fakultas;
use App\Models\Kurikulum;
use App\Models\Prodi;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\VisiMisi;
use App\Support\OwnerCredentials;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SiUndaPersonalSeeder extends Seeder
{
    public function run(): void
    {
        $fakultas = Fakultas::updateOrCreate(
            ['kode_fakultas' => 'FIKOM'],
            ['nama_fakultas' => 'Fakultas Ilmu Komputer']
        );

        $prodi = Prodi::updateOrCreate(
            ['kode_prodi' => '57201'],
            [
                'fakultas_id' => $fakultas->id,
                'nama_prodi' => 'S1 Sistem Informasi',
                'jenjang' => 'S1',
            ]
        );

        Prodi::where('id', '!=', $prodi->id)->delete();
        Fakultas::where('id', '!=', $fakultas->id)->delete();

        Kurikulum::updateOrCreate(
            ['nama_kurikulum' => 'Kurikulum OBE S1 Sistem Informasi UNDA'],
            [
                'tahun' => 2025,
                'is_aktif' => true,
                'deskripsi' => 'Kurikulum Outcome-Based Education Program Studi S1 Sistem Informasi, Fakultas Ilmu Komputer, Universitas Darwan Ali.',
            ]
        );

        $setting = SiteSetting::first() ?? new SiteSetting;
        $setting->fill([
            'name' => 'SimpOBE Personal — SI UNDA',
            'title' => 'SimpOBE Personal | Program Studi S1 Sistem Informasi UNDA',
            'logo' => 'logo-sisfo-navbar.png',
            'university_logo' => 'logo-unda-si.png',
            'favicon' => 'logo-unda-si.png',
            'description' => 'Ruang kerja OBE pribadi dosen pengampu Program Studi S1 Sistem Informasi, FIKOM Universitas Darwan Ali (berbasis Poekes/simpobe).',
            'meta_description' => 'Manajemen Kurikulum OBE, RPS, Evaluasi CPMK, dan Portofolio Mata Kuliah Prodi S1 Sistem Informasi UNDA.',
        ]);
        $setting->save();

        VisiMisi::updateOrCreate(
            ['tipe' => 'Universitas'],
            [
                'fakultas_id' => null,
                'visi' => 'Menjadi universitas unggul dan berdaya saing dalam pengembangan ilmu pengetahuan, teknologi, dan kewirausahaan berbasis kearifan lokal.',
                'misi' => "1. Menyelenggarakan pendidikan tinggi bermutu berbasis Outcome-Based Education (OBE).\n2. Melaksanakan penelitian dan inovasi yang relevan dengan kebutuhan masyarakat dan industri.\n3. Melaksanakan pengabdian kepada masyarakat secara berkelanjutan.",
            ]
        );

        VisiMisi::updateOrCreate(
            ['tipe' => 'Fakultas', 'fakultas_id' => $fakultas->id],
            [
                'visi' => 'Menjadi Fakultas Ilmu Komputer yang unggul dalam rekayasa sistem informasi, tata kelola TI, dan inovasi digital di Kalimantan Tengah.',
                'misi' => "1. Menyelenggarakan pendidikan komputasi dan sistem informasi yang adaptif terhadap perkembangan industri.\n2. Mengembangkan riset terapan di bidang sistem informasi, tata kelola TI, dan teknologi cerdas.\n3. Membangun kolaborasi strategis dengan dunia usaha dan industri.",
            ]
        );

        VisiMisi::updateOrCreate(
            ['tipe' => 'Prodi'],
            [
                'fakultas_id' => $fakultas->id,
                'visi' => 'Menjadi Program Studi S1 Sistem Informasi yang unggul dalam analisis data, media digital, dan manajemen proyek sistem informasi yang beretika dan kompeten.',
                'misi' => "1. Menyelenggarakan pembelajaran berbasis capaian (OBE) di bidang Sistem Informasi.\n2. Menghasilkan lulusan yang kompeten sebagai Associate Data Scientist, Digital Media Specialist, dan ICT Project/System Analyst.\n3. Mengintegrasikan hasil penelitian dan pengabdian ke dalam bahan ajar dan praktikum.",
            ]
        );

        if (! config('simpobe.personal_mode')) {
            return;
        }

        $ownerEmail = (string) config('simpobe.owner.email', 'agoeng@si-unda.local');
        $ownerName = (string) config('simpobe.owner.name', 'Agung Purwanto, M.Kom.');
        OwnerCredentials::assertConfigured();
        $ownerPassword = (string) config('simpobe.owner.password');
        $ownerNuptk = (string) config('simpobe.owner.nuptk');

        $owner = User::where('email', $ownerEmail)->first();
        if (! $owner) {
            $owner = new User([
                'name' => $ownerName,
                'email' => $ownerEmail,
                'password' => Hash::make($ownerPassword),
            ]);
            $owner->forceFill([
                'role' => 'kaprodi',
                'level' => 1,
                'email_verified_at' => now(),
            ])->save();
        } else {
            $owner->forceFill([
                'name' => $ownerName,
                'role' => 'kaprodi',
                'level' => 1,
                'email_verified_at' => $owner->email_verified_at ?? now(),
            ])->save();
        }

        DosenProfil::updateOrCreate(
            ['user_id' => $owner->id],
            [
                'nik' => $ownerNuptk,
                'nidn' => $ownerNuptk,
                'gelar_depan' => null,
                'gelar_belakang' => 'M.Kom.',
                'prodi' => $prodi->nama_prodi,
                'fakultas' => $fakultas->nama_fakultas,
                'jabatan_fungsional' => 'Lektor / Dosen Tetap',
                'jabatan_struktural' => 'Ketua Program Studi',
            ]
        );
    }
}
