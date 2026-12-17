<?php

namespace App\Console\Commands;

use App\Services\MkPengampuImportService;
use Illuminate\Console\Command;

class ImportMkPengampuCommand extends Command
{
    protected $signature = 'obe:import-mk-pengampu
        {--dry-run : Simulasikan impor pemetaan dosen pengampu tanpa menulis ke database}';

    protected $description = 'Impor satu kali relasi mk_pengampu dari kolom dosen1..3 penilaian_komponens dengan pencocokan nama ternormalisasi dan NUPTK';

    public function handle(MkPengampuImportService $importer): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $report = $importer->import($dryRun);

        $modeLabel = $dryRun ? 'DRY-RUN (tanpa perubahan database)' : 'LIVE';
        $this->info("Impor mk_pengampu selesai [{$modeLabel}]:");

        $this->table(
            ['Metrik', 'Jumlah'],
            [
                ['Dipetakan', $report['mapped']],
                [$dryRun ? 'Akan Ditambahkan' : 'Baru Ditambahkan', $report['created']],
                [$dryRun ? 'Akan Diperbarui (Koordinator)' : 'Diperbarui (Koordinator)', $report['updated']],
                ['Sudah Ada (Tidak Berubah)', $report['unchanged']],
                ['Tidak Cocok', $report['unmatched_count']],
                ['Ambigu', $report['ambiguous_count']],
            ]
        );

        if ($report['unmatched_names'] !== []) {
            $this->warn('Daftar nama dosen tidak cocok (dibiarkan):');
            foreach ($report['unmatched_names'] as $name) {
                $this->line(" - {$name}");
            }
        }

        if ($report['ambiguous_names'] !== []) {
            $this->warn('Daftar nama dosen ambigu (dibiarkan):');
            foreach ($report['ambiguous_names'] as $item) {
                $candidates = implode('; ', $item['candidates']);
                $this->line(" - {$item['name']} [kandidat: {$candidates}]");
            }
        }

        return self::SUCCESS;
    }
}
