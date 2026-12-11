<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Krs extends Model
{
    use HasFactory;

    // Tambahkan baris ini untuk mengizinkan input massal
    protected $fillable = [
        'mahasiswa_id',
        'kode_mk',
        'semester',
        'tahun_akademik',
        'kelas',
        'nilai_angka',
        'nilai_huruf',
    ];

    public function scopeForClass($query, string $kodeMk, string $tahunAkademik, string $semester, string $kelas = 'REG')
    {
        return $query->where('kode_mk', $kodeMk)
            ->where('tahun_akademik', $tahunAkademik)
            ->where('semester', $semester)
            ->where('kelas', $kelas);
    }

    /**
     * Relasi ke data Mahasiswa
     */
    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class, 'mahasiswa_id', 'nim');
    }

    /**
     * Relasi ke data Mata Kuliah
     */
    public function mataKuliah()
    {
        // Karena kita menggunakan kode_mk sebagai foreign key, definisikan manual
        return $this->belongsTo(MataKuliah::class, 'kode_mk', 'kode_mk');
    }
}
