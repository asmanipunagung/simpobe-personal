<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Portofolio extends Model
{
    protected $fillable = [
        'kode_mk',
        'angkatan',
        'tahun_akademik',
        'semester',
        'kelas',
        'prodi',
        'link_rps',
        'lik_jurnal_pengajaran',
        'integrasi_penelitian',
        'integrasi_pengabmas',
        'link_presensi_kehadiran_mahasiswa',
        'link_bahan_ajar',
        'link_analisis_soal',
        'link_sampel_pekerjaan_mahasiswa',
        'link_nilai_panjang',
        'status_kaprodi',
        'status_dekan',
        'catatan_kaprodi',
        'catatan_dekan',
        'verified_kaprodi_at',
        'verified_dekan_at',
        'jumlah_revisi',
        'revisi_ke',
        'latest_catatan_revisi',
    ];

    // Relasi ke detail (Refleksi per CPMK)
    public function details()
    {
        return $this->hasMany(PortofolioDetail::class);
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class, 'kode_mk', 'kode_mk');
    }

    public function mkPengampu(): HasMany
    {
        return $this->hasMany(MkPengampu::class, 'kode_mk', 'kode_mk');
    }

    public function scopeDiampuOleh(Builder $query, User|int $user, bool $onlyKoordinator = false): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->whereExists(function ($sub) use ($userId, $onlyKoordinator): void {
            $sub->selectRaw('1')
                ->from('mk_pengampu')
                ->whereColumn('mk_pengampu.kode_mk', 'portofolios.kode_mk')
                ->whereColumn('mk_pengampu.tahun_akademik', 'portofolios.tahun_akademik')
                ->whereColumn('mk_pengampu.semester', 'portofolios.semester')
                ->whereRaw("mk_pengampu.kelas = COALESCE(NULLIF(portofolios.kelas, ''), 'REG')")
                ->where('mk_pengampu.user_id', $userId)
                ->when($onlyKoordinator, fn ($q) => $q->where('mk_pengampu.is_koordinator', true));
        });
    }

    /**
     * Mendapatkan informasi verifikator (Kaprodi / Dekan) untuk portofolio ini.
     * Jika koordinator portofolio adalah Kaprodi, verifikator adalah Dekan.
     * Sebaliknya (Dosen biasa / Sekprodi), verifikator adalah Kaprodi.
     */
    public function getVerifikatorInfo(): array
    {
        $dosenKoordinator = DB::table('penilaian_komponens')
            ->where('penilaian_komponens.kode_mk', $this->kode_mk)
            ->where(function ($q) {
                if ($this->angkatan) {
                    $q->whereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('mahasiswas')
                            ->whereColumn('mahasiswas.nim', 'penilaian_komponens.nim')
                            ->where('mahasiswas.angkatan', $this->angkatan);
                    });
                }
            })
            ->value('dosen1');

        $isKaprodiKoordinator = false;
        if ($dosenKoordinator) {
            $cleanName = trim(explode(',', $dosenKoordinator)[0]);
            $userKoordinator = User::where('name', $dosenKoordinator)
                ->orWhere('name', 'like', '%'.$cleanName.'%')
                ->first();

            if ($userKoordinator && $userKoordinator->isStrictKaprodi()) {
                $isKaprodiKoordinator = true;
            }
        }

        if ($isKaprodiKoordinator) {
            return [
                'role' => 'dekan',
                'title' => 'Dekan',
                'status' => $this->status_dekan ?? 'Pending',
                'catatan' => $this->catatan_dekan,
                'verified_at' => $this->verified_dekan_at,
            ];
        }

        return [
            'role' => 'kaprodi',
            'title' => 'Ketua Program Studi',
            'status' => $this->status_kaprodi ?? 'Pending',
            'catatan' => $this->catatan_kaprodi,
            'verified_at' => $this->verified_kaprodi_at,
        ];
    }

    /**
     * Tandai portofolio telah selesai diperbaiki oleh dosen dan diajukan ulang.
     */
    public function markAsRevised(?string $userResubmittedBy = null): void
    {
        $this->jumlah_revisi = ((int) $this->jumlah_revisi) + 1;
        $this->revisi_ke = $this->jumlah_revisi;

        $verifikator = $this->getVerifikatorInfo();
        $targetRole = $verifikator['role'];

        if ($this->status_kaprodi === 'Ditolak') {
            $this->status_kaprodi = 'Sudah Direvisi';
        }
        if ($this->status_dekan === 'Ditolak') {
            $this->status_dekan = 'Sudah Direvisi';
        }
        if ($this->status_kaprodi !== 'Sudah Direvisi' && $this->status_dekan !== 'Sudah Direvisi') {
            if ($targetRole === 'dekan') {
                $this->status_dekan = 'Sudah Direvisi';
            } else {
                $this->status_kaprodi = 'Sudah Direvisi';
            }
        }

        $this->save();

        if (Schema::hasTable('portofolio_verifikasis')) {
            $now = now();
            DB::table('portofolio_verifikasis')->insert([
                'portofolio_id' => $this->id,
                'kode_mk' => $this->kode_mk,
                'angkatan' => $this->angkatan,
                'role' => $targetRole,
                'verifier_name' => $userResubmittedBy ?: (auth()->user()?->name ?? 'Dosen Koordinator'),
                'status' => 'Sudah Direvisi',
                'catatan' => 'Dosen telah menyelesaikan perbaikan dan mengajukan ulang portofolio (Revisi #'.$this->jumlah_revisi.').',
                'revisi_ke' => $this->jumlah_revisi,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
