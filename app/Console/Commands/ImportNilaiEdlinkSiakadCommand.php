<?php

namespace App\Console\Commands;

use App\Services\EdlinkSiakadImportService;
use Illuminate\Console\Command;
use Throwable;

class ImportNilaiEdlinkSiakadCommand extends Command
{
    protected $signature = 'obe:import-nilai
        {file : Path berkas XLSX atau CSV hasil ekspor SIAKAD/Edlink}
        {--mk= : Kode Mata Kuliah (mis. SIPT4G16)}
        {--ta=2026/2027 : Tahun Akademik (mis. 2026/2027)}
        {--smt=Ganjil : Semester (Ganjil/Genap)}
        {--kelas=AUTO : Kelas paralel (mis. 5A, 5C, atau AUTO untuk baca otomatis dari nama sheet)}';

    protected $description = 'Impor daftar mahasiswa, KRS, dan nilai komponen dari Excel/CSV SIAKAD atau Edlink via OpenSpout';

    public function handle(EdlinkSiakadImportService $importer): int
    {
        $file = (string) $this->argument('file');
        $kodeMk = trim((string) ($this->option('mk') ?? ''));

        if ($kodeMk === '') {
            $this->error('Opsi --mk wajib diisi (contoh: --mk=SIPT4G16).');

            return self::FAILURE;
        }

        try {
            $summary = $importer->importFromFile(
                $file,
                $kodeMk,
                (string) $this->option('ta'),
                (string) $this->option('smt'),
                (string) $this->option('kelas')
            );
        } catch (Throwable $e) {
            $this->error('Gagal mengimpor nilai: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Impor nilai {$kodeMk} (kelas {$summary['kelas']}) selesai:");
        $this->table(
            ['Metrik', 'Nilai'],
            [
                ['Baris Diproses', $summary['processed']],
                ['Baris Dilewati', $summary['skipped']],
                ['Mahasiswa Baru Ditambahkan', $summary['mahasiswa_created']],
            ]
        );

        return self::SUCCESS;
    }
}
