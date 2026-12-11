<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Analisis CPL - {{ $selected_cpl }}</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            line-height: 1.4;
            font-size: 10px;
            color: #000;
            margin: 0;
            padding: 10px;
        }

        .header {
            text-align: center;
            margin-bottom: 25px;
        }

        .header h1 {
            font-size: 18px;
            font-weight: bold;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .header p {
            font-size: 11px;
            margin: 5px 0 0 0;
            color: #4b5563;
        }

        .divider {
            height: 3px;
            background-color: #2563eb;
            width: 150px;
            margin: 8px auto 0 auto;
            border-radius: 2px;
        }

        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #1e3a8a;
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 4px;
            margin-top: 20px;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        th, td {
            border: 1px solid #9ca3af;
            padding: 6px;
            vertical-align: middle;
            text-align: center;
        }

        th {
            background-color: #f3f4f6;
            font-weight: bold;
        }

        .text-left {
            text-align: left;
        }

        .bg-blue-50 {
            background-color: #eff6ff;
        }

        .bg-green-50 {
            background-color: #f0fdf4;
        }

        .bg-gray-50 {
            background-color: #f9fafb;
        }

        .font-bold {
            font-weight: bold;
        }

        .predikat-tinggi {
            color: #15803d;
            font-weight: bold;
        }

        .predikat-sedang {
            color: #1d4ed8;
            font-weight: bold;
        }

        .predikat-rendah {
            color: #a16207;
            font-weight: bold;
        }

        .predikat-tidak {
            color: #b91c1c;
            font-weight: bold;
        }

        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>Laporan Analisis CPL ({{ $selected_cpl }})</h1>
        <p>Program Studi: {{ $prodi }} | Angkatan: {{ $angkatan }} @if(!empty($kelas)) | Kelas: {{ $kelas }} @endif | Kurikulum: {{ $kurikulum->nama_kurikulum ?? '-' }}</p>
        <div class="divider"></div>
        @if(config('simpobe.personal_mode'))
            <p style="margin-top: 8px; padding: 5px 8px; background: #fffbeb; border: 1px solid #fcd34d; color: #78350f; font-size: 9px;">
                <strong>Catatan Lingkup (Capaian CPL Parsial):</strong> Hasil analisis ini dihitung berdasarkan mata kuliah yang diampu dosen pada periode terpilih.
            </p>
        @endif
    </div>

    <div>
        <div class="section-title">I. Integrasi CPL dan CPMK (Struktur Bobot)</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 10%;">CPL</th>
                    <th>Nama Mata Kuliah</th>
                    <th style="width: 12%;">CPMK</th>
                    <th style="width: 6%;">MBKM</th>
                    <th style="width: 6%;">Part.</th>
                    <th style="width: 6%;">Obs.</th>
                    @if(($prodi ?? '') !== 'Profesi Ners')
                        <th style="width: 6%;">Quiz</th>
                    @endif
                    <th style="width: 6%;">{{ ($prodi ?? '') === 'Profesi Ners' ? 'Tulis' : 'UTS' }}</th>
                    @if(($prodi ?? '') !== 'Profesi Ners')
                        <th style="width: 6%;">UAS</th>
                    @endif
                    <th style="width: 6%;">Prak.</th>
                    <th style="width: 10%;" class="bg-blue-50">Skor Maks</th>
                    <th style="width: 10%;" class="bg-green-50">Bobot (%)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($komponen_penilaian as $kp)
                    @php 
                        $isNers = (($prodi ?? '') === 'Profesi Ners');
                        $skor_row = ($kp->mbkm + $kp->kehadiran + $kp->tugas + ($isNers ? 0 : $kp->quiz) + $kp->uts + ($isNers ? 0 : $kp->uas) + $kp->praktik);
                        $bobot_row = $total_skor_maks > 0 ? ($skor_row / $total_skor_maks) * 100 : 0;
                    @endphp
                    <tr>
                        <td class="font-bold">{{ $selected_cpl }}</td>
                        <td class="text-left">{{ $kp->mataKuliah->nama_mk ?? $kp->kode_mk }}</td>
                        <td class="font-bold">{{ $kp->kode_cpmk }}</td>
                        <td>{{ $kp->mbkm }}</td>
                        <td>{{ $kp->kehadiran }}</td>
                        <td>{{ $kp->tugas }}</td>
                        @if(!$isNers)
                            <td>{{ $kp->quiz }}</td>
                        @endif
                        <td>{{ $kp->uts }}</td>
                        @if(!$isNers)
                            <td>{{ $kp->uas }}</td>
                        @endif
                        <td>{{ $kp->praktik }}</td>
                        <td class="font-bold bg-blue-50">{{ $skor_row }}</td>
                        <td class="font-bold bg-green-50">{{ number_format($bobot_row, 1) }}%</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="font-bold" style="background-color: #f3f4f6;">
                    <td colspan="{{ ($prodi ?? '') === 'Profesi Ners' ? 8 : 10 }}" style="text-align: right; text-transform: uppercase;">Total Skor Maks & Bobot Kontribusi</td>
                    <td class="bg-blue-50">{{ $total_skor_maks }}</td>
                    <td class="bg-green-50">100%</td>
                </tr>
            </tfoot>
        </table>
    </div>

    @php
        $statsColors = [
            'Tinggi' => '#16a34a',
            'Sedang' => '#2563eb',
            'Rendah' => '#ca8a04',
            'Tidak Tercapai' => '#dc2626',
            'Belum Ditempuh' => '#64748b'
        ];

        // 1. Generate Radar Chart SVG for Predikat Distribution
        $radarSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="190">';
        $Xc = 150;
        $Yc = 95;
        $R = 65;
        $radarCats = ['Tinggi', 'Sedang', 'Rendah', 'Tidak Tercapai'];
        $numAxes = count($radarCats);

        // Grid lines
        foreach ([20, 40, 60, 80, 100] as $level) {
            $rRad = $R * ($level / 100);
            $pts = [];
            for ($i = 0; $i < $numAxes; $i++) {
                $angle = -pi() / 2 + ($i * 2 * pi() / $numAxes);
                $px = $Xc + $rRad * cos($angle);
                $py = $Yc + $rRad * sin($angle);
                $pts[] = "$px,$py";
            }
            $radarSvg .= '<polygon points="' . implode(' ', $pts) . '" fill="none" stroke="#cbd5e1" stroke-width="0.5" />';
        }

        // Axes and labels
        for ($i = 0; $i < $numAxes; $i++) {
            $angle = -pi() / 2 + ($i * 2 * pi() / $numAxes);
            $px = $Xc + $R * cos($angle);
            $py = $Yc + $R * sin($angle);
            $radarSvg .= '<line x1="' . $Xc . '" y1="' . $Yc . '" x2="' . $px . '" y2="' . $py . '" stroke="#cbd5e1" stroke-width="0.5" />';

            $lx = $Xc + ($R + 14) * cos($angle);
            $ly = $Yc + ($R + 8) * sin($angle);
            $anchor = cos($angle) > 0.1 ? 'start' : (cos($angle) < -0.1 ? 'end' : 'middle');
            $radarSvg .= '<text x="' . $lx . '" y="' . $ly . '" text-anchor="' . $anchor . '" font-family="Helvetica, Arial, sans-serif" font-size="8" font-weight="bold" fill="#334155">' . $radarCats[$i] . '</text>';
        }

        // Data Polygon
        $polyPts = [];
        $totalMhsForRadar = count($mahasiswa_list) > 0 ? count($mahasiswa_list) : 1;

        foreach ($radarCats as $idx => $rCat) {
            $cnt = $stats[$rCat] ?? 0;
            $pctVal = ($cnt / $totalMhsForRadar) * 100;
            $rRad = $R * ($pctVal / 100);
            $angle = -pi() / 2 + ($idx * 2 * pi() / $numAxes);
            $px = $Xc + $rRad * cos($angle);
            $py = $Yc + $rRad * sin($angle);
            $polyPts[] = "$px,$py";
        }
        $radarSvg .= '<polygon points="' . implode(' ', $polyPts) . '" fill="rgba(37, 99, 235, 0.2)" stroke="#2563eb" stroke-width="1.5" />';

        foreach ($radarCats as $idx => $rCat) {
            $cnt = $stats[$rCat] ?? 0;
            $pctVal = ($cnt / $totalMhsForRadar) * 100;
            $rRad = $R * ($pctVal / 100);
            $angle = -pi() / 2 + ($idx * 2 * pi() / $numAxes);
            $px = $Xc + $rRad * cos($angle);
            $py = $Yc + $rRad * sin($angle);
            $radarSvg .= '<circle cx="' . $px . '" cy="' . $py . '" r="3" fill="#2563eb" stroke="#ffffff" stroke-width="0.75" />';
        }
        $radarSvg .= '</svg>';

        // 2. Generate Bar Chart SVG for CPMK Average Scores
        $cpmkBarSvg = '';
        if (!empty($analisisData['cpmk_details']) && count($analisisData['cpmk_details']) > 0) {
            $cpmkList = $analisisData['cpmk_details'];
            $nCpmk = count($cpmkList);

            $cpmkBarSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="650" height="200">';
            $cpmkBarSvg .= '<rect width="100%" height="100%" fill="#ffffff" />';

            foreach ([0, 20, 40, 60, 80, 100] as $gVal) {
                $yPos = 160 - (140 * ($gVal / 100));
                $cpmkBarSvg .= '<line x1="35" y1="' . $yPos . '" x2="630" y2="' . $yPos . '" stroke="#e2e8f0" stroke-width="0.75" />';
                $cpmkBarSvg .= '<text x="30" y="' . ($yPos + 3) . '" text-anchor="end" font-family="Helvetica, Arial, sans-serif" font-size="8" fill="#64748b">' . $gVal . '</text>';
            }

            $tY = 160 - (140 * (40 / 100));
            $cpmkBarSvg .= '<line x1="35" y1="' . $tY . '" x2="630" y2="' . $tY . '" stroke="#dc2626" stroke-width="1.5" stroke-dasharray="3,3" />';
            $cpmkBarSvg .= '<text x="633" y="' . ($tY + 3) . '" text-anchor="start" font-family="Helvetica, Arial, sans-serif" font-size="8" font-weight="bold" fill="#dc2626">40</text>';

            $bw = min(35, max(15, (int) floor(560 / ($nCpmk * 2))));
            $totalBw = $nCpmk * $bw;
            $sp = ($nCpmk > 1) ? (585 - $totalBw) / ($nCpmk + 1) : 250;

            foreach ($cpmkList as $i => $cItem) {
                $scoreVal = (float) ($cItem['rata_rata_skor'] ?? 0);
                $hPos = 140 * ($scoreVal / 100);
                $bx = 35 + $sp + ($i * ($bw + $sp));
                $by = 160 - $hPos;
                $bColor = $scoreVal < 40 ? '#ef4444' : '#2563eb';

                $cpmkBarSvg .= '<rect x="' . $bx . '" y="' . $by . '" width="' . $bw . '" height="' . $hPos . '" fill="' . $bColor . '" rx="2" ry="2" />';
                $cpmkBarSvg .= '<text x="' . ($bx + $bw/2) . '" y="' . ($by - 4) . '" text-anchor="middle" font-family="Helvetica, Arial, sans-serif" font-size="8" font-weight="bold" fill="#1e293b">' . $scoreVal . '</text>';
                $cpmkBarSvg .= '<text x="' . ($bx + $bw/2) . '" y="175" text-anchor="middle" font-family="Helvetica, Arial, sans-serif" font-size="8" font-weight="bold" fill="#334155">' . $cItem['kode_cpmk'] . '</text>';
                $cpmkBarSvg .= '<text x="' . ($bx + $bw/2) . '" y="187" text-anchor="middle" font-family="Helvetica, Arial, sans-serif" font-size="7" fill="#64748b">' . substr($cItem['kode_mk'], 0, 8) . '</text>';
            }
            $cpmkBarSvg .= '</svg>';
        }
    @endphp

    <div style="margin-top: 20px; width: 100%;">
        <div style="width: 32%; float: left;">
            <div class="section-title">II. Predikat Ketercapaian</div>
            <table>
                <thead>
                    <tr>
                        <th>Rentang Skor</th>
                        <th>Predikat</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td>80 - 100</td><td class="predikat-tinggi" style="background-color: #f0fdf4;">Tinggi</td></tr>
                    <tr><td>60 - 79</td><td class="predikat-sedang" style="background-color: #eff6ff;">Sedang</td></tr>
                    <tr><td>40 - 59</td><td class="predikat-rendah" style="background-color: #fef9c3;">Rendah</td></tr>
                    <tr><td>0 - 39</td><td class="predikat-tidak" style="background-color: #fef2f2;">Tidak Tercapai</td></tr>
                </tbody>
            </table>
        </div>

        <div style="width: 33%; float: left; margin-left: 2%; text-align: center;">
            <div class="section-title">Radar Kompetensi CPL</div>
            <div style="margin-top: 5px;">
                {!! $radarSvg !!}
            </div>
        </div>

        <div style="width: 31%; float: right;">
            <div class="section-title">III. Rekapitulasi Statistik</div>
            <table>
                <thead>
                    <tr>
                        <th>Predikat</th>
                        <th>Jumlah Mhs</th>
                        <th>Persentase (%)</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $total_mhs = count($mahasiswa_list);
                    @endphp
                    @foreach($stats as $pred => $count)
                        @php
                            $pct = $total_mhs > 0 ? ($count / $total_mhs) * 100 : 0;
                        @endphp
                        <tr>
                            <td class="font-bold
                                @if($pred === 'Tinggi') predikat-tinggi
                                @elseif($pred === 'Sedang') predikat-sedang
                                @elseif($pred === 'Rendah') predikat-rendah
                                @elseif($pred === 'Belum Ditempuh') style="color: #64748b;"
                                @else predikat-tidak
                                @endif
                            ">{{ $pred }}</td>
                            <td>{{ $count }}</td>
                            <td>{{ number_format($pct, 1) }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="clear: both;"></div>
    </div>

    <div class="page-break"></div>

    <div class="header">
        <h1>Daftar Nilai Ketercapaian Mahasiswa</h1>
        <p>Program Studi: {{ $prodi }} | Angkatan: {{ $angkatan }} | CPL: {{ $selected_cpl }}</p>
        <div class="divider"></div>
        @if(config('simpobe.personal_mode'))
            <p style="margin-top: 8px; padding: 5px 8px; background: #fffbeb; border: 1px solid #fcd34d; color: #78350f; font-size: 9px;">
                <strong>Catatan Lingkup (Capaian CPL Parsial):</strong> Hasil analisis ini dihitung berdasarkan mata kuliah yang diampu dosen pada periode terpilih.
            </p>
        @endif
    </div>

    <div>
        <div class="section-title">IV. Nilai Ketercapaian Per Mahasiswa</div>
        <table>
            <thead>
                <tr>
                    <th rowspan="2" style="width: 12%;">NIM</th>
                    <th rowspan="2" style="width: 30%;">Nama Lengkap Mahasiswa</th>
                    <th colspan="{{ count($komponen_penilaian) }}">Detail Penilaian Per MK & CPMK</th>
                    <th rowspan="2" style="width: 10%;" class="bg-blue-50">Nilai Akhir</th>
                    <th rowspan="2" style="width: 12%;">Hasil Capaian</th>
                </tr>
                <tr style="background-color: #f9fafb;">
                    @foreach($komponen_penilaian as $kp)
                        <th style="font-size: 8px; font-weight: normal; padding: 4px;">
                            {{ $kp->kode_mk }}<br><b>({{ $kp->kode_cpmk }})</b>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($mahasiswa_list as $m)
                    <tr>
                        <td style="font-family: monospace;">{{ $m['nim'] }}</td>
                        <td class="text-left" style="text-transform: uppercase;">{{ $m['nama'] }}</td>
                        @foreach($m['items'] as $item)
                            <td style="font-family: monospace; {{ (float)$item['skor'] === 0.0 ? 'color: #9ca3af;' : '' }}">
                                {{ (float)$item['skor'] === 0.0 ? '-' : $item['skor'] }}
                            </td>
                        @endforeach
                        <td class="font-bold bg-blue-50">
                            {{ $m['predikat'] === 'Belum Ditempuh' ? '-' : $m['nilai_akhir'] }}
                        </td>
                        <td class="font-bold">
                            @if($m['predikat'] === 'Tinggi')
                                <span class="predikat-tinggi">Tinggi</span>
                            @elseif($m['predikat'] === 'Sedang')
                                <span class="predikat-sedang">Sedang</span>
                            @elseif($m['predikat'] === 'Rendah')
                                <span class="predikat-rendah">Rendah</span>
                            @elseif($m['predikat'] === 'Belum Ditempuh')
                                <span style="color: #6b7280; font-style: italic; font-weight: normal;">Belum Ditempuh</span>
                            @else
                                <span class="predikat-tidak">Tidak Tercapai</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if(!empty($analisisData['summary']))
        <div style="page-break-before: always; margin-top: 15px;">
            <div class="section-title">V. Analisis Ketercapaian & Evaluasi Mutu {{ $selected_cpl }}</div>
            
            <table style="width: 100%; margin-bottom: 15px;">
                <tr style="background-color: #f8fafc;">
                    <td style="width: 25%; font-weight: bold; text-align: left; padding: 6px;">Rata-Rata Nilai CPL:</td>
                    <td style="width: 25%; font-weight: bold; text-align: center; color: #1e40af; padding: 6px;">{{ $analisisData['summary']['rata_rata'] }} / 100</td>
                    <td style="width: 25%; font-weight: bold; text-align: left; padding: 6px;">Ketuntasan Mahasiswa (≥40):</td>
                    <td style="width: 25%; font-weight: bold; text-align: center; color: #166534; padding: 6px;">
                        {{ $analisisData['summary']['tuntas_count'] }} / {{ $analisisData['summary']['total_evaluasi'] }} Mhs ({{ $analisisData['summary']['tuntas_percent'] }}%)
                    </td>
                </tr>
                <tr>
                    <td style="font-weight: bold; text-align: left; padding: 6px;">Status Ketercapaian:</td>
                    <td style="text-align: center; font-weight: bold; padding: 6px;">{{ $analisisData['summary']['kategori'] }}</td>
                    <td style="font-weight: bold; text-align: left; padding: 6px;">Mahasiswa Perlu Remedi:</td>
                    <td style="text-align: center; color: #991b1b; font-weight: bold; padding: 6px;">{{ count($analisisData['mhs_remedi']) }} Mahasiswa</td>
                </tr>
            </table>

            @if(!empty($cpmkBarSvg))
                <div style="font-weight: bold; margin-bottom: 5px; color: #1e3a8a; text-align: center;">Grafik Rerata Nilai CPMK Pendukung {{ $selected_cpl }} (%)</div>
                <div style="text-align: center; margin-bottom: 15px;">
                    {!! $cpmkBarSvg !!}
                </div>
            @endif

            <div style="font-weight: bold; margin-bottom: 5px; color: #1e3a8a;">Tabel Analisis Rinci Mata Kuliah & CPMK Pendukung {{ $selected_cpl }}:</div>
            <table>
                <thead>
                    <tr style="background-color: #f1f5f9;">
                        <th style="width: 30%; text-align: left;">Nama Mata Kuliah</th>
                        <th style="width: 12%;">Kode CPMK</th>
                        <th style="width: 13%;">Bobot CPL (%)</th>
                        <th style="width: 12%;">Rerata CPMK</th>
                        <th style="width: 15%;">Ketuntasan (≥40)</th>
                        <th style="width: 18%; text-align: left;">Evaluasi Mutu Asesmen</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($analisisData['cpmk_details'] as $cDetail)
                        <tr>
                            <td style="text-align: left;">{{ $cDetail['nama_mk'] }} ({{ $cDetail['kode_mk'] }})</td>
                            <td style="font-weight: bold; font-family: monospace;">{{ $cDetail['kode_cpmk'] }}</td>
                            <td style="font-weight: bold;" class="bg-green-50">{{ $cDetail['bobot_kontribusi'] }}%</td>
                            <td style="font-weight: bold;" class="{{ $cDetail['rata_rata_skor'] < 40 ? 'predikat-tidak' : '' }}">{{ $cDetail['rata_rata_skor'] }}</td>
                            <td>{{ $cDetail['mhs_tuntas_count'] }} / {{ $cDetail['mhs_total_evaluasi'] }} ({{ $cDetail['mhs_tuntas_percent'] }}%)</td>
                            <td style="text-align: left; font-style: italic;">{{ $cDetail['evaluasi'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if(count($analisisData['mhs_remedi']) > 0)
                <div style="font-weight: bold; margin-top: 10px; margin-bottom: 5px; color: #991b1b;">Daftar Mahasiswa Memerlukan Remedi CPL {{ $selected_cpl }} ({{ count($analisisData['mhs_remedi']) }} Mahasiswa):</div>
                <table>
                    <thead>
                        <tr style="background-color: #fef2f2;">
                            <th style="width: 5%;">No</th>
                            <th style="width: 15%;">NIM</th>
                            <th style="width: 25%; text-align: left;">Nama Mahasiswa</th>
                            <th style="width: 15%;">Nilai CPL</th>
                            <th style="width: 25%; text-align: left;">CPMK Terkendala (<40)</th>
                            <th style="width: 15%; text-align: left;">Status Remedi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($analisisData['mhs_remedi'] as $idx => $mRem)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td style="font-family: monospace; font-weight: bold;">{{ $mRem['nim'] }}</td>
                                <td style="text-align: left; text-transform: uppercase;">{{ $mRem['nama'] }}</td>
                                <td style="font-family: monospace; font-weight: bold; color: #dc2626;">{{ $mRem['nilai_akhir'] }}</td>
                                <td style="text-align: left; color: #dc2626;">
                                    @foreach($mRem['failed_cpmks'] as $fc)
                                        <span style="font-weight: bold; font-family: monospace;">{{ $fc['kode_cpmk'] }}: {{ $fc['skor'] }}</span>{{ !$loop->last ? ', ' : '' }}
                                    @endforeach
                                </td>
                                <td style="text-align: left; font-style: italic;">{{ $mRem['catatan'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <div style="font-weight: bold; margin-top: 10px; margin-bottom: 5px; color: #1e3a8a;">Matriks Rencana Tindak Lanjut (RTL) Mutu Asesmen {{ $selected_cpl }}:</div>
            <table>
                <thead>
                    <tr style="background-color: #f1f5f9;">
                        <th style="width: 12%;">Prioritas</th>
                        <th style="width: 25%; text-align: left;">Aspek Evaluasi</th>
                        <th style="width: 40%; text-align: left;">Rencana Tindakan</th>
                        <th style="width: 23%; text-align: left;">Target Output</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($analisisData['rencana_tindak_lanjut'] as $rtl)
                        <tr>
                            <td style="font-weight: bold;">{{ $rtl['prioritas'] }}</td>
                            <td style="text-align: left; font-weight: bold;">{{ $rtl['aspek'] }}</td>
                            <td style="text-align: left;">{{ $rtl['tindakan'] }}</td>
                            <td style="text-align: left; color: #166534; font-weight: bold;">{{ $rtl['target'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <table style="width: 100%; border: none; margin-top: 40px;" class="no-border">
        <tr style="border: none;">
            <td style="width: 60%; border: none; text-align: left;"></td>
            <td style="width: 40%; border: none; text-align: center; font-size: 11px;">
                <p>Dicetak Pada: {{ date('d F Y') }}</p>
                <p style="margin-top: 5px;">Ketua Program Studi {{ $prodi }},</p>
                <div style="height: 60px;"></div>
                <p style="font-weight: bold; text-decoration: underline; text-transform: uppercase; margin-bottom: 2px;">
                    @if($kaprodi)
                        {{ ($kaprodi->profil->gelar_depan ? $kaprodi->profil->gelar_depan . ' ' : '') . $kaprodi->name . ($kaprodi->profil->gelar_belakang ? ', ' . $kaprodi->profil->gelar_belakang : '') }}
                    @else
                        ( __________________________ )
                    @endif
                </p>
                <p style="margin: 0;">NIDN. {{ $kaprodi->profil->nidn ?? '..........................' }}</p>
            </td>
        </tr>
    </table>

</body>
</html>
