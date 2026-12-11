<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Cek Kelengkapan Dokumen RPS</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #333;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .header h2 {
            margin: 0;
            font-size: 14px;
            text-transform: uppercase;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .info-table td {
            padding: 4px 0;
            vertical-align: top;
        }
        .info-table td.label {
            width: 25%;
            font-weight: bold;
        }
        .info-table td.colon {
            width: 2%;
        }
        .main-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .main-table th, .main-table td {
            border: 1px solid #000;
            padding: 6px 8px;
            vertical-align: middle;
        }
        .main-table th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-align: center;
        }
        .text-center {
            text-align: center;
        }
        .font-bold {
            font-weight: bold;
        }
        .check-mark {
            font-family: DejaVu Sans, sans-serif;
            font-size: 14px;
            color: #000;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ strtoupper(config('simpobe.institution.university_name', 'Universitas Darwan Ali')) }}</h2>
        <div style="font-weight: bold; margin-top: 5px;">CEK KELENGKAPAN DOKUMEN RENCANA PEMBELAJARAN SEMESTER (RPS)</div>
    </div>

@php
    $prodi = $prodi ?? \App\Models\Prodi::current();
    $rawProdiName = $prodi?->nama_prodi ?? 'S1 Informatika';
    $displayProdiName = (preg_match('/D4\s+Keperawatan Anestesiologi/i', $rawProdiName))
        ? trim(preg_replace('/\bD4\s+/i', '', $rawProdiName))
        : $rawProdiName;
@endphp
    <table class="info-table">
        <tr>
            <td class="label">Mata Kuliah</td>
            <td class="colon">:</td>
            <td>{{ $rps->mataKuliah?->nama_mk }} ({{ $rps->kode_mk }})</td>
        </tr>
        <tr>
            <td class="label">Program Studi</td>
            <td class="colon">:</td>
            <td>{{ $displayProdiName ?: ($prodi?->nama_prodi ?? '-') }}</td>
        </tr>
        <tr>
            <td class="label">Tahun Ajaran</td>
            <td class="colon">:</td>
            <td>{{ $rps->tahun_ajaran }}</td>
        </tr>
        <tr>
            <td class="label">Dosen Koordinator</td>
            <td class="colon">:</td>
            <td>{{ $rps->koordinator?->name }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Dibuat</td>
            <td class="colon">:</td>
            <td>{{ $tglDibuat }}</td>
        </tr>
    </table>

    <table class="main-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 6%;">No</th>
                <th rowspan="2">Aspek</th>
                <th colspan="2" style="width: 24%;">Kelengkapan</th>
            </tr>
            <tr>
                <th style="width: 12%;">Sesuai</th>
                <th style="width: 12%;">Tidak Sesuai</th>
            </tr>
        </thead>
        <tbody>
            <tr class="font-bold" style="background-color: #fafafa;">
                <td class="text-center">A.</td>
                <td colspan="3">Kelengkapan komponen PPP/RPS:</td>
            </tr>

            @php
                $aspects = [
                    '1' => ['Cover', $details['cover']],
                    '2' => ['Visi dan Misi Universitas', $details['visiMisiUniv']],
                    '3' => ['Visi dan Misi Fakultas', $details['visiMisiFak']],
                    '4' => ['Visi dan Misi Program Studi', $details['visiMisiProdi']],
                    '5' => ['Identitas Mata Kuliah', $details['identitasMk']],
                    '6' => ['Pengesahan', $details['pengesahan']],
                ];
            @endphp

            @foreach($aspects as $num => $data)
                <tr>
                    <td class="text-center font-bold">{{ $num }}</td>
                    <td>{{ $data[0] }}</td>
                    <td class="text-center check-mark">
                        @if($data[1])
                            &#10003;
                        @endif
                    </td>
                    <td class="text-center check-mark">
                        @if(!$data[1])
                            &#10007;
                        @endif
                    </td>
                </tr>
            @endforeach

            <tr>
                <td class="text-center font-bold">7</td>
                <td class="font-bold">Capaian Pembelajaran:</td>
                <td class="text-center check-mark">
                    @if($details['cpl'] && $details['cpmk'] && $details['subCpmk'] && $details['korelasi'])
                        &#10003;
                    @endif
                </td>
                <td class="text-center check-mark">
                    @if(!($details['cpl'] && $details['cpmk'] && $details['subCpmk'] && $details['korelasi']))
                        &#10007;
                    @endif
                </td>
            </tr>

            @php
                $subAspects = [
                    'a' => ['Capaian Pembelajaran Lulusan (CPL)', $details['cpl']],
                    'b' => ['Capaian Pembelajaran Mata Kuliah (CPMK)', $details['cpmk']],
                    'c' => ['Kemampuan Akhir Tiap Tahapan Belajar (Sub-CPMK)', $details['subCpmk']],
                    'd' => ['Korelasi CPMK terhadap CPL', $details['korelasi']],
                ];
            @endphp

            @foreach($subAspects as $letter => $data)
                <tr>
                    <td></td>
                    <td style="padding-left: 20px; color: #555;">{{ $letter }}. &nbsp; {{ $data[0] }}</td>
                    <td class="text-center check-mark">
                        @if($data[1])
                            &#10003;
                        @endif
                    </td>
                    <td class="text-center check-mark">
                        @if(!$data[1])
                            &#10007;
                        @endif
                    </td>
                </tr>
            @endforeach

            @php
                $aspectsPart2 = [
                    '8' => ['Penilaian', $details['penilaian']],
                    '9' => ['Deskripsi Mata Kuliah', $details['deskripsi']],
                    '10' => ['Uraian Bahan Kajian (Materi Pembelajaran)', $details['bahanKajian']],
                    '11' => ['Pustaka', $details['pustaka']],
                    '12' => ['Daftar Dosen Pengampu', $details['dosen']],
                    '13' => ['Rancangan Pembelajaran Semester (waktu pembelajaran; sub-CPMK; indikator; metode penilaian; metode pembelajaran; pengalaman belajar mahasiswa; pustaka; bobot penilaian (%); pengampu)', $details['rancangan']],
                    '14' => ['Rancangan Tugas (Tujuan, Uraian Tugas, Kriteria Penilaian dan Rubrik Penilaian)', $details['tugas']],
                    '15' => ['Rancangan Soal Ujian', $details['ujian']],
                ];
            @endphp

            @foreach($aspectsPart2 as $num => $data)
                <tr>
                    <td class="text-center font-bold">{{ $num }}</td>
                    <td>{{ $data[0] }}</td>
                    <td class="text-center check-mark">
                        @if($data[1])
                            &#10003;
                        @endif
                    </td>
                    <td class="text-center check-mark">
                        @if(!$data[1])
                            &#10007;
                        @endif
                    </td>
                </tr>
            @endforeach

            <tr style="border-top: 2px solid #000;">
                <td class="text-center font-bold">B.</td>
                <td class="font-bold">Koordinator melakukan pendistribusian RPS ke mahasiswa melalui SCALSA</td>
                <td class="text-center check-mark">
                    @if($rps->distribusi_scalsa)
                        &#10003;
                    @endif
                </td>
                <td class="text-center check-mark">
                    @if(!$rps->distribusi_scalsa)
                        &#10007;
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    <div style="margin-top: 40px; float: right; width: 45%; text-align: left;">
        <div>{{ config('simpobe.institution.city', 'Sampit') }}, {{ $tglPengesahan }}</div>
        <div style="font-weight: bold; margin-top: 5px;">Mengesahkan,</div>
        <div style="font-weight: bold;">Ketua Program Studi</div>
        <div style="height: 50px; line-height: 50px; margin-bottom: 5px;">
            @if(!empty($details['pengesahan']))
                <span style="font-size: 24pt; color: #10b981; font-family: DejaVu Sans, sans-serif; font-weight: bold;">&#x2714;</span>
            @else
                &nbsp;
            @endif
        </div>
        <div style="font-weight: bold; text-decoration: underline;">{{ $kaprodiName ?? '............................................' }}</div>
        @if($kaprodiNidn)
            <div>NIDN. {{ $kaprodiNidn }}</div>
        @endif
    </div>
</body>
</html>
