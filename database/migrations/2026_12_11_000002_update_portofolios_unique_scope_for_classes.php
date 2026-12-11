<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('portofolios')) {
            return;
        }

        Schema::table('portofolios', function (Blueprint $table): void {
            if (! Schema::hasColumn('portofolios', 'tahun_akademik')) {
                $table->string('tahun_akademik', 15)->default('2026/2027')->after('angkatan');
            }
            if (! Schema::hasColumn('portofolios', 'semester')) {
                $table->string('semester', 20)->default('Ganjil')->after('tahun_akademik');
            }
            if (! Schema::hasColumn('portofolios', 'kelas')) {
                $table->string('kelas', 20)->default('REG')->after('semester');
            }
        });

        DB::table('portofolios')
            ->whereNull('kelas')
            ->orWhere('kelas', '')
            ->update(['kelas' => 'REG']);

        Schema::table('portofolios', function (Blueprint $table): void {
            try {
                $table->dropUnique('portofolios_kode_mk_angkatan_unique');
            } catch (Throwable) {
                try {
                    $table->dropUnique(['kode_mk', 'angkatan']);
                } catch (Throwable) {
                }
            }

            $table->unique(
                ['kode_mk', 'angkatan', 'tahun_akademik', 'semester', 'kelas'],
                'portofolios_scope_unique'
            );
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('portofolios')) {
            return;
        }

        Schema::table('portofolios', function (Blueprint $table): void {
            try {
                $table->dropUnique('portofolios_scope_unique');
            } catch (Throwable) {
            }

            $table->unique(['kode_mk', 'angkatan'], 'portofolios_kode_mk_angkatan_unique');

            $drop = array_values(array_filter(
                ['tahun_akademik', 'semester'],
                fn (string $col): bool => Schema::hasColumn('portofolios', $col)
            ));
            if (! empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
