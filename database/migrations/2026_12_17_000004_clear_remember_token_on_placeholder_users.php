<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cabut cookie remember-me akun yang sudah ditandai placeholder (juga sesi DB bila ada).
 * Migrasi baru agar DB yang sudah menjalankan ..._000003 ikut terbersihkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'is_placeholder')) {
            return;
        }

        $ids = DB::table('users')->where('is_placeholder', true)->pluck('id');

        DB::table('users')->whereIn('id', $ids)->update(['remember_token' => null]);

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->whereIn('user_id', $ids)->delete();
        }
    }

    public function down(): void
    {
        // Token tidak dapat dipulihkan (dan memang tidak boleh).
    }
};
