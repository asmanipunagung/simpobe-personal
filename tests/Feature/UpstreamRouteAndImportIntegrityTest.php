<?php

namespace Tests\Feature;

use App\Imports\NilaiImport;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UpstreamRouteAndImportIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_registered_application_routes_point_to_existing_controllers_and_methods(): void
    {
        $broken = [];

        foreach (Route::getRoutes() as $route) {
            $action = $route->getAction();
            $uses = $action['uses'] ?? null;

            if (! is_string($uses) || ! str_contains($uses, '@')) {
                continue;
            }

            [$class, $method] = explode('@', $uses, 2);

            if (! class_exists($class)) {
                $broken[] = "{$route->uri()} -> missing class {$class}";

                continue;
            }

            if (! method_exists($class, $method)) {
                $broken[] = "{$route->uri()} -> missing method {$class}@{$method}";
            }
        }

        $this->assertSame([], $broken, 'Found broken route definitions: '.implode('; ', $broken));
    }

    public function test_route_list_command_runs_cleanly(): void
    {
        $exitCode = Artisan::call('route:list', ['--except-vendor' => true]);

        $this->assertSame(0, $exitCode);
    }

    public function test_nilai_import_works_without_maatwebsite_excel_dependency(): void
    {
        $mahasiswa = Mahasiswa::create([
            'nim' => '2357201001',
            'nama' => 'Budi Santoso',
            'prodi' => 'S1 Sistem Informasi',
            'angkatan' => '2023',
        ]);

        MataKuliah::create([
            'kode_mk' => 'SIPT4G16',
            'nama_mk' => 'Audit Sistem Informasi',
            'sks' => 3,
            'smt' => 5,
            'prodi' => 'S1 Sistem Informasi',
        ]);

        $krs = Krs::create([
            'mahasiswa_id' => $mahasiswa->id,
            'kode_mk' => 'SIPT4G16',
            'semester' => 'Ganjil',
            'tahun_akademik' => '2026/2027',
        ]);

        $importer = new NilaiImport;
        $importer->model([
            'nim' => '2357201001.0',
            'kode_mk' => 'SIPT4G16',
            'nilai' => '87,5',
        ]);

        $krs->refresh();

        $this->assertSame(87.5, (float) $krs->nilai_angka);
        $this->assertSame('A', $krs->nilai_huruf);
    }

    public function test_simpobe_personal_mode_config_is_boolean(): void
    {
        $this->assertIsBool(config('simpobe.personal_mode'));
    }
}
