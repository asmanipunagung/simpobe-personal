<?php

namespace App\Console\Commands;

use App\Models\Kurikulum;
use App\Services\KurikulumHtmlImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportSiUndaKurikulumCommand extends Command
{
    protected $signature = 'obe:import-si-unda
        {file : Path berkas HTML Kurikulum-OBE-SI-Step1-6_v3.html}
        {--mk= : Daftar kode MK dipisah koma (kosongkan untuk impor seluruh MK Prodi)}
        {--kurikulum= : ID kurikulum target (default kurikulum aktif)}';

    protected $description = 'Impor PL, CPL verbatim, BK, MK, CPMK, dan Sub-CPMK Prodi S1 Sistem Informasi UNDA dari berkas HTML kurikulum OBE';

    public function handle(KurikulumHtmlImporter $importer): int
    {
        $file = (string) $this->argument('file');
        $mkOption = (string) ($this->option('mk') ?? '');
        $onlyKodeMk = $mkOption !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $mkOption))))
            : [];

        $kurikulum = null;
        if ($this->option('kurikulum')) {
            $kurikulum = Kurikulum::find((int) $this->option('kurikulum'));
            if (! $kurikulum) {
                $this->error('Kurikulum dengan ID tersebut tidak ditemukan.');

                return self::FAILURE;
            }
        }

        try {
            $summary = $importer->importFromFile($file, $kurikulum, $onlyKodeMk);
        } catch (Throwable $e) {
            $this->error('Gagal mengimpor kurikulum: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Impor kurikulum OBE SI UNDA selesai:');
        $this->table(
            ['Entitas', 'Jumlah Diproses'],
            collect($summary)->map(fn (int $count, string $key): array => [strtoupper($key), $count])->all()
        );

        return self::SUCCESS;
    }
}
