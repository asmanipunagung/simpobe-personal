<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Akun dosen otomatis lama (email *@dosen.local) ditandai placeholder agar tidak dianggap dosen sah.
 * Password lama tidak diubah di sini (gunakan obe:audit-placeholder-dosen --neutralize).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'is_placeholder')) {
            return;
        }

        DB::table('users')->where('email', 'like', '%@dosen.local')->update(['is_placeholder' => true]);
    }

    public function down(): void
    {
        // Tidak dibalik: status sebelumnya tidak tercatat, dan membuka kembali akun ini tidak aman.
    }
};
