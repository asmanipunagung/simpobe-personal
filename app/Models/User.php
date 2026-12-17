<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',

    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_placeholder' => 'boolean',
        ];
    }

    /** Akun placeholder (dosen belum ditautkan ke akun asli): tidak boleh login. */
    public function isPlaceholder(): bool
    {
        return (bool) $this->is_placeholder;
    }

    public function isAdmin(): bool
    {
        return (int) $this->level === 1;
    }

    public function isKaprodiOrSetara(): bool
    {
        return $this->isStrictKaprodi() || $this->isSekprodi() || $this->isDekan();
    }

    public function isKaprodi(): bool
    {
        return $this->isKaprodiOrSetara();
    }

    public function isStrictKaprodi(): bool
    {
        $role = strtolower(trim($this->role ?? ''));
        if ($role === 'sekprodi') {
            return false;
        }

        if ($role === 'kaprodi') {
            return true;
        }

        $jabatan = strtolower($this->profil?->jabatan_struktural ?? $this->dosenProfil?->jabatan_struktural ?? '');

        if (str_contains($jabatan, 'sekprodi') || str_contains($jabatan, 'sekretaris')) {
            return false;
        }

        return str_contains($jabatan, 'kaprodi')
            || str_contains($jabatan, 'ketua prodi')
            || str_contains($jabatan, 'ketua program studi');
    }

    public function isSekprodi(): bool
    {
        if (strtolower(trim($this->role ?? '')) === 'sekprodi') {
            return true;
        }

        $jabatan = strtolower($this->profil?->jabatan_struktural ?? $this->dosenProfil?->jabatan_struktural ?? '');

        return str_contains($jabatan, 'sekprodi') || str_contains($jabatan, 'sekretaris');
    }

    public function isDekan(): bool
    {
        if (strtolower($this->role ?? '') === 'dekan') {
            return true;
        }

        $jabatan = strtolower($this->profil?->jabatan_struktural ?? $this->dosenProfil?->jabatan_struktural ?? '');

        return str_contains($jabatan, 'dekan');
    }

    public function canEditOrDeleteRps(?Rps $rps = null): bool
    {
        if ((int) $this->level === 1) {
            return true;
        }

        if (! $rps) {
            return $this->isKaprodiOrSetara();
        }

        if ($this->isKaprodiOrSetara()) {
            return true;
        }

        if ((int) $rps->koordinator_id === (int) $this->id) {
            return true;
        }

        if ($rps->pengampu()->where('users.id', $this->id)->exists()) {
            return true;
        }

        if ($rps->kode_mk && $this->mengampuMataKuliah($rps->kode_mk)) {
            return true;
        }

        return false;
    }

    /**
     * Relasi One-to-One ke DosenProfil
     */
    public function profil(): HasOne
    {
        return $this->hasOne(DosenProfil::class, 'user_id');
    }

    public function dosenProfil(): HasOne
    {
        return $this->hasOne(DosenProfil::class, 'user_id');
    }

    public function mkPengampu(): HasMany
    {
        return $this->hasMany(MkPengampu::class, 'user_id');
    }

    public function mataKuliahDiampu(): BelongsToMany
    {
        return $this->belongsToMany(
            MataKuliah::class,
            'mk_pengampu',
            'user_id',
            'kode_mk',
            'id',
            'kode_mk'
        )
            ->withPivot(['tahun_akademik', 'semester', 'kelas', 'is_koordinator'])
            ->withTimestamps();
    }

    public function mataKuliahQuery(
        ?string $tahunAkademik = null,
        ?string $semester = null,
        ?string $kelas = null,
        bool $onlyKoordinator = false
    ): Builder {
        return MataKuliah::query()->diampuOleh($this, $tahunAkademik, $semester, $kelas, $onlyKoordinator);
    }

    public function mengampuMataKuliah(
        string $kodeMk,
        ?string $tahunAkademik = null,
        ?string $semester = null,
        ?string $kelas = null,
        bool $onlyKoordinator = false
    ): bool {
        $query = $this->mkPengampu()->forOffering($kodeMk, $tahunAkademik, $semester, $kelas);

        if ($onlyKoordinator) {
            $query->koordinator();
        }

        return $query->exists();
    }

    /**
     * Scope query dosen yang valid (bukan dosen dummy/otomatis dengan format NIK/NIDN DOSEN_xxx)
     */
    public function scopeValidDosen($query)
    {
        return $query->whereHas('profil', function ($q) {
            $q->where(function ($sq) {
                $sq->whereNull('nik')
                    ->orWhere(function ($ssq) {
                        $ssq->where('nik', 'not like', 'DOSEN_%')
                            ->where('nik', 'not like', 'dosen_%');
                    });
            })->where(function ($sq) {
                $sq->whereNull('nidn')
                    ->orWhere(function ($ssq) {
                        $ssq->where('nidn', 'not like', 'DOSEN_%')
                            ->where('nidn', 'not like', 'dosen_%');
                    });
            });
        });
    }
}
