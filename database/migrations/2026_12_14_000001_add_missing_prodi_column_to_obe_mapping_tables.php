<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables where upstream Livewire managers / models filter by `prodi`,
     * matching `simpobe.sql`, but whose original Laravel migrations omitted `prodi`.
     *
     * @var array<int, string>
     */
    private array $tables = [
        'cpl_pl',
        'cpl_bk',
        'bk_mk',
        'cpl_mk',
        'cpl_bk_mk',
        'cpl_cpmk',
        'organisasi_mk',
        'pemetaan_mk_cpl_cpmk',
        'portofolios',
        'portofolio_details',
    ];

    public function up(): void
    {
        $defaultProdi = null;
        if (Schema::hasTable('prodis') && Schema::hasColumn('prodis', 'nama_prodi')) {
            $defaultProdi = DB::table('prodis')->value('nama_prodi');
        }
        if (! $defaultProdi && Schema::hasTable('mata_kuliah') && Schema::hasColumn('mata_kuliah', 'prodi')) {
            $defaultProdi = DB::table('mata_kuliah')->whereNotNull('prodi')->value('prodi');
        }

        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            if (! Schema::hasColumn($tableName, 'prodi')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->string('prodi', 100)->nullable()->index();
                });
            }

            if ($defaultProdi) {
                DB::table($tableName)
                    ->whereNull('prodi')
                    ->update(['prodi' => $defaultProdi]);
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'prodi')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('prodi');
                });
            }
        }
    }
};
