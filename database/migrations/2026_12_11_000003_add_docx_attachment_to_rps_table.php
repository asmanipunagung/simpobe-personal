<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rps')) {
            return;
        }

        Schema::table('rps', function (Blueprint $table): void {
            if (! Schema::hasColumn('rps', 'docx_path')) {
                $table->string('docx_path')->nullable()->after('jadwal_settings');
            }
            if (! Schema::hasColumn('rps', 'docx_original_name')) {
                $table->string('docx_original_name')->nullable()->after('docx_path');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('rps')) {
            return;
        }

        Schema::table('rps', function (Blueprint $table): void {
            $drop = array_values(array_filter(
                ['docx_path', 'docx_original_name'],
                fn (string $col): bool => Schema::hasColumn('rps', $col)
            ));
            if (! empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
