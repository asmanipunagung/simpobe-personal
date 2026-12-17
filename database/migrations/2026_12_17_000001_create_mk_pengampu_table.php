<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mk_pengampu')) {
            Schema::create('mk_pengampu', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('kode_mk', 50);
                $table->string('tahun_akademik', 20);
                $table->string('semester', 20);
                $table->string('kelas', 20)->default('REG');
                $table->boolean('is_koordinator')->default(false);
                $table->timestamps();

                $table->unique(
                    ['user_id', 'kode_mk', 'tahun_akademik', 'semester', 'kelas'],
                    'mk_pengampu_scope_unique'
                );
                $table->index(
                    ['kode_mk', 'tahun_akademik', 'semester', 'kelas'],
                    'mk_pengampu_offering_idx'
                );
                $table->index(
                    ['user_id', 'tahun_akademik', 'semester'],
                    'mk_pengampu_user_periode_idx'
                );
            });

            return;
        }

        Schema::table('mk_pengampu', function (Blueprint $table): void {
            if (! Schema::hasColumn('mk_pengampu', 'user_id')) {
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            }
            if (! Schema::hasColumn('mk_pengampu', 'kode_mk')) {
                $table->string('kode_mk', 50);
            }
            if (! Schema::hasColumn('mk_pengampu', 'tahun_akademik')) {
                $table->string('tahun_akademik', 20);
            }
            if (! Schema::hasColumn('mk_pengampu', 'semester')) {
                $table->string('semester', 20);
            }
            if (! Schema::hasColumn('mk_pengampu', 'kelas')) {
                $table->string('kelas', 20)->default('REG');
            }
            if (! Schema::hasColumn('mk_pengampu', 'is_koordinator')) {
                $table->boolean('is_koordinator')->default(false);
            }
            if (! Schema::hasColumn('mk_pengampu', 'created_at')) {
                $table->timestamp('created_at')->nullable();
            }
            if (! Schema::hasColumn('mk_pengampu', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });

        if (! Schema::hasIndex('mk_pengampu', 'mk_pengampu_scope_unique')) {
            Schema::table('mk_pengampu', function (Blueprint $table): void {
                $table->unique(
                    ['user_id', 'kode_mk', 'tahun_akademik', 'semester', 'kelas'],
                    'mk_pengampu_scope_unique'
                );
            });
        }

        if (! Schema::hasIndex('mk_pengampu', 'mk_pengampu_offering_idx')) {
            Schema::table('mk_pengampu', function (Blueprint $table): void {
                $table->index(
                    ['kode_mk', 'tahun_akademik', 'semester', 'kelas'],
                    'mk_pengampu_offering_idx'
                );
            });
        }

        if (! Schema::hasIndex('mk_pengampu', 'mk_pengampu_user_periode_idx')) {
            Schema::table('mk_pengampu', function (Blueprint $table): void {
                $table->index(
                    ['user_id', 'tahun_akademik', 'semester'],
                    'mk_pengampu_user_periode_idx'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mk_pengampu');
    }
};
