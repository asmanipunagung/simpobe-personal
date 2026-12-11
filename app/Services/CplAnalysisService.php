<?php

namespace App\Services;

class CplAnalysisService
{
    /**
     * Menghasilkan analisis komprehensif Ketercapaian CPL Mahasiswa.
     *
     * @param  iterable  $listCpl  Koleksi CPL (kode_cpl, deskripsi_cpl)
     * @param  array  $searchResults  Hasil evaluasi CPL per mahasiswa
     */
    public function generateAnalysis($listCpl, array $searchResults): array
    {
        $totalMhs = count($searchResults);
        $totalCpl = count($listCpl);

        $isPartialScope = (bool) config('simpobe.personal_mode', false);
        $scopeNote = $isPartialScope
            ? 'Capaian CPL Parsial — dihitung berdasarkan mata kuliah yang diampu dosen pada periode terpilih (bukan keseluruhan MK Prodi).'
            : null;

        if ($totalMhs === 0 || $totalCpl === 0) {
            return [
                'summary' => [
                    'total_mahasiswa' => 0,
                    'total_cpl' => 0,
                    'rata_rata_keseluruhan' => 0,
                    'cpl_tertinggi' => null,
                    'cpl_terendah' => null,
                    'tuntas_cpl_count' => 0,
                    'persentase_kelulusan_cpl' => 0,
                    'kategori_keseluruhan' => 'Belum Ada Data',
                    'is_partial_scope' => $isPartialScope,
                    'scope_note' => $scopeNote,
                ],
                'details' => [],
                'distribusi_mhs' => ['tinggi' => 0, 'sedang' => 0, 'rendah' => 0],
                'mhs_perlu_perhatian' => [],
                'rencana_tindak_lanjut' => [],
            ];
        }

        $details = [];
        $totalAllScores = 0;
        $tuntasCplCount = 0;

        $cplTertinggi = null;
        $cplTerendah = null;

        foreach ($listCpl as $cpl) {
            $kode = $cpl->kode_cpl;
            $deskripsi = $cpl->deskripsi_cpl ?? '-';

            // Ambil hanya nilai mahasiswa yang sudah menempuh CPL ini (> 0)
            $allScores = array_map(fn ($mhs) => (float) ($mhs['cpl'][$kode] ?? 0), $searchResults);
            $takenScores = array_filter($allScores, fn ($s) => $s > 0);
            $totalEvaluated = count($takenScores);

            if ($totalEvaluated > 0) {
                $avgScore = array_sum($takenScores) / $totalEvaluated;
                $avgScoreFormatted = round($avgScore, 2);
                $tuntasMhsCount = count(array_filter($takenScores, fn ($s) => $s >= 40));
                $tuntasMhsPercent = round(($tuntasMhsCount / $totalEvaluated) * 100, 1);

                $totalAllScores += $avgScore;
                if ($avgScoreFormatted >= 40) {
                    $tuntasCplCount++;
                }

                // Kategori CPL berdasarkan Standar Skala (80-100: Tinggi, 60-79: Sedang, 40-59: Rendah, 0-39: Tidak Tercapai)
                if ($avgScoreFormatted >= 80) {
                    $kategori = 'Tinggi';
                    $statusTarget = 'Tinggi';
                    $badgeClass = 'bg-emerald-100 text-emerald-800 border-emerald-300';
                    $rekomendasi = 'Capaian sangat memuaskan. Pertahankan metode pembelajaran dan berikan pengayaan studi kasus lanjutan.';
                } elseif ($avgScoreFormatted >= 60) {
                    $kategori = 'Sedang';
                    $statusTarget = 'Sedang';
                    $badgeClass = 'bg-blue-100 text-blue-800 border-blue-300';
                    $rekomendasi = 'Capaian baik. Pertahankan performa pembelajaran dan variasikan latihan soal terapan.';
                } elseif ($avgScoreFormatted >= 40) {
                    $kategori = 'Rendah';
                    $statusTarget = 'Rendah';
                    $badgeClass = 'bg-amber-100 text-amber-800 border-amber-300';
                    $rekomendasi = 'Capaian berada pada kategori Rendah (40 - 59). Disarankan penambahan asistensi tugas & evaluasi formatif berkala.';
                } else {
                    $kategori = 'Tidak Tercapai';
                    $statusTarget = 'Tidak Tercapai';
                    $badgeClass = 'bg-rose-100 text-rose-800 border-rose-300';
                    $rekomendasi = '⚠️ Capaian Tidak Tercapai (< 40). Diperlukan remedi pembelajaran, evaluasi RPS, dan pendampingan khusus.';
                }
            } else {
                $avgScoreFormatted = 0;
                $tuntasMhsCount = 0;
                $tuntasMhsPercent = 0;
                $kategori = 'Belum Ditempuh';
                $statusTarget = 'Belum Ada Isian';
                $badgeClass = 'bg-slate-100 text-slate-600 border-slate-300';
                $rekomendasi = 'Belum ada nilai mata kuliah terampu untuk CPL ini pada angkatan terpilih.';
            }

            $detailObj = [
                'kode_cpl' => $kode,
                'deskripsi_cpl' => $deskripsi,
                'rata_rata' => $avgScoreFormatted,
                'mhs_tuntas_count' => $tuntasMhsCount,
                'mhs_total_evaluasi' => $totalEvaluated,
                'mhs_tuntas_percent' => $tuntasMhsPercent,
                'kategori' => $kategori,
                'status_target' => $statusTarget,
                'badge_class' => $badgeClass,
                'rekomendasi' => $rekomendasi,
            ];

            $details[$kode] = $detailObj;

            // Tracking Tertinggi & Terendah hanya dari CPL yang sudah ditempuh (> 0)
            if ($totalEvaluated > 0) {
                if ($cplTertinggi === null || $avgScoreFormatted > $cplTertinggi['rata_rata']) {
                    $cplTertinggi = $detailObj;
                }
                if ($cplTerendah === null || $avgScoreFormatted < $cplTerendah['rata_rata']) {
                    $cplTerendah = $detailObj;
                }
            }
        }

        $evaluatedCplCount = count(array_filter($details, fn ($d) => $d['mhs_total_evaluasi'] > 0));
        $overallAvg = $evaluatedCplCount > 0 ? round($totalAllScores / $evaluatedCplCount, 2) : 0;
        $persentaseKelulusanCpl = $evaluatedCplCount > 0 ? round(($tuntasCplCount / $evaluatedCplCount) * 100, 1) : 0;

        if ($overallAvg >= 80) {
            $kategoriKeseluruhan = 'Tinggi';
        } elseif ($overallAvg >= 60) {
            $kategoriKeseluruhan = 'Sedang';
        } elseif ($overallAvg >= 40) {
            $kategoriKeseluruhan = 'Rendah';
        } elseif ($overallAvg > 0) {
            $kategoriKeseluruhan = 'Tidak Tercapai';
        } else {
            $kategoriKeseluruhan = 'Belum Ada Isian Nilai';
        }

        // Distribusi Ketercapaian Mahasiswa per Skala Predikat
        $mhsTinggi = 0;
        $mhsSedang = 0;
        $mhsRendah = 0;
        $mhsTidakTercapai = 0;
        $mhsPerluPerhatian = [];

        $mkAgg = [];
        $compAgg = [
            'Tugas' => 0,
            'UAS' => 0,
            'Kuiz' => 0,
            'UTS' => 0,
            'Praktik' => 0,
            'Kehadiran' => 0,
            'MBKM' => 0,
        ];

        foreach ($searchResults as $mhs) {
            $takenCpls = [];
            $failedCpls = [];

            foreach ($mhs['cpl'] ?? [] as $kodeCpl => $rawVal) {
                $score = (float) $rawVal;
                if ($score > 0) {
                    $takenCpls[$kodeCpl] = $score;
                    if ($score < 40) {
                        $failedCpls[] = [
                            'kode_cpl' => $kodeCpl,
                            'nilai' => round($score, 2),
                        ];
                    }
                }
            }

            $failedMkDetails = $mhs['failed_mk_details'] ?? [];
            foreach ($failedMkDetails as $fmk) {
                $kMk = $fmk['kode_mk'];
                if (! isset($mkAgg[$kMk])) {
                    $mkAgg[$kMk] = [
                        'kode_mk' => $kMk,
                        'nama_mk' => $fmk['nama_mk'],
                        'count_na_failed' => 0,
                        'count_comp_failed' => 0,
                        'components' => [],
                    ];
                }
                if ($fmk['nilai_akhir'] < 40) {
                    $mkAgg[$kMk]['count_na_failed']++;
                }
                foreach ($fmk['failed_components'] as $fc) {
                    $cName = $fc['komponen'];
                    $mkAgg[$kMk]['count_comp_failed']++;
                    if (! isset($mkAgg[$kMk]['components'][$cName])) {
                        $mkAgg[$kMk]['components'][$cName] = 0;
                    }
                    $mkAgg[$kMk]['components'][$cName]++;
                    if (isset($compAgg[$cName])) {
                        $compAgg[$cName]++;
                    }
                }
            }

            if (count($takenCpls) > 0) {
                $mhsAvg = array_sum($takenCpls) / count($takenCpls);
                if ($mhsAvg >= 80) {
                    $mhsTinggi++;
                } elseif ($mhsAvg >= 60) {
                    $mhsSedang++;
                } elseif ($mhsAvg >= 40) {
                    $mhsRendah++;
                } else {
                    $mhsTidakTercapai++;
                }

                // Fokus pendampingan/remedi HANYA jika ada CPL terambil yang bernilai Tidak Tercapai (< 40)
                if (count($failedCpls) > 0) {
                    $mhsPerluPerhatian[] = [
                        'nim' => $mhs['nim'],
                        'nama' => $mhs['nama'],
                        'prodi' => $mhs['prodi'] ?? null,
                        'rata_rata_cpl' => round($mhsAvg, 2),
                        'cpl_terambil_count' => count($takenCpls),
                        'failed_cpls' => $failedCpls,
                        'failed_mk_details' => $failedMkDetails,
                        'catatan' => 'Perlu remedi pada '.count($failedCpls).' CPL terambil (< 40).',
                    ];
                }
            }
        }

        uasort($mkAgg, fn ($a, $b) => ($b['count_na_failed'] * 10 + $b['count_comp_failed']) <=> ($a['count_na_failed'] * 10 + $a['count_comp_failed']));
        arsort($compAgg);

        $unachievedSummary = [
            'top_failed_mk' => array_values(array_slice($mkAgg, 0, 8)),
            'top_failed_components' => array_filter($compAgg, fn ($v) => $v > 0),
        ];

        // Rencana Tindak Lanjut (RTL) Rekomendasi
        $rtl = [];

        if ($cplTerendah && $cplTerendah['rata_rata'] < 40) {
            $rtl[] = [
                'prioritas' => 'Tinggi',
                'aspek' => 'Perbaikan Pembelajaran untuk '.$cplTerendah['kode_cpl'],
                'tindakan' => 'Lakukan re-evaluasi metode pengajaran dan bobot asesmen mata kuliah pendukung '.$cplTerendah['kode_cpl'].'. Sediakan kelas tutorial/remedi bagi mahasiswa.',
                'target' => 'Meningkatkan rerata '.$cplTerendah['kode_cpl'].' hingga minimal 40 pada semester berikutnya.',
            ];
        } else {
            $rtl[] = [
                'prioritas' => 'Sedang',
                'aspek' => 'Penguatan Capaian Pembelajaran Utama',
                'tindakan' => 'Pertahankan konsistensi integrasi soal berbasis Problem Based Learning (PBL) dan Case Method pada Mata Kuliah Inti.',
                'target' => 'Menjaga ketercapaian seluruh CPL di atas target minimal 40.',
            ];
        }

        if (count($mhsPerluPerhatian) > 0) {
            $rtl[] = [
                'prioritas' => 'Tinggi',
                'aspek' => 'Pendampingan Akademik Mahasiswa (Remedial & Mentoring)',
                'tindakan' => 'Menginstruksikan Dosen Pembimbing Akademik (DPA) untuk melakukan bimbingan khusus kepada '.count($mhsPerluPerhatian).' mahasiswa yang belum memenuhi batas tuntas CPL.',
                'target' => 'Seluruh mahasiswa yang perlu perhatian mendapatkan remedi/asistensi.',
            ];
        }

        $rtl[] = [
            'prioritas' => 'Berkala',
            'aspek' => 'Review Kurikulum & Peta CPL-CPMK',
            'tindakan' => 'Melakukan pengkajian berkala pada Rencana Pembelajaran Semester (RPS) dan instrumen penilaian agar tetap relevan dengan Standar Nasional Pendidikan Tinggi (SN-Dikti).',
            'target' => 'Terwujudnya kurikulum OBE yang dinamis dan terakreditasi unggul.',
        ];

        return [
            'summary' => [
                'total_mahasiswa' => $totalMhs,
                'total_cpl' => $totalCpl,
                'rata_rata_keseluruhan' => $overallAvg,
                'cpl_tertinggi' => $cplTertinggi,
                'cpl_terendah' => $cplTerendah,
                'tuntas_cpl_count' => $tuntasCplCount,
                'persentase_kelulusan_cpl' => $persentaseKelulusanCpl,
                'kategori_keseluruhan' => $kategoriKeseluruhan,
                'is_partial_scope' => $isPartialScope,
                'scope_note' => $scopeNote,
            ],
            'details' => $details,
            'distribusi_mhs' => [
                'tinggi' => [
                    'count' => $mhsTinggi,
                    'percent' => $totalMhs > 0 ? round(($mhsTinggi / $totalMhs) * 100, 1) : 0,
                ],
                'sedang' => [
                    'count' => $mhsSedang,
                    'percent' => $totalMhs > 0 ? round(($mhsSedang / $totalMhs) * 100, 1) : 0,
                ],
                'rendah' => [
                    'count' => $mhsRendah,
                    'percent' => $totalMhs > 0 ? round(($mhsRendah / $totalMhs) * 100, 1) : 0,
                ],
                'tidak_tercapai' => [
                    'count' => $mhsTidakTercapai,
                    'percent' => $totalMhs > 0 ? round(($mhsTidakTercapai / $totalMhs) * 100, 1) : 0,
                ],
            ],
            'mhs_perlu_perhatian' => $mhsPerluPerhatian,
            'unachieved_summary' => $unachievedSummary,
            'rencana_tindak_lanjut' => $rtl,
        ];
    }

