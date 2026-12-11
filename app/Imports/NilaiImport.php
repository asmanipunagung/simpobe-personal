<?php

namespace App\Imports;

use App\Models\Krs;
use App\Models\Mahasiswa;

class NilaiImport
{
    private function parseDecimalValue(mixed $val): float
    {
        if ($val === null || $val === '') {
            return 0.0;
        }

        $str = trim((string) $val);
        $str = str_replace(',', '.', $str);
        $str = preg_replace('/[^\d\.-]/', '', $str);

        return is_numeric($str) ? (float) $str : 0.0;
    }

    public function model(array $row)
    {
        $rawNim = isset($row['nim']) ? $row['nim'] : null;
        $nim = $rawNim !== null ? trim((string) $rawNim) : '';
        $nim = preg_replace('/\.0$/', '', $nim);

        if ($nim === '') {
            return null;
        }

        // Cari mahasiswa berdasarkan NIM (atau tanpa leading zero)
        $mahasiswa = Mahasiswa::where('nim', $nim)->first();
        if (! $mahasiswa) {
            $cleanNim = ltrim($nim, '0');
            if ($cleanNim !== '') {
                $mahasiswa = Mahasiswa::where('nim', $cleanNim)->first();
            }
        }

        if ($mahasiswa) {
            // Cari data KRS yang sesuai (Mahasiswa + Kode MK)
            $kodeMk = isset($row['kode_mk']) ? trim((string) $row['kode_mk']) : '';
            $krs = Krs::where('mahasiswa_id', $mahasiswa->id)
                ->where('kode_mk', $kodeMk)
                ->first();

            if ($krs) {
                // Update Nilai Angka via auto-conversion
                $nilai = $this->parseDecimalValue($row['nilai'] ?? 0);
                $krs->nilai_angka = $nilai;

                // Logika otomatis konversi nilai huruf
                if ($nilai >= 85) {
                    $krs->nilai_huruf = 'A';
                } elseif ($nilai >= 75) {
                    $krs->nilai_huruf = 'B';
                } elseif ($nilai >= 60) {
                    $krs->nilai_huruf = 'C';
                } elseif ($nilai >= 45) {
                    $krs->nilai_huruf = 'D';
                } else {
                    $krs->nilai_huruf = 'E';
                }

                $krs->save();
            }
        }

        return null; // Kita hanya mengupdate data, bukan menambah baris baru
    }
}
