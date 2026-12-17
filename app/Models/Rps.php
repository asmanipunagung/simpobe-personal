<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rps extends Model
{
    use HasFactory;

    protected $table = 'rps';

    protected $fillable = [
        'kode_mk',
        'koordinator_id',
        'deskripsi',
        'bahan_kajian',
        'pustaka',
        'integrasi_penelitian',
        'integrasi_pkm',
        'prasyarat_kode_mk',
        'user_id',
        'tahun_ajaran',
        'konfirmasi_kaprodi',
        'status_konfirmasi',
        'catatan_revisi',
        'distribusi_scalsa',
        'jadwal_settings',
        'docx_path',
        'docx_original_name',
    ];

    protected $casts = [
        'bahan_kajian' => 'array',
        'pustaka' => 'array',
        'integrasi_penelitian' => 'boolean',
        'integrasi_pkm' => 'boolean',
        'distribusi_scalsa' => 'boolean',
        'jadwal_settings' => 'array',
    ];

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class, 'kode_mk', 'kode_mk');
    }

    public function koordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'koordinator_id');
    }

    public function resolvedProdi(): ?Prodi
    {
        return Prodi::current();
    }

    public function pengampu(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'rps_pengampu', 'rps_id', 'user_id');
    }

    public function mkPengampu(): HasMany
    {
        return $this->hasMany(MkPengampu::class, 'kode_mk', 'kode_mk');
    }

    public function scopeVisibleFor(Builder $query, User $user): Builder
    {
        if ($user->isAdmin() || $user->isKaprodiOrSetara()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user): void {
            $q->where('koordinator_id', $user->id)
                ->orWhereHas('pengampu', fn (Builder $p) => $p->where('users.id', $user->id))
                ->orWhereHas('mkPengampu', fn (Builder $mp) => $mp->where('user_id', $user->id));
        });
    }

    public function details(): HasMany
    {
        return $this->hasMany(RpsDetail::class, 'rps_id');
    }

    public function tugas(): HasMany
    {
        return $this->hasMany(RpsTugas::class, 'rps_id');
    }

    public function ujian(): HasMany
    {
        return $this->hasMany(RpsUjian::class, 'rps_id');
    }

    public function reviewLogs(): HasMany
    {
        return $this->hasMany(RpsReviewLog::class, 'rps_id');
    }

    public function getJumlahRevisiAttribute(): int
    {
        return $this->reviewLogs()->where('status', 'Ditolak')->count();
    }

    public function getRevisiKeAttribute(): int
    {
        return $this->jumlah_revisi;
    }

    public function getLatestCatatanRevisiAttribute(): ?string
    {
        if (! empty($this->catatan_revisi)) {
            return $this->catatan_revisi;
        }

        return $this->reviewLogs()
            ->where('status', 'Ditolak')
            ->latest()
            ->value('catatan');
    }

    public function markAsRevised(?User $user = null, ?string $catatan = null): void
    {
        $userId = $user ? $user->id : (auth()->id() ?? $this->koordinator_id);
        $revisiKe = $this->jumlah_revisi > 0 ? $this->jumlah_revisi : 1;

        $this->status_konfirmasi = 'Sudah Direvisi';
        $this->save();

        RpsReviewLog::create([
            'rps_id' => $this->id,
            'user_id' => $userId,
            'status' => 'Sudah Direvisi',
            'catatan' => $catatan ?? "Dosen Koordinator telah memperbarui RPS (Revisi ke-{$revisiKe})",
        ]);
    }

    public function isLengkap(): bool
    {
        $kurikulumId = $this->mataKuliah?->kurikulum_id;

        // A.1 Cover
        // A.2 Visi & Misi Univ
        $visiMisiUniv = VisiMisi::where('tipe', 'Universitas')
            ->whereNotNull('visi')->where('visi', '!=', '')
            ->exists();

        // A.3 Visi & Misi Fak
        $prodi = Prodi::current();
        $fakultasId = $prodi?->fakultas_id ?? Fakultas::current()?->id;

        $visiMisiFak = VisiMisi::where('tipe', 'Fakultas')
            ->when($fakultasId, fn ($q) => $q->where('fakultas_id', $fakultasId))
            ->whereNotNull('visi')->where('visi', '!=', '')
            ->exists();

        // A.4 Visi & Misi Prodi
        $visiMisiProdi = VisiMisi::where('tipe', 'Prodi')
            ->whereNotNull('visi')->where('visi', '!=', '')
            ->exists();

        // A.5 Identitas Mata Kuliah
        $identitasMk = false;
        if ($this->mataKuliah) {
            $identitasMk = ! empty($this->mataKuliah->kode_mk) && ! empty($this->mataKuliah->nama_mk) && $this->mataKuliah->sks > 0 && $this->mataKuliah->smt > 0;
        }

        // A.6 Pengesahan
        $pengesahan = (bool) $this->konfirmasi_kaprodi;

        // A.7.a CPL
        $cpl = CplMk::where('kode_mk', $this->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->exists();

        // A.7.b CPMK
        $cpmk = PemetaanMkCplCpmk::where('kode_mk', $this->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->exists()
            || RelasiCapaian::where('kode_mk', $this->kode_mk)
                ->whereNotNull('kode_cpmk')->where('kode_cpmk', '!=', '')
                ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                ->exists()
            || MetodePenilaian::where('kode_mk', $this->kode_mk)
                ->whereNotNull('kode_cpmk')->where('kode_cpmk', '!=', '')
                ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                ->exists();

        // A.7.c Sub-CPMK
        $subCpmk = RelasiCapaian::where('kode_mk', $this->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->exists();

        // A.7.d Korelasi CPMK terhadap CPL
        $korelasi = PemetaanMkCplCpmk::where('kode_mk', $this->kode_mk)
            ->whereNotNull('kode_cpl')->where('kode_cpl', '!=', '')
            ->whereNotNull('kode_cpmk')->where('kode_cpmk', '!=', '')
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->exists()
            || RelasiCapaian::where('kode_mk', $this->kode_mk)
                ->whereNotNull('kode_cpl')->where('kode_cpl', '!=', '')
                ->whereNotNull('kode_cpmk')->where('kode_cpmk', '!=', '')
                ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                ->exists();

        // A.8 Penilaian
        $penilaian = MetodePenilaian::where('kode_mk', $this->kode_mk)
            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
            ->exists();

        // A.9 Deskripsi Mata Kuliah
        $deskripsi = ! empty($this->deskripsi) || ! empty($this->mataKuliah?->deskripsi);

        // A.10 Uraian Bahan Kajian
        $hasBahanKajianArray = is_array($this->bahan_kajian) && count(array_filter($this->bahan_kajian, fn ($bk) => ! empty(trim(strip_tags((string) $bk))))) > 0;
        $hasDetailsMaterials = $this->details()->whereNotNull('pustaka')->where('pustaka', '!=', '')->exists();
        $hasBkMk = BkMk::where('kode_mk', $this->kode_mk)->exists();

        $bahanKajian = $hasBahanKajianArray || $hasDetailsMaterials || $hasBkMk;

        // A.11 Pustaka
        $pustaka = is_array($this->pustaka) && count($this->pustaka) > 0;

        // A.12 Daftar Dosen Pengampu
        $dosen = $this->pengampu()->exists();

        // A.13 Rancangan Pembelajaran Semester
        $rancangan = $this->details()->exists();

        // A.14 Rancangan Tugas
        $tugas = $this->tugas()->exists();

        // A.15 Rancangan Soal Ujian
        $ujian = $this->ujian()->exists();

        return $visiMisiUniv && $visiMisiFak && $visiMisiProdi && $identitasMk
            && $cpl && $cpmk && $subCpmk && $korelasi && $penilaian && $deskripsi
            && $bahanKajian && $pustaka && $dosen && $rancangan && $tugas && $ujian && (bool) $this->distribusi_scalsa;
    }

    public function getVerifikatorInfo(): array
    {
        $koordinator = $this->koordinator;
        $isKoordinatorKaprodi = $koordinator && $koordinator->isStrictKaprodi();
        $prodi = Prodi::current();
        $fakultasName = $prodi?->fakultas?->nama_fakultas ?? Fakultas::currentName();
        $prodiName = $prodi?->nama_prodi ?? 'S1 Informatika';
        $prodiKode = $prodi?->kode_prodi ?? 'INF-S1';

        if ($isKoordinatorKaprodi) {
            // Coordinator is Kaprodi -> Verifier must be Dekan
            $dekanUser = User::where(function ($q) {
                $q->where('role', 'Dekan')
                    ->orWhereHas('profil', fn ($p) => $p->where('jabatan_struktural', 'Dekan'));
            })
                ->whereHas('profil', function ($query) use ($fakultasName) {
                    $query->where('fakultas', $fakultasName);
                })->first();

            if (! $dekanUser) {
                $dekanUser = User::where(function ($q) {
                    $q->where('role', 'Dekan')
                        ->orWhereHas('profil', fn ($p) => $p->where('jabatan_struktural', 'Dekan'));
                })->first();
            }

            $name = $dekanUser ? trim(($dekanUser->profil?->gelar_depan ? $dekanUser->profil->gelar_depan.' ' : '').$dekanUser->name.($dekanUser->profil?->gelar_belakang ? ', '.$dekanUser->profil->gelar_belakang : '')) : null;

            return [
                'role' => 'dekan',
                'title' => 'Dekan',
                'user' => $dekanUser,
                'name' => $name,
                'nidn' => $dekanUser?->profil?->nidn,
            ];
        }

        // Coordinator is not Kaprodi -> Standard verifier is Kaprodi
        $kaprodiUser = User::where(function ($q) {
            $q->where('role', 'Kaprodi')
                ->orWhereHas('profil', fn ($p) => $p->where('jabatan_struktural', 'Kaprodi'));
        })
            ->whereHas('profil', function ($query) use ($prodiName, $prodiKode) {
                $query->where('prodi', $prodiName)
                    ->orWhere('prodi', $prodiKode);
            })->first();

        if (! $kaprodiUser) {
            $kaprodiUser = User::where(function ($q) {
                $q->where('role', 'Kaprodi')
                    ->orWhereHas('profil', fn ($p) => $p->where('jabatan_struktural', 'Kaprodi'));
            })->first();
        }

        $name = $kaprodiUser ? trim(($kaprodiUser->profil?->gelar_depan ? $kaprodiUser->profil->gelar_depan.' ' : '').$kaprodiUser->name.($kaprodiUser->profil?->gelar_belakang ? ', '.$kaprodiUser->profil->gelar_belakang : '')) : null;

        return [
            'role' => 'kaprodi',
            'title' => 'Ketua Program Studi',
            'user' => $kaprodiUser,
            'name' => $name,
            'nidn' => $kaprodiUser?->profil?->nidn,
        ];
    }
}