    /**
     * Menghasilkan analisis terperinci untuk 1 CPL spesifik yang dipilih.
     *
     * @param  object|null  $cpl
     * @param  iterable  $komponenPenilaian
     */
    public function generateSingleCplAnalysis($cpl, $komponenPenilaian, array $mahasiswaList): array
    {
        $totalMhs = count($mahasiswaList);
        $kodeCpl = $cpl->kode_cpl ?? '-';
        $deskripsiCpl = $cpl->deskripsi_cpl ?? '-';

        if ($totalMhs === 0) {
            return [
                'summary' => [
                    'kode_cpl' => $kodeCpl,
                    'deskripsi_cpl' => $deskripsiCpl,
                    'total_mahasiswa' => 0,
                    'total_evaluasi' => 0,
                    'rata_rata' => 0,
                    'tuntas_count' => 0,
                    'tuntas_percent' => 0,
                    'kategori' => 'Belum Ada Data',
                    'badge_class' => 'bg-slate-100 text-slate-600 border-slate-300',
                    'rekomendasi' => 'Belum ada data mahasiswa untuk dievaluasi.',
                    'mhs_tertinggi' => null,
                    'mhs_terendah' => null,
                ],
                'cpmk_details' => [],
                'mhs_remedi' => [],
                'rencana_tindak_lanjut' => [],
            ];
        }

        // Hitung statistik skor mahasiswa untuk CPL terpilih ini
        $validScoresMhs = [];
        $mhsTertinggi = null;
        $mhsTerendah = null;
        $mhsRemedi = [];

        foreach ($mahasiswaList as $mhs) {
            $score = (float) ($mhs['nilai_akhir'] ?? 0);
            if ($score > 0) {
                $validScoresMhs[] = $score;

                if ($mhsTertinggi === null || $score > (float) $mhsTertinggi['nilai_akhir']) {
                    $mhsTertinggi = $mhs;
                }
                if ($mhsTerendah === null || $score < (float) $mhsTerendah['nilai_akhir']) {
                    $mhsTerendah = $mhs;
                }

                // Cek jika mahasiswa membutuhkan remedi untuk CPL ini (< 40)
                if ($score < 40) {
                    // Cari CPMK mana saja yang skornya < 40
                    $failedCpmks = [];
                    foreach ($mhs['items'] ?? [] as $idx => $item) {
                        $cpmkScore = (float) ($item['skor'] ?? 0);
                        if ($cpmkScore < 40 && isset($komponenPenilaian[$idx])) {
                            $kp = $komponenPenilaian[$idx];
                            $failedCpmks[] = [
                                'kode_mk' => $kp->kode_mk,
                                'nama_mk' => $kp->mataKuliah->nama_mk ?? $kp->kode_mk,
                                'kode_cpmk' => $kp->kode_cpmk,
                                'skor' => $cpmkScore,
                            ];
                        }
                    }

                    $mhsRemedi[] = [
                        'nim' => $mhs['nim'],
                        'nama' => $mhs['nama'],
                        'nilai_akhir' => $score,
                        'predikat' => $mhs['predikat'],
                        'failed_cpmks' => $failedCpmks,
                        'catatan' => 'Memerlukan pendampingan remedi pada CPL '.$kodeCpl,
                    ];
                }
            }
        }

        $evaluatedMhsCount = count($validScoresMhs);
        $avgScore = $evaluatedMhsCount > 0 ? round(array_sum($validScoresMhs) / $evaluatedMhsCount, 2) : 0;
        $tuntasCount = count(array_filter($validScoresMhs, fn ($s) => $s >= 40));
        $tuntasPercent = $evaluatedMhsCount > 0 ? round(($tuntasCount / $evaluatedMhsCount) * 100, 1) : 0;

        if ($avgScore >= 80) {
            $kategori = 'Tinggi';
            $badgeClass = 'bg-emerald-100 text-emerald-800 border-emerald-300';
            $rekomendasi = 'Ketercapaian CPL sangat memuaskan. Pertahankan metode pengajaran dan kembangkan materi kasus kompleks.';
        } elseif ($avgScore >= 60) {
            $kategori = 'Sedang';
            $badgeClass = 'bg-blue-100 text-blue-800 border-blue-300';
            $rekomendasi = 'Ketercapaian CPL baik. Pertahankan performa pengajaran dan variasikan latihan studi kasus.';
        } elseif ($avgScore >= 40) {
            $kategori = 'Rendah';
            $badgeClass = 'bg-amber-100 text-amber-800 border-amber-300';
            $rekomendasi = 'Ketercapaian CPL berada pada kategori Rendah (40 - 59). Disarankan asistensi tugas formatif & pendampingan belajar.';
        } elseif ($avgScore > 0) {
            $kategori = 'Tidak Tercapai';
            $badgeClass = 'bg-rose-100 text-rose-800 border-rose-300';
            $rekomendasi = '⚠️ Capaian Tidak Tercapai (< 40). Diperlukan remedi pembelajaran dan evaluasi soal asesmen.';
        } else {
            $kategori = 'Belum Ada Isian Nilai';
            $badgeClass = 'bg-slate-100 text-slate-600 border-slate-300';
            $rekomendasi = 'Belum ada data nilai mahasiswa untuk CPL ini.';
        }

        // Rincian Analisis Per CPMK & Mata Kuliah Pendukung CPL
        $cpmkDetails = [];
        $totalSkorMaks = $komponenPenilaian->sum(fn ($kp) => $kp->mbkm + $kp->kehadiran + $kp->tugas + $kp->quiz + $kp->uts + $kp->uas + $kp->praktik);

        foreach ($komponenPenilaian as $idx => $kp) {
            $cpmkScores = [];
            foreach ($mahasiswaList as $mhs) {
                $itemScore = (float) ($mhs['items'][$idx]['skor'] ?? 0);
                if ($itemScore > 0) {
                    $cpmkScores[] = $itemScore;
                }
            }

            $cpmkEvaluated = count($cpmkScores);
            $cpmkAvg = $cpmkEvaluated > 0 ? round(array_sum($cpmkScores) / $cpmkEvaluated, 2) : 0;
            $cpmkTuntas = count(array_filter($cpmkScores, fn ($s) => $s >= 60));
            $cpmkTuntasPct = $cpmkEvaluated > 0 ? round(($cpmkTuntas / $cpmkEvaluated) * 100, 1) : 0;

            $skorRow = ($kp->mbkm + $kp->kehadiran + $kp->tugas + $kp->quiz + $kp->uts + $kp->uas + $kp->praktik);
            $bobotPct = $totalSkorMaks > 0 ? round(($skorRow / $totalSkorMaks) * 100, 1) : 0;

            $cpmkDetails[] = [
                'kode_mk' => $kp->kode_mk,
                'nama_mk' => $kp->mataKuliah->nama_mk ?? $kp->kode_mk,
                'kode_cpmk' => $kp->kode_cpmk,
                'skor_maks' => $skorRow,
                'bobot_kontribusi' => $bobotPct,
                'rata_rata_skor' => $cpmkAvg,
                'mhs_tuntas_count' => $cpmkTuntas,
                'mhs_total_evaluasi' => $cpmkEvaluated,
                'mhs_tuntas_percent' => $cpmkTuntasPct,
                'evaluasi' => $cpmkAvg >= 75 ? 'Pengajaran Efektif' : ($cpmkAvg >= 60 ? 'Cukup Sesuai Target' : '⚠️ Perlu Evaluasi Bobot Soal/Metode'),
            ];
        }

        // Matriks Rencana Tindak Lanjut (RTL) Spesifik CPL Terpilih
        $rtl = [];
        if ($avgScore < 60 && $evaluatedMhsCount > 0) {
            $rtl[] = [
                'prioritas' => 'Tinggi',
                'aspek' => 'Perbaikan Pembelajaran CPL '.$kodeCpl,
                'tindakan' => 'Lakukan evaluasi ulang metode pengajaran dan kesesuaian soal Ujian/Tugas pada mata kuliah pendukung CPL '.$kodeCpl.'.',
                'target' => 'Meningkatkan rerata CPL '.$kodeCpl.' hingga minimal 60.',
            ];
        }

        if (count($mhsRemedi) > 0) {
            $rtl[] = [
                'prioritas' => 'Tinggi',
                'aspek' => 'Pelaksanaan Remedi & Asistensi Mahasiswa',
                'tindakan' => 'Menginstruksikan Dosen Pengampu MK untuk menyelenggarakan remedi tugas/ujian khusus bagi '.count($mhsRemedi).' mahasiswa yang belum tuntas.',
                'target' => '100% mahasiswa terdaftar remedi memperoleh pendampingan.',
            ];
        }

        $rtl[] = [
            'prioritas' => 'Berkala',
            'aspek' => 'Monitoring Mutu Asesmen CPL '.$kodeCpl,
            'tindakan' => 'Meninjau secara berkala rubrik penilaian dan portofolio CPMK pendukung CPL '.$kodeCpl.' menjelang audit mutu internal.',
            'target' => 'Peningkatan konsistensi instrumen asesmen SN-Dikti.',
        ];

        return [
            'summary' => [
                'kode_cpl' => $kodeCpl,
                'deskripsi_cpl' => $deskripsiCpl,
                'total_mahasiswa' => $totalMhs,
                'total_evaluasi' => $evaluatedMhsCount,
                'rata_rata' => $avgScore,
                'tuntas_count' => $tuntasCount,
                'tuntas_percent' => $tuntasPercent,
                'kategori' => $kategori,
                'badge_class' => $badgeClass,
                'rekomendasi' => $rekomendasi,
                'mhs_tertinggi' => $mhsTertinggi,
                'mhs_terendah' => $mhsTerendah,
            ],
            'cpmk_details' => $cpmkDetails,
            'mhs_remedi' => $mhsRemedi,
            'rencana_tindak_lanjut' => $rtl,
        ];
    }
}
