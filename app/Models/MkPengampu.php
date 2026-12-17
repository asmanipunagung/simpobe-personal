<?php

namespace App\Models;

use Database\Factories\MkPengampuFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MkPengampu extends Model
{
    /** @use HasFactory<MkPengampuFactory> */
    use HasFactory;

    protected $table = 'mk_pengampu';

    protected $fillable = [
        'user_id',
        'kode_mk',
        'tahun_akademik',
        'semester',
        'kelas',
        'is_koordinator',
    ];

    protected $attributes = [
        'kelas' => 'REG',
        'is_koordinator' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_koordinator' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class, 'kode_mk', 'kode_mk');
    }

    public function scopeForUser(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }

    public function scopeForOffering(
        Builder $query,
        string $kodeMk,
        ?string $tahunAkademik = null,
        ?string $semester = null,
        ?string $kelas = null
    ): Builder {
        $query->where('kode_mk', $kodeMk);

        if ($tahunAkademik !== null && $tahunAkademik !== '') {
            $query->where('tahun_akademik', $tahunAkademik);
        }

        if ($semester !== null && $semester !== '') {
            $query->where('semester', $semester);
        }

        if ($kelas !== null && $kelas !== '') {
            $query->where('kelas', $kelas);
        }

        return $query;
    }

    /**
     * Semester pada mk_pengampu bertipe term (Ganjil/Genap). Kolom semester di
     * portofolio/penilaian bisa berisi nomor semester kurikulum ('1'..'8'), yang
     * bukan term: nilai seperti itu tidak dipakai sebagai pembatas pengampu.
     */
    public static function termSemester(?string $semester): ?string
    {
        $normalized = strtolower(trim((string) $semester));

        return match ($normalized) {
            'ganjil' => 'Ganjil',
            'genap' => 'Genap',
            default => null,
        };
    }

    public function scopeKoordinator(Builder $query): Builder
    {
        return $query->where('is_koordinator', true);
    }
}
