<?php

namespace App\Models;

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
}
