<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenilaianKomponen extends Model
{
    protected $fillable = [
        // Identitas Relasi (Wajib Ada!)
        'nim',
        'kode_mk',
        'user_id',

        // Metadata
        'smt',
        'tahun_akademik',
        'kelas',

        // Komponen Nilai
        'kehadiran',
        'tugas',
        'kuiz',
        'praktik',
        'uts',
        'uas',
        'nilai_mbkm',

        // Hasil Perhitungan
        'nilai_akhir',
        'nilai_huruf',
        'nik',

        // Informasi Dosen
        'dosen1',
        'dosen2',
        'dosen3', 'prodi',
    ];

    public function mata_kuliah()
    {
        // Kita hubungkan kolom kode_mk di tabel penilaian ke kolom kode_mk di tabel mata_kuliah
        return $this->belongsTo(MataKuliah::class, 'kode_mk', 'kode_mk');
    }

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class, 'nim', 'nim');
    }

    public function mkPengampu(): HasMany
    {
        return $this->hasMany(MkPengampu::class, 'kode_mk', 'kode_mk');
    }

    public function scopeForClass($query, string $kodeMk, string $tahunAkademik, string $semester, string $kelas = 'REG')
    {
        return $query->where('kode_mk', $kodeMk)
            ->where('tahun_akademik', $tahunAkademik)
            ->where('smt', $semester)
            ->where('kelas', $kelas);
    }

    public function scopeDiampuOleh(Builder $query, User|int $user, bool $onlyKoordinator = false): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->whereExists(function ($sub) use ($userId, $onlyKoordinator): void {
            $sub->selectRaw('1')
                ->from('mk_pengampu')
                ->whereColumn('mk_pengampu.kode_mk', 'penilaian_komponens.kode_mk')
                ->whereColumn('mk_pengampu.tahun_akademik', 'penilaian_komponens.tahun_akademik')
                ->whereRaw('mk_pengampu.semester = CAST(penilaian_komponens.smt AS CHAR)')
                ->whereRaw("mk_pengampu.kelas = COALESCE(NULLIF(penilaian_komponens.kelas, ''), 'REG')")
                ->where('mk_pengampu.user_id', $userId)
                ->when($onlyKoordinator, fn ($q) => $q->where('mk_pengampu.is_koordinator', true));
        });
    }
}
