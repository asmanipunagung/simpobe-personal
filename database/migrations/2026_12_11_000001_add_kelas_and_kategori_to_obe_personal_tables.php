<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mata_kuliah')) {
            Schema::table('mata_kuliah', function (Blueprint $table): void {
                if (! Schema::hasColumn('mata_kuliah', 'kategori_pembelajaran')) {
                    $table->string('kategori_pembelajaran', 20)->default('reguler')->after('is_pilihan');
                }
                if (! Schema::hasColumn('mata_kuliah', 'is_ampu_personal')) {
                    $table->boolean('is_ampu_personal')->default(true)->after('kategori_pembelajaran');
                }
            });
        }

        if (Schema::hasTable('krs')) {
            Schema::table('krs', function (Blueprint $table): void {
                if (! Schema::hasColumn('krs', 'kelas')) {
                    $table->string('kelas', 20)->default('REG')->after('tahun_akademik');
                }
            });

            if (! Schema::hasIndex('krs', 'krs_mk_periode_kelas_idx')) {
                Schema::table('krs', function (Blueprint $table): void {
                    $table->index(['kode_mk', 'kelas'], 'krs_mk_periode_kelas_idx');
                });
            }
        }

        if (Schema::hasTable('penilaian_komponens')) {
            Schema::table('penilaian_komponens', function (Blueprint $table): void {
                if (! Schema::hasColumn('penilaian_komponens', 'kelas')) {
                    $table->string('kelas', 20)->default('REG')->after('tahun_akademik');
                }
            });

            if (! Schema::hasIndex('penilaian_komponens', 'penilaian_mk_periode_kelas_idx')) {
                Schema::table('penilaian_komponens', function (Blueprint $table): void {
                    $table->index(['kode_mk', 'kelas'], 'penilaian_mk_periode_kelas_idx');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('penilaian_komponens')) {
            Schema::table('penilaian_komponens', function (Blueprint $table): void {
                try {
                    $table->dropIndex('penilaian_mk_periode_kelas_idx');
                } catch (Throwable) {
                }
                if (Schema::hasColumn('penilaian_komponens', 'kelas')) {
                    $table->dropColumn('kelas');
                }
            });
        }

        if (Schema::hasTable('krs')) {
            Schema::table('krs', function (Blueprint $table): void {
                try {
                    $table->dropIndex('krs_mk_periode_kelas_idx');
                } catch (Throwable) {
                }
                if (Schema::hasColumn('krs', 'kelas')) {
                    $table->dropColumn('kelas');
                }
            });
        }

        if (Schema::hasTable('mata_kuliah')) {
            Schema::table('mata_kuliah', function (Blueprint $table): void {
                $drop = array_values(array_filter(
                    ['kategori_pembelajaran', 'is_ampu_personal'],
                    fn (string $col): bool => Schema::hasColumn('mata_kuliah', $col)
                ));
                if (! empty($drop)) {
                    $table->dropColumn($drop);
                }
            });
        }
    }
};
