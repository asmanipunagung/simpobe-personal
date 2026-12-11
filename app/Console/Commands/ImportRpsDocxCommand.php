<?php

namespace App\Console\Commands;

use App\Services\RpsDocxImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportRpsDocxCommand extends Command
{
    protected $signature = 'obe:import-rps-docx
        {file : Path berkas RPS (.docx) standar SI UNDA}
        {--mk= : Override Kode MK (opsional, otomatis dibaca dari tabel DOCX)}
        {--ta=2026/2027 : Tahun ajaran target (mis. 2026/2027)}';

    protected $description = 'Impor berkas RPS (.docx) ke tabel RPS + RpsDetail sekaligus menyimpan lampiran .docx asli';

    public function handle(RpsDocxImporter $importer): int
    {
        $file = (string) $this->argument('file');
        $mkOption = trim((string) ($this->option('mk') ?? ''));
        $tahunAjaran = trim((string) ($this->option('ta') ?? '2026/2027')) ?: '2026/2027';

        try {
            $rps = $importer->importFromFile(
                $file,
                $mkOption !== '' ? $mkOption : null,
                $tahunAjaran
            );
        } catch (Throwable $e) {
            $this->error('Gagal mengimpor RPS DOCX: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("RPS {$rps->kode_mk} ({$rps->tahun_ajaran}) berhasil diimpor dari DOCX:");
        $this->table(
            ['Atribut', 'Nilai'],
            [
                ['RPS ID', $rps->id],
                ['Kode MK', $rps->kode_mk],
                ['Jumlah Pertemuan', $rps->details()->count()],
                ['Total Bobot (%)', $rps->details()->sum('bobot').'%'],
                ['Jumlah Pustaka', count($rps->pustaka ?? [])],
                ['Lampiran DOCX Asli', $rps->docx_original_name ?? '-'],
            ]
        );

        return self::SUCCESS;
    }
}
