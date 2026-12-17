<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\PengampuResolver;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuditPlaceholderDosenCommand extends Command
{
    protected $signature = 'obe:audit-placeholder-dosen
        {--dry-run : Hanya melapor (perilaku default)}
        {--neutralize : Netralkan akun berpassword lemah/placeholder (password acak, hapus sesi); lainnya hanya dilaporkan}';

    protected $description = 'Daftar akun dosen otomatis lama (dosen_*@dosen.local / password "password"); opsional netralisasi.';

    public function handle(PengampuResolver $resolver): int
    {
        if ($this->option('dry-run') && $this->option('neutralize')) {
            $this->error('--dry-run dan --neutralize tidak dapat dipakai bersamaan.');

            return self::FAILURE;
        }

        $candidates = User::query()
            ->where('email', 'like', '%@dosen.local')
            ->orderBy('id')
            ->get();

        $rows = [];
        foreach ($candidates as $user) {
            $weak = Hash::check('password', (string) $user->password);
            $rows[] = [$user->id, $user->name, $user->email, $weak ? 'ya' : 'tidak', $user->isPlaceholder() ? 'ya' : 'tidak'];
        }

        if ($rows === []) {
            $this->info('Tidak ada akun dosen otomatis lama.');

            return self::SUCCESS;
        }

        $this->table(['ID', 'Nama', 'Email', 'Password "password"', 'Placeholder'], $rows);

        if (! $this->option('neutralize')) {
            $this->warn(count($rows).' akun ditemukan. Tidak ada perubahan (jalankan dengan --neutralize untuk menetralkan).');

            return self::SUCCESS;
        }

        $neutralized = 0;
        $skipped = [];
        foreach ($candidates as $user) {
            $weak = Hash::check('password', (string) $user->password);
            if (! $weak && ! $user->isPlaceholder()) {
                $skipped[] = $user->email;

                continue;
            }
            $resolver->neutralize($user);
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            $neutralized++;
        }

        $this->info($neutralized.' akun dinetralkan (password acak, ditandai placeholder, sesi aktif dihapus).');
        foreach ($skipped as $email) {
            $this->warn("DILEWATI (password bukan 'password', bukan placeholder; tinjau manual): {$email}");
        }

        return self::SUCCESS;
    }
}
