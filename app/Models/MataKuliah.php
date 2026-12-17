<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MataKuliah extends Model
{
    use HasFactory;

    // Tambahkan baris ini untuk memaksa Laravel menggunakan nama tabel yang benar
    protected $table = 'mata_kuliah';

    protected $fillable = [
        'kurikulum_id',
        'kode_mk',
        'nama_mk',
        'deskripsi',
        'sks',
        'smt',
        'sks_teori',
        'sks_praktik',
        'prodi',
        'is_pilihan',
        'kategori_pembelajaran',
        'is_ampu_personal',
    ];

    // Pastikan ini ada di model jika belum didefinisikan di migrasi
    protected $attributes = [
        'sks_teori' => 0,
        'sks_praktik' => 0,
        'is_pilihan' => false,
    ];

    protected function casts(): array
    {
        return [
            'is_pilihan' => 'boolean',
        ];
    }

    // App\Models\MataKuliah.php
    public function pemetaanCpmk()
    {
        return $this->hasMany(PemetaanMkCplCpmk::class, 'kode_mk', 'kode_mk');
    }

    // App\Models\PemetaanMkCplCpmk.php
    public function metodePenilaian()
    {
        // Relasi ke tabel metode_penilaian berdasarkan kode_mk dan kode_cpmk
        return $this->hasMany(MetodePenilaian::class, 'kode_cpmk', 'kode_cpmk')
            ->where('kode_mk', $this->kode_mk);
    }

    public function mkPengampu(): HasMany
    {
        return $this->hasMany(MkPengampu::class, 'kode_mk', 'kode_mk');
    }

    public function dosenPengampu(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'mk_pengampu',
            'kode_mk',
            'user_id',
            'kode_mk',
            'id'
        )
            ->withPivot(['tahun_akademik', 'semester', 'kelas', 'is_koordinator'])
            ->withTimestamps();
    }

    public function scopeDiampuOleh(
        Builder $query,
        User|int $user,
        ?string $tahunAkademik = null,
        ?string $semester = null,
        ?string $kelas = null,
        bool $onlyKoordinator = false
    ): Builder {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->whereHas('mkPengampu', function (Builder $pengampuQuery) use (
            $userId,
            $tahunAkademik,
            $semester,
            $kelas,
            $onlyKoordinator
        ): void {
            $pengampuQuery->where('user_id', $userId);

            if ($tahunAkademik !== null && $tahunAkademik !== '') {
                $pengampuQuery->where('tahun_akademik', $tahunAkademik);
            }

            if ($semester !== null && $semester !== '') {
                $pengampuQuery->where('semester', $semester);
            }

            if ($kelas !== null && $kelas !== '') {
                $pengampuQuery->where('kelas', $kelas);
            }

            if ($onlyKoordinator) {
                $pengampuQuery->where('is_koordinator', true);
            }
        });
    }

    public function scopeVisibleFor(
        Builder $query,
        User $user,
        ?string $tahunAkademik = null,
        ?string $semester = null,
        ?string $kelas = null
    ): Builder {
        if ((int) $user->level === 1 || $user->isKaprodiOrSetara()) {
            return $query;
        }

        return $query->diampuOleh($user, $tahunAkademik, $semester, $kelas);
    }
}
