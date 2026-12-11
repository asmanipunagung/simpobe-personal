<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>RPS - {{ $rps->mataKuliah->nama_mk ?? 'Mata Kuliah' }}</title>
@php
    $logoFile = $siteSetting?->university_logo;
    $logoPath = $logoFile ? public_path('img/'.$logoFile) : null;
    if (! $logoPath || ! file_exists($logoPath)) {
        $logoPath = public_path('img/simpobe.png');
    }
    if (! file_exists($logoPath)) {
        $pngFiles = glob(public_path('img/*.png'));
        if (! empty($pngFiles)) {
            $logoPath = $pngFiles[0];
        }
    }
    if (!empty($isManual)) {
        $logoSrc = ($logoPath && file_exists($logoPath))
            ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
            : ($logoFile ? asset('img/'.$logoFile) : asset('img/simpobe.png'));
    } else {
        $logoSrc = ($logoPath && file_exists($logoPath)) ? $logoPath : public_path('img/'.$logoFile);
    }
    if (! function_exists('formatDosenWithGelar')) {
        function formatDosenWithGelar($dosenInput): string
        {
            if (is_object($dosenInput) && isset($dosenInput->name)) {
                $u = $dosenInput;
            } elseif (is_numeric($dosenInput) && (int) $dosenInput > 0) {
                $u = \App\Models\User::with('profil')->find((int) $dosenInput);
            } elseif (is_string($dosenInput) && trim($dosenInput) !== '') {
                $u = \App\Models\User::with('profil')->where('name', trim($dosenInput))->first();
            } else {
                $u = null;
            }

            if ($u) {
                $gelarDepan = $u->profil?->gelar_depan ? trim($u->profil->gelar_depan).' ' : '';
                $gelarBelakang = $u->profil?->gelar_belakang ? ', '.trim($u->profil->gelar_belakang) : '';

                return trim($gelarDepan.$u->name.$gelarBelakang);
            }

            return is_string($dosenInput) ? trim($dosenInput) : '';
        }
    }

    $koordinatorUser = $rps->koordinator;
    $koordinatorName = $koordinatorUser ? formatDosenWithGelar($koordinatorUser) : '-';
    $prodi = $prodi ?? \App\Models\Prodi::current();
    $fakultas = $prodi?->fakultas ?? \App\Models\Fakultas::current();
    $rawProdiName = $prodi?->nama_prodi ?? 'S1 Informatika';
    $displayProdiName = (preg_match('/D4\s+Keperawatan Anestesiologi/i', $rawProdiName))
        ? trim(preg_replace('/\bD4\s+/i', '', $rawProdiName))
        : $rawProdiName;
@endphp
@if(!empty($isManual))
    <style>
        body {
            background-color: #f3f4f6 !important;
            margin: 0 !important;
            padding: 20px 0 !important;
            font-family: 'Times New Roman', Times, serif;
        }

        .paper-container {
            width: 297mm;
            max-width: 95vw;
            margin: 0 auto;
            box-sizing: border-box;
        }

        /* 1. Cover Page (Full Bleed A4 Landscape 297mm x 155mm screen / 140mm print) */
        .manual-cover-page {
            position: relative;
            width: 297mm;
            height: 155mm;
            max-height: 155mm;
            max-width: 100%;
            margin: 0 auto 30px auto;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
            box-sizing: border-box;
            overflow: hidden;
            page-break-inside: avoid;
            page-break-after: always;
            break-after: page;
        }

        .manual-cover-left {
            width: 38%;
            height: 100%;
            background: #ffffff;
            float: left;
            position: relative;
            box-sizing: border-box;
        }

        .manual-cover-logo {
            position: absolute;
            top: 15px;
            left: 50%;
            transform: translateX(-50%);
            width: 80%;
            text-align: center;
        }

        .manual-cover-logo img {
            max-width: 140px;
            max-height: 120px;
            height: auto;
            width: auto;
        }

        .manual-cover-right {
            width: 62%;
            height: 100%;
            background: #2b3d5b;
            color: #ffffff;
            float: left;
            position: relative;
            box-sizing: border-box;
        }

        /* 3 Vertical Decorative Lines */
        .manual-v-line-1 { position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background-color: #ffffff; z-index: 5; }
        .manual-v-line-2 { position: absolute; left: 6px; top: 0; bottom: 0; width: 2px; background-color: #ffffff; z-index: 5; }
        .manual-v-line-3 { position: absolute; left: 10px; top: 0; bottom: 0; width: 1px; background-color: #ffffff; z-index: 5; }

        /* QA Box Top Right */
        .manual-qa-box {
            position: absolute;
            top: 10px;
            right: 15px;
            background: #ffffff;
            color: #000000;
            font-size: 8pt;
            font-weight: bold;
            font-family: Arial, Helvetica, sans-serif;
            border: 1px solid #000000;
            display: inline-flex;
            z-index: 5;
        }
        .manual-qa-box span {
            padding: 3px 8px;
        }
        .manual-qa-code {
            border-left: 1px solid #000000;
        }

        /* Title */
        .manual-univ-name {
            position: absolute;
            top: 40px;
            left: 30px;
            font-size: 14pt;
            font-weight: bold;
            letter-spacing: 1px;
            font-family: Arial, Helvetica, sans-serif;
            color: #ffffff;
            z-index: 5;
        }

        /* Gold Banner */
        .manual-gold-banner {
            position: absolute;
            top: 35%;
            left: -40%;
            width: 140%;
            background-color: #b5894b;
            padding: 14px 30px;
            box-shadow: 2px 2px 6px rgba(0,0,0,0.3);
            z-index: 10;
            box-sizing: border-box;
        }

        .manual-gold-text {
            color: #000000;
            font-size: 18pt;
            font-family: Arial, Helvetica, sans-serif;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            line-height: 1.2;
        }

        /* Lecturer & Course Info */
        .manual-lecturer-info {
            position: absolute;
            bottom: 12px;
            left: 30px;
            font-size: 8.5pt;
            font-family: Arial, Helvetica, sans-serif;
            line-height: 1.5;
            font-weight: bold;
            color: #ffffff;
            text-transform: uppercase;
            z-index: 5;
        }

        /* 2. Body Pages Container */
        .manual-body-content {
            background: #ffffff;
            width: 297mm;
            max-width: 100%;
            margin: 0 auto 30px auto;
            padding: 2cm;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
            box-sizing: border-box;
            min-height: 210mm;
            overflow-x: auto;
        }

        /* Hide DomPDF fixed header and footer on web screen view */
        .pdf-header,
        .pdf-footer {
            display: none !important;
        }

        .manual-body-content table {
            table-layout: fixed !important;
            width: 100% !important;
            word-wrap: break-word !important;
            overflow-wrap: break-word !important;
        }

        .manual-body-content table td,
        .manual-body-content table th {
            word-wrap: break-word !important;
            overflow-wrap: break-word !important;
        }

        .page-break {
            page-break-before: always;
            break-before: page;
            margin-top: 35px;
            padding-top: 25px;
            border-top: 2px dashed #cbd5e1;
        }

        .floating-menu {
            position: fixed;
            top: 20px;
            right: 20px;
            display: flex;
            gap: 10px;
            z-index: 9999;
        }

        .btn-action {
            padding: 10px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-family: system-ui, -apple-system, sans-serif;
            font-weight: 600;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease-in-out;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        .btn-back { background-color: #4b5563; color: #ffffff; }
        .btn-back:hover { background-color: #374151; }

        .btn-print { background-color: #2563eb; color: #ffffff; }
        .btn-print:hover { background-color: #1d4ed8; }

        @media print {
            @page {
                size: A4 landscape;
            }

            .no-print { display: none !important; }

            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .paper-container {
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
            }

            .manual-cover-page {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                width: 100% !important;
                height: 140mm !important;
                max-height: 140mm !important;
                page-break-inside: avoid !important;
                page-break-after: always !important;
                break-after: page !important;
                overflow: hidden !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .manual-body-content {
                box-shadow: none !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: none !important;
                padding: 0 !important;
                min-height: auto !important;
                overflow: visible !important;
            }

            .page-break {
                border-top: none !important;
                padding-top: 0 !important;
                margin-top: 0 !important;
            }
        }
    </style>
@endif
    <style>
        /* General Setup */
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 10pt;
            color: #000;
            margin: 0;
            padding: 0;
            line-height: 1.3;
        }

        /* Pagination & Orientation */
        @page {
            size: A4 landscape;
            margin: 2.2cm 1.5cm 2.5cm 1.5cm;
        }
        @page Section1 {
            size: 841.9pt 595.3pt;
            margin: 2.2cm 1.5cm 2.5cm 1.5cm;
            mso-page-orientation: landscape;
        }
        div.Section1 {
            page: Section1;
        }
        @page portrait-page {
            size: A4 portrait;
            margin: 3cm 2cm 3.6cm 2cm;
        }
        .portrait {
            page: portrait-page;
        }
        .page-break {
            page-break-before: always;
        }
        .avoid-break {
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .matrix-table tr, .matrix-table td,
        .nested-table tr, .nested-table td {
            page-break-inside: auto !important;
            break-inside: auto !important;
        }
        p, li {
            orphans: 2;
            widows: 2;
        }
        .nested-table td {
            line-height: 1.45;
            padding-bottom: 8px;
        }
        .nested-table td p,
        .nested-table td div,
        .nested-table td ol,
        .nested-table td ul,
        .uraian-content {
            page-break-inside: auto !important;
            break-inside: auto !important;
        }
        .nested-table td li {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }
        .kriteria-table-wrapper {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        /* Typography & Colors */
        .text-navy { color: #2e3e5b; } /* Adjusted to match Image 2 navy color more closely */
        .text-gold { color: #b5894b; } /* Adjusted to match Image 2 gold banner */
        .bg-navy { background-color: #2e3e5b; color: #fff; }
        .bg-navy-row, .bg-navy-row td {
            background-color: #2e3e5b !important;
            color: #ffffff !important;
        }
        .bg-gold { background-color: #b5894b; color: #000; }
        .bg-grey { background-color: #f8f9fa; }
        .text-white { color: #ffffff; }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
        .uppercase { text-transform: uppercase; }

        h1, h2, h3, h4, h5, h6 { margin-top: 0; page-break-after: avoid; break-after: avoid; }
        h1 { font-size: 16pt; margin-bottom: 5px; }
        h2 { font-size: 14pt; margin-bottom: 5px; }
        h3 { font-size: 12pt; margin-bottom: 5px; }
        p { margin-top: 0; margin-bottom: 8px; }

        /* Tables */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        th, td {
            border: 1px solid #000;
            padding: 5px;
            vertical-align: top;
        }
        th {
            background-color: #f0f0f0;
        }
        th.bg-gold, tr.bg-gold th, td.bg-gold, tr.bg-gold td {
            background-color: #b5894b !important;
            color: #000000 !important;
        }
        .table-no-border, .table-no-border th, .table-no-border td {
            border: none;
        }
        .nested-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
            border: none !important;
        }
        .nested-table > tbody > tr > th, .nested-table > tbody > tr > td,
        .nested-table > tr > th, .nested-table > tr > td {
            border: 1px solid #000;
        }
        .nested-table > tbody > tr:first-child > th, .nested-table > tbody > tr:first-child > td,
        .nested-table > tr:first-child > th, .nested-table > tr:first-child > td {
            border-top: none !important;
        }
        .nested-table > tbody > tr:last-child > th, .nested-table > tbody > tr:last-child > td,
        .nested-table > tr:last-child > th, .nested-table > tr:last-child > td {
            border-bottom: none !important;
        }
        .nested-table > tbody > tr > th:first-child, .nested-table > tbody > tr > td:first-child,
        .nested-table > tr > th:first-child, .nested-table > tr > td:first-child {
            border-left: none !important;
        }
        .nested-table > tbody > tr > th:last-child, .nested-table > tbody > tr > td:last-child,
        .nested-table > tr > th:last-child, .nested-table > tr > td:last-child {
            border-right: none !important;
        }

        /* Kriteria Penilaian & Rubrik Tables Styling */
        thead {
            display: table-header-group;
        }
        tbody {
            display: table-row-group;
        }
        .kriteria-table-wrapper {
            margin: 6px 0;
            width: 100%;
            page-break-inside: auto !important;
            break-inside: auto !important;
        }
        .kriteria-table-wrapper table,
        .nested-table td table {
            width: 100% !important;
            border-collapse: collapse !important;
            margin: 4px 0 6px 0 !important;
            border: 1px solid #333333 !important;
            background-color: #ffffff !important;
            page-break-inside: auto !important;
            break-inside: auto !important;
        }
        .kriteria-table-wrapper table tr,
        .nested-table td table tr {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }
        .kriteria-table-wrapper table th,
        .kriteria-table-wrapper table td,
        .nested-table td table th,
        .nested-table td table td {
            border: 1px solid #333333 !important;
            padding: 6px 8px !important;
            font-size: 9.5pt !important;
            line-height: 1.35 !important;
            vertical-align: middle !important;
            box-sizing: border-box !important;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }
        .kriteria-table-wrapper table tr:first-child th,
        .kriteria-table-wrapper table tr:first-child td,
        .nested-table td table tr:first-child th,
        .nested-table td table tr:first-child td {
            border-top: 1px solid #333333 !important;
        }
        .kriteria-table-wrapper table tr:last-child th,
        .kriteria-table-wrapper table tr:last-child td,
        .nested-table td table tr:last-child th,
        .nested-table td table tr:last-child td {
            border-bottom: 1px solid #333333 !important;
        }
        .kriteria-table-wrapper table tr th:first-child,
        .kriteria-table-wrapper table tr td:first-child,
        .nested-table td table tr th:first-child,
        .nested-table td table tr td:first-child {
            border-left: 1px solid #333333 !important;
        }
        .kriteria-table-wrapper table tr th:last-child,
        .kriteria-table-wrapper table tr td:last-child,
        .nested-table td table tr th:last-child,
        .nested-table td table tr td:last-child {
            border-right: 1px solid #333333 !important;
        }
        .kriteria-table-wrapper table th,
        .nested-table td table th {
            background-color: #f1f5f9 !important;
            color: #1e293b !important;
            font-weight: bold !important;
            text-align: center !important;
        }

        /* Utilities */
        .w-full { width: 100%; }
        .w-half { width: 50%; }
        .align-middle { vertical-align: middle; }
        .p-2 { padding: 10px; }
        .mt-4 { margin-top: 20px; }
        .mb-4 { margin-bottom: 20px; }
        
        /* Header & Footer (DomPDF specific - displays on all pages starting from Page 2) */
        .pdf-header {
            position: fixed;
            top: -1.5cm;
            left: 0px;
            right: 0px;
            height: 30px;
            z-index: 100;
        }
        .pdf-footer {
            position: fixed;
            bottom: -1.5cm;
            left: 0px;
            right: 0px;
            height: 30px;
            z-index: 100;
        }
        .pagenum:before { content: counter(page); }
        .pagecount:before { content: counter(pages); }
        .no-footer { display: none; }

        /* Cover Specific Hacks */
        .cover-container {
            position: absolute; 
            top: -3.5cm; 
            left: -2.5cm; 
            right: -2.5cm; 
            bottom: -4.0cm; 
            width: 32cm; /* Cover Full Bleed */
            height: 23cm;
            overflow: hidden;
            background-color: #ffffff;
            z-index: 99999;
        }
        .cover-left {
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 38%;
            background-color: #ffffff;
            z-index: 1;
        }
        .cover-logo-wrapper {
            position: absolute;
            top: 15%;
            left: 15%;
            width: 70%;
            text-align: center;
        }
        .cover-logo-wrapper img {
            width: 160px;
        }
        .cover-right {
            position: absolute;
            right: 0;
            top: 0;
            bottom: 0;
            width: 62%;
            background-color: #2e3e5b;
            z-index: 2;
        }
        /* Vertical Lines */
        .vertical-line-1 { position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background-color: #fff; z-index: 3; }
        .vertical-line-2 { position: absolute; left: 6px; top: 0; bottom: 0; width: 2px; background-color: #fff; z-index: 3; }
        .vertical-line-3 { position: absolute; left: 10px; top: 0; bottom: 0; width: 1px; background-color: #fff; z-index: 3; }
        
        .qa-box {
            position: absolute;
            top: 90px;
            right: 30px;
            background-color: #fff;
            color: #000;
            padding: 8px 15px;
            font-size: 9pt;
            font-weight: bold;
            font-family: Arial, sans-serif;
            border-radius: 2px;
        }
        .qa-box td { border: 1px solid #000; padding: 4px 8px; }
        
        .univ-name {
            position: absolute;
            top: 145px;
            left: 30px;
            color: #fff;
            font-size: 16pt;
            font-family: Arial, sans-serif;
            font-weight: bold;
            letter-spacing: 1px;
        }
        .gold-banner {
            position: absolute;
            top: 38%;
            left: -40%; /* Pull into the left white area */
            width: 130%;
            background-color: #ac7e3d;
            padding: 25px 40px;
            box-shadow: 2px 2px 5px rgba(0,0,0,0.5);
            z-index: 10;
        }
        .gold-banner-text {
            color: #000;
            font-size: 24pt;
            font-family: Arial, sans-serif;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .lecturer-info {
            position: absolute;
            bottom: 95px;
            left: 30px;
            color: #fff;
            font-size: 10pt;
            font-family: Arial, sans-serif;
            line-height: 1.6;
            font-weight: bold;
        }

        /* Borang Table Specifics */
        .checklist-table th, .checklist-table td { padding: 4px 6px; font-size: 9.5pt; }
        .check-col { text-align: center; font-family: DejaVu Sans, sans-serif; } /* For checkmark character */

        /* Matriks RPS Sidebar */
        .sidebar-navy {
            background-color: #2e3e5b;
            color: #fff;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            width: 8%;
        }
        
        /* 10 Column Weekly Plan Table */
        .table-10col th, .table-10col td {
            font-size: 9pt;
        }
        .table-10col th {
            background-color: #b5894b;
            color: #000;
            text-align: center;
        }
        .col-1 { width: 6%; text-align: center; }
        .col-2 { width: 9%; }
        .col-3 { width: 12%; }
        .col-4 { width: 13%; }
        .col-5 { width: 11%; }
        .col-6 { width: 11%; }
        .col-7 { width: 13%; }
        .col-8 { width: 10%; }
        .col-9 { width: 5%; text-align: center; }
        .col-10 { width: 10%; }
        
        ul { margin-top: 0; margin-bottom: 0; padding-left: 15px; }
        ol { margin-top: 0; margin-bottom: 0; padding-left: 15px; }

    </style>
</head>
<body>

<!-- FIXED RUNNING HEADER & FOOTER (Appears on pages 2 through N) -->
<div class="pdf-header">
    <table style="width: 100%; border-collapse: collapse; border: none; margin: 0; padding: 0;">
        <tr>
            <td style="border: none; padding: 0 0 3px 0; font-size: 8.5pt; color: #2e3e5b; text-align: left; font-family: 'Times New Roman', Times, serif; font-weight: bold; text-transform: uppercase;">
                {{ strtoupper(config('simpobe.institution.university_name', 'Universitas Darwan Ali')) }} &mdash; SIMPOBE
            </td>
            <td style="border: none; padding: 0 0 3px 0; font-size: 8.5pt; color: #555555; text-align: right; font-family: 'Times New Roman', Times, serif; font-style: italic;">
                Rencana Pembelajaran Semester (RPS)
            </td>
        </tr>
    </table>
    <div style="height: 2px; background-color: #2e3e5b; width: 100%;"></div>
</div>

<div class="pdf-footer">
    <div style="height: 2px; background-color: #2e3e5b; width: 100%; margin-bottom: 4px;"></div>
    <table style="width: 100%; border-collapse: collapse; border: none; margin: 0; padding: 0;">
        <tr>
            <td style="border: none; padding: 0; font-size: 8.5pt; color: #2e3e5b; text-align: left; font-family: Arial, Helvetica, sans-serif; font-weight: bold;">
                RPS: {{ $rps->mataKuliah->nama_mk ?? 'Mata Kuliah' }} &mdash; {{ $displayProdiName ?: ($prodi?->nama_prodi ?? 'S1 Informatika') }}
            </td>
            <td style="border: none; padding: 0; font-size: 8.5pt; color: #4b5563; text-align: right; font-family: Arial, Helvetica, sans-serif; font-weight: bold;">
                Halaman <span class="pagenum"></span>
            </td>
        </tr>
    </table>
</div>

@if(!empty($isManual))
<div class="floating-menu no-print">
    <a href="javascript:history.back()" class="btn-action btn-back">
        <svg style="width:16px;height:16px" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        Kembali
    </a>
    <button onclick="window.print()" class="btn-action btn-print">
        <svg style="width:16px;height:16px" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
        Cetak / Download PDF
    </button>
</div>
<div class="paper-container">
@endif
<div class="Section1">

@if(isset($isDocx) && $isDocx)
    <!-- Word-compatible Cover Page (Table-based Layout) -->
    <table style="width: 100%; border-collapse: collapse; border: none; margin: 0; padding: 0; min-height: 550px;">
        <tr>
            <!-- Left Side Logo -->
            <td style="width: 38%; background-color: #ffffff; text-align: center; vertical-align: middle; border: none; padding: 30px;">
                @if(!empty($siteSetting?->university_logo) || !empty($logoSrc))
                    <img src="{{ $logoSrc }}" style="width: 160px;" alt="Logo">
                @endif
            </td>
            <!-- Right Side Info -->
            <td style="width: 62%; background-color: #2e3e5b; color: #ffffff; vertical-align: top; border: none; padding: 30px;">
                <!-- QA Box -->
                <table style="width: auto; float: right; border-collapse: collapse; background-color: #ffffff; color: #000000; font-size: 9pt; font-weight: bold; margin-bottom: 20px;">
                    <tr>
                        <td style="border: 1px solid #000000; padding: 5px 10px;">Badan Penjaminan Mutu Internal</td>
                        <td style="border: 1px solid #000000; padding: 5px 10px; font-weight: bold;">{{ config('simpobe.institution.qa_code', 'UNDA.FIKOM.SI.RPS') }}</td>
                    </tr>
                </table>
                <div style="clear: both; height: 10px;"></div>
                
                <div style="font-size: 16pt; font-weight: bold; letter-spacing: 1px; margin-top: 30px; margin-bottom: 30px; font-family: Arial, sans-serif;">{{ strtoupper(config('simpobe.institution.university_name', 'Universitas Darwan Ali')) }}</div>
                
                <div style="background-color: #b5894b; color: #000000; padding: 20px; font-size: 16pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 50px; font-family: Arial, sans-serif;">
                    {{ $rps->mataKuliah->nama_mk ?? 'NAMA MATA KULIAH' }}
                </div>
                
                <div style="font-size: 10pt; font-family: Arial, sans-serif; line-height: 1.8; font-weight: bold; margin-top: 40px; color: #ffffff;">
                    <div style="text-transform: uppercase;">{{ $koordinatorName }}</div>
                    <div style="text-transform: uppercase;">PROGRAM STUDI {{ $displayProdiName ?: ($prodi?->nama_prodi ?? '-') }}</div>
                    <div style="text-transform: uppercase;">{{ $prodi?->program_label ?? 'PROGRAM SARJANA' }}</div>
                    <div style="text-transform: uppercase;">FAKULTAS {{ $fakultas?->nama_fakultas ?? '-' }}</div>
                    <div style="text-transform: uppercase;">{{ strtoupper(config('simpobe.institution.university_name', 'Universitas Darwan Ali')) }}</div>
                    <div style="text-transform: uppercase;">TA. {{ $rps->tahun_ajaran ?? '-' }}</div>
                </div>
            </td>
        </tr>
    </table>
@elseif(!empty($isManual))
    <!-- Web Manual Cover Page (1 Full Page, 100% Exact Match with Image) -->
    <div class="manual-cover-page">
        <div class="manual-cover-left">
            <div class="manual-cover-logo">
                @if(!empty($siteSetting?->university_logo) || !empty($logoSrc))
                    <img src="{{ $logoSrc }}" alt="Logo">
                @endif
            </div>
        </div>
        
        <div class="manual-cover-right">
            <!-- 3 Vertical Lines -->
            <div class="manual-v-line-1"></div>
            <div class="manual-v-line-2"></div>
            <div class="manual-v-line-3"></div>

            <!-- QA Box -->
            <div class="manual-qa-box">
                <span>Badan Penjaminan Mutu Internal</span>
                <span class="manual-qa-code">{{ config('simpobe.institution.qa_code', 'UNDA.FIKOM.SI.RPS') }}</span>
            </div>
            
            <div class="manual-univ-name">{{ strtoupper(config('simpobe.institution.university_name', 'Universitas Darwan Ali')) }}</div>
            
            <div class="manual-gold-banner">
                <div class="manual-gold-text">{{ $rps->mataKuliah->nama_mk ?? 'NAMA MATA KULIAH' }}</div>
            </div>
            
            <div class="manual-lecturer-info">
                <div>{{ $koordinatorName }}</div>
                <div>PROGRAM STUDI {{ $displayProdiName ?: ($prodi?->nama_prodi ?? '-') }}</div>
                <div>{{ strtoupper($prodi?->program_label ?? 'PROGRAM SARJANA') }}</div>
                <div>FAKULTAS {{ $fakultas?->nama_fakultas ?? '-' }}</div>
                <div>{{ strtoupper(config('simpobe.institution.university_name', 'Universitas Darwan Ali')) }}</div>
                <div>TA. {{ $rps->tahun_ajaran ?? '-' }}</div>
            </div>
        </div>
    </div>
    <div class="manual-body-content">
@else
    <!-- PDF Cover Page (Landscape Full Bleed via absolute container) -->
    <div class="cover-container">
        <!-- Top & Bottom Cover Bars to suppress Header/Footer on Page 1 -->
        <div style="position: absolute; top: 0; left: 0; width: 32cm; height: 3.5cm; background-color: #ffffff; z-index: 999999;"></div>
        <div style="position: absolute; bottom: 0; left: 0; width: 32cm; height: 3.5cm; background-color: #ffffff; z-index: 999999;"></div>

        <div class="cover-left">
            <div class="cover-logo-wrapper">
                @if(!empty($siteSetting?->university_logo) || !empty($logoSrc))
                    <img src="{{ $logoSrc }}" alt="Logo">
                @endif
            </div>
        </div>
        
        <div class="cover-right">
            <!-- 3 Vertical Lines -->
            <div class="vertical-line-1"></div>
            <div class="vertical-line-2"></div>
            <div class="vertical-line-3"></div>

            <!-- QA Box -->
            <table class="qa-box" style="width: auto; border-collapse: collapse; border: none;">
                <tr>
                    <td style="border: 1px solid #000; border-right: none; padding: 5px 10px;">Badan Penjaminan Mutu Internal</td>
                    <td style="border: 1px solid #000; padding: 5px 10px; font-weight: bold;">{{ config('simpobe.institution.qa_code', 'UNDA.FIKOM.SI.RPS') }}</td>
                </tr>
            </table>
            
            <div class="univ-name">{{ strtoupper(config('simpobe.institution.university_name', 'Universitas Darwan Ali')) }}</div>
            
            <div class="gold-banner">
                <div class="gold-banner-text">{{ $rps->mataKuliah->nama_mk ?? 'NAMA MATA KULIAH' }}</div>
            </div>
            
            <div class="lecturer-info">
                <div style="text-transform: uppercase;">{{ $koordinatorName }}</div>
                <div style="text-transform: uppercase;">PROGRAM STUDI {{ $displayProdiName ?: ($prodi?->nama_prodi ?? '-') }}</div>
                <div style="text-transform: uppercase;">{{ $prodi?->program_label ?? 'PROGRAM SARJANA' }}</div>
                <div style="text-transform: uppercase;">FAKULTAS {{ $fakultas?->nama_fakultas ?? '-' }}</div>
                <div style="text-transform: uppercase;">{{ strtoupper(config('simpobe.institution.university_name', 'Universitas Darwan Ali')) }}</div>
                <div style="text-transform: uppercase;">TA. {{ $rps->tahun_ajaran ?? '-' }}</div>
            </div>
        </div>
    </div>
@endif

<div class="page-break" style="page-break-before: always; height: 1px;"></div>

<!-- PAGE 2: VISI MISI UNIVERSITAS -->
<div>
    <h2 class="text-center font-bold uppercase text-navy" style="text-align: center; color: #2e3e5b;">VISI DAN MISI {{ strtoupper(config('simpobe.institution.university_name', 'Universitas Darwan Ali')) }}</h2>
    <div class="mt-4" style="margin-top: 20px;">
        <h3 class="font-bold text-gold" style="color: #b5894b; margin-top: 15px;">Visi</h3>
        <div style="text-align: justify;">{!! $visiUniv->visi ?? 'Visi Universitas belum diatur.' !!}</div>
        
        <h3 class="font-bold text-gold mt-4" style="color: #b5894b; margin-top: 15px;">Misi</h3>
        <div style="text-align: justify;">
            {!! $visiUniv->misi ?? 'Misi Universitas belum diatur.' !!}
        </div>
    </div>
</div>

<!-- PAGE 3: VISI MISI FAKULTAS -->
<div class="page-break" style="page-break-before: always;">
    <h2 class="text-center font-bold uppercase text-navy" style="text-align: center; color: #2e3e5b;">VISI DAN MISI FAKULTAS {{ strtoupper($fakultas?->nama_fakultas ?? '') }}<br>{{ strtoupper(config('simpobe.institution.university_name', 'Universitas Darwan Ali')) }}</h2>
    <div class="mt-4" style="margin-top: 20px;">
        <h3 class="font-bold text-gold" style="color: #b5894b; margin-top: 15px;">Visi</h3>
        <div style="text-align: justify;">{!! $visiFakultas->visi ?? 'Visi Fakultas belum diatur.' !!}</div>
        
        <h3 class="font-bold text-gold mt-4" style="color: #b5894b; margin-top: 15px;">Misi</h3>
        <div style="text-align: justify;">
            {!! $visiFakultas->misi ?? 'Misi Fakultas belum diatur.' !!}
        </div>
    </div>
</div>

<!-- PAGE 4: VISI MISI PRODI -->
<div class="page-break" style="page-break-before: always;">
    <h2 class="text-center font-bold uppercase text-navy" style="text-align: center; color: #2e3e5b;">VISI DAN MISI PROGRAM STUDI {{ strtoupper($displayProdiName ?: ($prodi?->nama_prodi ?? '')) }}<br>FAKULTAS {{ strtoupper($fakultas?->nama_fakultas ?? '') }}<br>{{ strtoupper(config('simpobe.institution.university_name', 'Universitas Darwan Ali')) }}</h2>
    <div class="mt-4" style="margin-top: 20px;">
        <h3 class="font-bold text-gold" style="color: #b5894b; margin-top: 15px;">Visi</h3>
        <div style="text-align: justify;">{!! $visiProdi->visi ?? 'Visi Prodi belum diatur.' !!}</div>
        
        <h3 class="font-bold text-gold mt-4" style="color: #b5894b; margin-top: 15px;">Misi</h3>
        <div style="text-align: justify;">
            {!! $visiProdi->misi ?? 'Misi Prodi belum diatur.' !!}
        </div>
    </div>
</div>

<!-- PAGE 5: MATRIKS RPS 1 -->
<div class="page-break">
    <!-- Header, Info MK, Otorisasi, and Capaian Pembelajaran in a single unified table with no margin gaps -->
    <table class="avoid-break" style="width: 100%; border-collapse: collapse; border: 1px solid #000; margin-bottom: 10px;">
        <!-- Row 1: Header (Logo & Title) -->
        <tr>
            <td width="15%" class="text-center align-middle" style="border: 1px solid #000; padding: 10px; vertical-align: middle;">
                @if(!empty($siteSetting?->university_logo) || !empty($logoSrc))
                    <img src="{{ $logoSrc }}" style="width: 80px;">
                @endif
            </td>
            <td colspan="5" class="text-center align-middle bg-grey" style="border: 1px solid #000; padding: 10px; vertical-align: middle;">
                <h2 class="font-bold uppercase text-navy" style="margin: 0; font-size: 15pt; line-height: 1.2;">{{ strtoupper(config('simpobe.institution.university_name', 'Universitas Darwan Ali')) }}</h2>
                <h3 class="font-bold uppercase text-navy" style="margin: 0; font-size: 12pt; line-height: 1.2;">FAKULTAS {{ strtoupper($fakultas?->nama_fakultas ?? '-') }}</h3>
                <h4 class="font-bold uppercase text-navy" style="margin: 0; font-size: 11pt; line-height: 1.2;">PROGRAM STUDI {{ strtoupper($displayProdiName ?: ($prodi?->nama_prodi ?? '-')) }} {{ strtoupper($prodi?->program_label ?? 'PROGRAM SARJANA') }}</h4>
                <h5 class="font-bold uppercase text-navy" style="margin: 0; font-size: 10pt; line-height: 1.2; margin-top: 2px;">TA. {{ $rps->tahun_ajaran ?? '-' }}</h5>
            </td>
        </tr>

        <!-- Row 2: Info MK Header -->
        <tr class="bg-gold font-bold text-center" style="font-size: 9pt;">
            <td width="20%" style="border: 1px solid #000; padding: 5px;">MATA KULIAH (MK)</td>
            <td width="15%" style="border: 1px solid #000; padding: 5px;">KODE</td>
            <td width="20%" style="border: 1px solid #000; padding: 5px;">Rumpun MK</td>
            <td width="15%" style="border: 1px solid #000; padding: 5px;">BOBOT (sks)</td>
            <td width="15%" style="border: 1px solid #000; padding: 5px;">SEMESTER</td>
            <td width="15%" style="border: 1px solid #000; padding: 5px;">Tgl Penyusunan</td>
        </tr>

        <!-- Row 3: Info MK Data -->
        <tr style="font-size: 9.5pt;">
            <td style="border: 1px solid #000; padding: 5px;">{{ $rps->mataKuliah->nama_mk ?? '-' }}</td>
            <td style="border: 1px solid #000; padding: 5px;">{{ $rps->mataKuliah->kode_mk ?? '-' }}</td>
            <td style="border: 1px solid #000; padding: 5px;">-</td>
            <td style="border: 1px solid #000; padding: 5px;">T: {{ $rps->mataKuliah->sks_teori ?? 0 }} P: {{ $rps->mataKuliah->sks_praktik ?? 0 }}</td>
            <td style="border: 1px solid #000; padding: 5px; text-align: center;">{{ $rps->mataKuliah->smt ?? '-' }}</td>
            <td style="border: 1px solid #000; padding: 5px; text-align: center;">{{ $rps->created_at ? $rps->created_at->format('d M Y') : '-' }}</td>
        </tr>

        <!-- Row 4: Otorisasi / Pengesahan -->
        <tr>
            <td class="sidebar-navy" style="border: 1px solid #000; padding: 5px; vertical-align: middle; text-align: center; font-weight: bold; width: 15%;">
                Pengesahan
            </td>
            <!-- Dosen Pengembang RPS -->
            <td colspan="2" class="text-center" style="border: 1px solid #000; padding: 8px; vertical-align: top;">
                <div style="font-weight: bold; margin-bottom: 5px;">Dosen Pengembang RPS</div>
                <div style="height: 55px; line-height: 55px; vertical-align: middle; text-align: center; margin-bottom: 5px;">
                    @if($rps->konfirmasi_kaprodi)
                        <span style="font-size: 24pt; color: #10b981; font-family: DejaVu Sans, sans-serif; font-weight: bold;">&#x2714;</span>
                    @else
                        &nbsp;
                    @endif
                </div>
                @php
                    $koordinatorName = $rps->koordinator ? trim(($rps->koordinator->profil?->gelar_depan ? $rps->koordinator->profil->gelar_depan . ' ' : '') . $rps->koordinator->name . ($rps->koordinator->profil?->gelar_belakang ? ', ' . $rps->koordinator->profil->gelar_belakang : '')) : '-';
                @endphp
                <span class="font-bold underline">{{ $koordinatorName }}</span>
            </td>
            <!-- Ka Prodi -->
            <td colspan="3" class="text-center" style="border: 1px solid #000; padding: 8px; vertical-align: top;">
                <div style="font-weight: bold; margin-bottom: 5px;">{{ $verifierTitle ?? 'Ka Prodi' }}</div>
                <div style="height: 55px; line-height: 55px; vertical-align: middle; text-align: center; margin-bottom: 5px;">
                    @if($rps->konfirmasi_kaprodi)
                        <span style="font-size: 24pt; color: #10b981; font-family: DejaVu Sans, sans-serif; font-weight: bold;">&#x2714;</span>
                    @else
                        &nbsp;
                    @endif
                </div>
                @if($kaprodiName)
                    <span class="font-bold underline">{{ $kaprodiName }}</span>
                @else
                    <span class="font-bold underline">(....................................)</span>
                @endif
            </td>
        </tr>
    </table>

    <!-- CAPAIAN PEMBELAJARAN SECTION (4 Separate Clean Tables for Multi-Page DomPDF Stability) -->

    <!-- 1. Capaian Pembelajaran Lulusan (CPL) -->
    <table style="width: 100%; border-collapse: collapse; border: 1px solid #000; margin-bottom: 10px;">
        <tr>
            <td class="sidebar-navy" style="border: 1px solid #000; padding: 5px; vertical-align: middle; text-align: center; font-weight: bold; width: 15%;">
                Capaian<br>Pembelajaran
            </td>
            <td style="border: 1px solid #000; padding: 0; vertical-align: top; width: 85%;">
                <div class="bg-gold font-bold p-2 text-center" style="border-bottom: 1px solid #000; background-color: #ac7e3d; color: #ffffff;">
                    Capaian Pembelajaran Lulusan (CPL) Prodi yang Dibebankan pada MK
                </div>
                <table class="nested-table" style="width: 100%; border-collapse: collapse; border: none; margin: 0;">
                    @php 
                        $cplList = $relasiCapaian->unique('kode_cpl'); 
                    @endphp
                    @forelse($cplList as $rel)
                        <tr>
                            <td width="12%" class="font-bold" style="padding: 5px 8px; font-weight: bold;">{{ $rel->kode_cpl }}</td>
                            <td style="padding: 5px 8px;">{!! $rel->cpl->deskripsi_cpl ?? '-' !!}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" style="padding: 8px;">Tidak ada data CPL</td></tr>
                    @endforelse
                </table>
            </td>
        </tr>
    </table>

    <!-- 2. Capaian Pembelajaran Mata Kuliah (CPMK) -->
    <table style="width: 100%; border-collapse: collapse; border: 1px solid #000; margin-bottom: 10px;">
        <tr>
            <td class="sidebar-navy" style="border: 1px solid #000; padding: 5px; vertical-align: middle; text-align: center; font-weight: bold; width: 15%;">
                Capaian<br>Pembelajaran
            </td>
            <td style="border: 1px solid #000; padding: 0; vertical-align: top; width: 85%;">
                <div class="bg-gold font-bold p-2 text-center" style="border-bottom: 1px solid #000; background-color: #ac7e3d; color: #ffffff;">
                    Capaian Pembelajaran Mata Kuliah (CPMK)
                </div>
                <table class="nested-table" style="width: 100%; border-collapse: collapse; border: none; margin: 0;">
                    @php 
                        $cpmkList = $relasiCapaian->unique('kode_cpmk'); 
                    @endphp
                    @forelse($cpmkList as $rel)
                        <tr>
                            <td width="12%" class="font-bold" style="padding: 5px 8px; font-weight: bold;">{{ $rel->kode_cpmk }}</td>
                            <td style="padding: 5px 8px;">{!! $rel->cpmk->deskripsi_cpmk ?? '-' !!}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" style="padding: 8px;">Tidak ada data CPMK</td></tr>
                    @endforelse
                </table>
            </td>
        </tr>
    </table>

    <!-- 3. Kemampuan Akhir Tiap Tahapan Belajar (Sub-CPMK) -->
    <table style="width: 100%; border-collapse: collapse; border: 1px solid #000; margin-bottom: 10px;">
        <tr>
            <td class="sidebar-navy" style="border: 1px solid #000; padding: 5px; vertical-align: middle; text-align: center; font-weight: bold; width: 15%;">
                Capaian<br>Pembelajaran
            </td>
            <td style="border: 1px solid #000; padding: 0; vertical-align: top; width: 85%;">
                <div class="bg-gold font-bold p-2 text-center" style="border-bottom: 1px solid #000; background-color: #ac7e3d; color: #ffffff;">
                    Kemampuan Akhir Tiap Tahapan Belajar (Sub-CPMK)
                </div>
                <table class="nested-table" style="width: 100%; border-collapse: collapse; border: none; margin: 0;">
                    @php 
                        $subCpmkList = $relasiCapaian->unique('kode_sub_cpmk'); 
                    @endphp
                    @forelse($subCpmkList as $rel)
                        <tr>
                            <td width="18%" class="font-bold" style="padding: 5px 8px; font-weight: bold; background-color: #ffffff; color: #000000; text-align: center;">{{ $rel->kode_sub_cpmk }}</td>
                            <td style="padding: 5px 8px;">{!! $rel->subCpmk->uraian_sub_cpmk ?? '-' !!}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" style="padding: 8px;">Tidak ada data Sub-CPMK</td></tr>
                    @endforelse
                </table>
            </td>
        </tr>
    </table>

    <!-- 4. Korelasi CPMK dan Sub-CPMK terhadap CPL -->
    <table style="width: 100%; border-collapse: collapse; border: 1px solid #000; margin-bottom: 15px;">
        <tr>
            <td class="sidebar-navy" style="border: 1px solid #000; padding: 5px; vertical-align: middle; text-align: center; font-weight: bold; width: 15%;">
                Capaian<br>Pembelajaran
            </td>
            <td style="border: 1px solid #000; padding: 0; vertical-align: top; width: 85%;">
                <div class="bg-gold font-bold p-2 text-center" style="border-bottom: 1px solid #000; background-color: #ac7e3d; color: #ffffff;">
                    Korelasi CPMK dan Sub-CPMK terhadap CPL
                </div>
                <table class="nested-table" style="width: 100%; border-collapse: collapse; border: none; margin: 0;">
                    <thead>
                        <tr style="background-color: #2e3e5b; color: #ffffff; font-weight: bold; text-align: center; font-size: 9pt;">
                            <th width="20%" style="border: 1px solid #000; padding: 5px; background-color: #2e3e5b; color: #ffffff;">CPL</th>
                            <th width="30%" style="border: 1px solid #000; padding: 5px; background-color: #2e3e5b; color: #ffffff;">CPMK</th>
                            <th width="50%" style="border: 1px solid #000; padding: 5px; background-color: #2e3e5b; color: #ffffff;">Sub-CPMK</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $sortedRelasi = $relasiCapaian->filter(function($rel) {
                                return !empty(trim((string) $rel->kode_cpl)) 
                                    || !empty(trim((string) $rel->kode_cpmk)) 
                                    || !empty(trim((string) $rel->kode_sub_cpmk));
                            })->sortBy([
                                ['kode_cpl', 'asc'],
                                ['kode_cpmk', 'asc'],
                                ['kode_sub_cpmk', 'asc']
                            ]);
                        @endphp
                        @forelse($sortedRelasi as $rel)
                            @if(!empty(trim((string) $rel->kode_cpl)) || !empty(trim((string) $rel->kode_cpmk)) || !empty(trim((string) $rel->kode_sub_cpmk)))
                                <tr>
                                    <td width="20%" style="border: 1px solid #000; padding: 5px 8px; font-weight: bold; text-align: center; vertical-align: middle; background-color: #f8fafc; font-size: 9pt;">
                                        {{ $rel->kode_cpl }}
                                    </td>
                                    <td width="30%" style="border: 1px solid #000; padding: 5px 8px; font-weight: bold; text-align: center; vertical-align: middle; font-size: 9pt;">
                                        {{ $rel->kode_cpmk }}
                                    </td>
                                    <td width="50%" style="border: 1px solid #000; padding: 5px 8px; vertical-align: middle; font-size: 9pt;">
                                        {{ $rel->kode_sub_cpmk }}
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="3" style="border: 1px solid #000; padding: 8px; text-align: center;">Tidak ada data Korelasi</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
    </table>



<!-- PAGE 6: MATRIKS RPS 2 -->
<div class="page-break">
    <table>
        <tr>
            <td class="sidebar-navy" style="width:15%;">Penilaian</td>
            <td style="padding:0;">
                @php
                    $prodiName = $prodi?->nama_prodi ?? 'S1 Informatika';
                    if ($prodiName === 'S1 Farmasi' || $prodiName === 'Profesi Apoteker') {
                        $labels = [
                            'kehadiran' => 'Partisipasi',
                            'tugas' => 'Tugas',
                            'quiz' => 'Quiz',
                            'praktik' => 'Ujian Praktik',
                            'uts' => 'Ujian Teori',
                            'uas' => 'Unjuk Kerja Praktik',
                        ];
                    } elseif ($prodiName === 'S1 Hukum') {
                        $labels = [
                            'kehadiran' => 'Partisipasi',
                            'tugas' => 'Observasi',
                            'quiz' => 'Unjuk Kerja',
                            'praktik' => 'Tes Lisan',
                            'uts' => 'UTS',
                            'uas' => 'UAS',
                        ];
                    } elseif ($prodiName === 'Profesi Ners') {
                        $labels = [
                            'kehadiran' => 'Partisipasi - Analisis',
                            'tugas' => 'Observasi',
                            'praktik' => 'Praktik/ Unjuk Kerja',
                            'uts' => 'Tes Tulis',
                        ];
                    } else {
                        $labels = [
                            'kehadiran' => 'Keaktifan',
                            'tugas' => 'Tugas',
                            'quiz' => 'Quiz',
                            'praktik' => 'Praktik',
                            'uts' => 'UTS',
                            'uas' => 'UAS',
                        ];
                    }
                @endphp
                  <table class="nested-table">
                     <tr class="bg-gold font-bold text-center">
                         <th>CPMK</th>
                         <th>Sub CPMK</th>
                         @foreach($labels as $col => $lblName)
                             <th>{{ $lblName }}</th>
                         @endforeach
                     </tr>
                     @forelse($metodePenilaian as $mp)
                     <tr class="text-center">
                         <td>{{ $mp->kode_cpmk }}</td>
                         <td>{{ $mp->kode_sub_cpmk ?? '-' }}</td>
                         @foreach(array_keys($labels) as $col)
                             <td>{{ (float)($mp->$col ?? 0) }}%</td>
                         @endforeach
                     </tr>
                     @empty
                     <tr><td colspan="{{ 2 + count($labels) }}">Belum ada data penilaian</td></tr>
                     @endforelse
                     @if($metodePenilaian->isNotEmpty())
                     @php
                         $grandTotal = 0;
                         foreach(array_keys($labels) as $col) {
                             $grandTotal += (float)$metodePenilaian->sum($col);
                         }
                     @endphp
                     <tr class="font-bold bg-grey text-center">
                         <td colspan="2">TOTAL ({{ $grandTotal }}%)</td>
                         @foreach(array_keys($labels) as $col)
                             <td>{{ (float)$metodePenilaian->sum($col) }}%</td>
                         @endforeach
                     </tr>
                     @endif
                  </table>
            </td>
        </tr>
        <tr>
            <td class="sidebar-navy" style="width:15%;">Deskripsi Singkat MK</td>
            <td style="text-align: justify; padding: 10px;">
                {!! $rps->deskripsi ?? 'Deskripsi mata kuliah belum diatur.' !!}
            </td>
        </tr>
        <tr>
            <td class="sidebar-navy" style="width:15%;">Uraian Bahan Kajian (Materi Pembelajaran)</td>
            <td style="text-align: justify; padding: 10px;">
                @php
                    $bahanKajianItems = [];
                    $isManualBk = ! empty($rps->is_manual_bahan_kajian);

                    if (is_array($rps->bahan_kajian)) {
                        $bahanKajianItems = array_filter(array_map('trim', $rps->bahan_kajian));
                    } elseif (is_string($rps->bahan_kajian) && trim($rps->bahan_kajian) !== '') {
                        $decoded = json_decode($rps->bahan_kajian, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                            $bahanKajianItems = array_filter(array_map('trim', $decoded));
                        } else {
                            $bahanKajianItems = [trim($rps->bahan_kajian)];
                        }
                    }

                    // Extract materials from Rancangan Perkuliahan table ($rps->details)
                    $detailMaterials = [];
                    if ($rps->details && $rps->details->count() > 0) {
                        foreach ($rps->details->sortBy('minggu') as $detail) {
                            $pustakaList = $detail->pustaka;
                            if (is_string($pustakaList)) {
                                $decoded = json_decode($pustakaList, true);
                                if (json_last_error() === JSON_ERROR_NONE) {
                                    $pustakaList = $decoded;
                                }
                            }
                            $m = is_array($pustakaList) ? ($pustakaList['materi'] ?? '') : (is_string($pustakaList) ? $pustakaList : '');
                            $mClean = trim(strip_tags($m));
                            if ($mClean !== '' && $mClean !== '-') {
                                $detailMaterials[] = $mClean;
                            }
                        }
                        $detailMaterials = array_values($detailMaterials);
                    }

                    // If saved bahanKajianItems is empty, fallback to BkMk mapping or details materials
                    if (empty($bahanKajianItems)) {
                        $bkProdi = $rps->mataKuliah?->prodi ?? $prodi?->nama_prodi;
                        $kurikulumId = $rps->mataKuliah?->kurikulum_id;
                        $bkMks = \App\Models\BkMk::where('kode_mk', $rps->kode_mk)
                            ->when($kurikulumId, fn ($q) => $q->where('kurikulum_id', $kurikulumId))
                            ->get();

                        if ($bkMks->isNotEmpty()) {
                            foreach ($bkMks as $item) {
                                $bkModel = \App\Models\BahanKajian::where('kode_bk', $item->kode_bk)
                                    ->when($bkProdi, fn ($q) => $q->where('prodi', $bkProdi))
                                    ->first();
                                if ($bkModel && ! empty(trim((string) $bkModel->bahan_kajian))) {
                                    $bahanKajianItems[] = trim((string) $bkModel->bahan_kajian);
                                } elseif (! empty(trim((string) $item->kode_bk))) {
                                    $bahanKajianItems[] = trim((string) $item->kode_bk);
                                }
                            }
                            $bahanKajianItems = array_values(array_unique(array_filter($bahanKajianItems)));
                        }
                    }

                    if (empty($bahanKajianItems) && ! empty($detailMaterials)) {
                        $bahanKajianItems = $detailMaterials;
                    }

                    $isHtml = count($bahanKajianItems) === 1 && (str_contains($bahanKajianItems[0] ?? '', '<') || str_contains($bahanKajianItems[0] ?? '', '&lt;'));
                @endphp

                @if($isHtml)
                    {!! $bahanKajianItems[0] !!}
                @elseif(!empty($bahanKajianItems))
                    <ol style="margin: 0; padding-left: 15px;">
                        @foreach($bahanKajianItems as $bk)
                            <li>{!! $bk !!}</li>
                        @endforeach
                    </ol>
                @else
                    -
                @endif
            </td>
        </tr>
        <tr>
            <td class="sidebar-navy" style="width:15%;">Pustaka</td>
            <td style="padding: 10px;">
                @php
                    $rawPustaka = $rps->pustaka ?? [];
                    if (is_string($rawPustaka) && trim($rawPustaka) !== '') {
                        $decoded = json_decode($rawPustaka, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                            $rawPustaka = $decoded;
                        } else {
                            $rawPustaka = [$rawPustaka];
                        }
                    }
                    if (!is_array($rawPustaka)) {
                        $rawPustaka = [];
                    }

                    $pustakaItems = [];
                    foreach ($rawPustaka as $item) {
                        if (is_array($item)) {
                            $txt = trim($item['text'] ?? '');
                            $isBold = !empty($item['is_penelitian']) || !empty($item['is_pkm']) || (bool) preg_match('/(Hasil Penelitian|Hasil PkM|Penelitian|PkM)/i', $txt);
                            if ($txt !== '') {
                                $pustakaItems[] = [
                                    'text' => $txt,
                                    'is_bold' => $isBold,
                                ];
                            }
                        } else {
                            $txt = trim((string)$item);
                            if ($txt !== '') {
                                $isBold = (bool) preg_match('/(Hasil Penelitian|Hasil PkM|Penelitian|PkM)/i', $txt);
                                $pustakaItems[] = [
                                    'text' => $txt,
                                    'is_bold' => $isBold,
                                ];
                            }
                        }
                    }
                @endphp

                @if(!empty($pustakaItems))
                    <ol style="margin: 0; padding-left: 15px;">
                        @foreach($pustakaItems as $pus)
                            <li style="{{ $pus['is_bold'] ? 'font-weight: bold;' : '' }}">
                                @if($pus['is_bold'])
                                    <strong>{!! $pus['text'] !!}</strong>
                                @else
                                    {!! $pus['text'] !!}
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @else
                    -
                @endif
            </td>
        </tr>
        <tr>
            <td class="sidebar-navy" style="width:15%;">Dosen Pengampu</td>
            <td style="padding: 10px;">
                @php
                    $pengampuList = collect($rps->pengampu ?? []);
                    foreach ($rps->details as $detail) {
                        $pIds = !empty($detail->pengampu_ids) ? (is_array($detail->pengampu_ids) ? $detail->pengampu_ids : json_decode($detail->pengampu_ids, true)) : [];
                        if (empty($pIds) && $detail->pengampu_id) { $pIds = [$detail->pengampu_id]; }
                        foreach ((array)$pIds as $pId) {
                            if ($pId) { $pengampuList->push($pId); }
                        }
                    }
                    $formattedNames = $pengampuList->map(fn($d) => formatDosenWithGelar($d))->filter()->unique()->values();
                @endphp
                @if($formattedNames->count() > 0)
                    <ul style="margin: 0; padding-left: 14px; text-align: left; list-style-type: disc;">
                        @foreach($formattedNames as $dosenName)
                            <li style="margin-bottom: 3px; line-height: 1.3;">{{ $dosenName }}</li>
                        @endforeach
                    </ul>
                @else
                    -
                @endif
            </td>
        </tr>
    </table>
</div>

<!-- PAGE 7+: WEEKLY LESSON PLAN MATRIX -->
<div class="page-break">
    <h2 class="text-center font-bold uppercase text-navy">RENCANA PEMBELAJARAN SEMESTER</h2>
    
    <table class="table-10col">
        <thead>
            <tr>
                <th class="col-1" rowspan="2">Minggu &amp;<br>Pertemuan Ke</th>
                <th class="col-2" rowspan="2">Waktu<br>(Tgl &amp; Jam)</th>
                <th class="col-3" rowspan="2">Kemampuan Akhir<br>Tiap Tahapan Belajar (Sub-CPMK)</th>
                <th colspan="2" style="background-color: #b5894b; color: #000; text-align: center; font-weight: bold; border: 1px solid #000; padding: 5px;">Penilaian</th>
                <th class="col-6" rowspan="2">Teknik dan Metode<br>Pembelajaran</th>
                <th class="col-7" rowspan="2">Pengalaman<br>Belajar Mahasiswa</th>
                <th class="col-8" rowspan="2">Materi Pembelajaran<br>dan Pustaka</th>
                <th class="col-9" rowspan="2">Bobot Penilaian<br>(%)</th>
                <th class="col-10" rowspan="2">Pengampu</th>
            </tr>
            <tr>
                <th class="col-4">Indikator</th>
                <th class="col-5">Teknik &amp; Kriteria</th>
            </tr>
            <tr class="bg-grey text-center font-bold" style="font-size: 8pt;">
                <td>(1)</td><td>(2)</td><td>(3)</td><td>(4)</td><td>(5)</td>
                <td>(6)</td><td>(7)</td><td>(8)</td><td>(9)</td><td>(10)</td>
            </tr>
        </thead>
        <tbody>
            @foreach($rps->details->sortBy('minggu') as $detail)
            @php
                $metodeList = $detail->metode_penilaian;
                if (is_string($metodeList)) {
                    $decoded = json_decode($metodeList, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $metodeList = $decoded;
                    }
                }
                $metodeNames = [];
                if (is_array($metodeList)) {
                    foreach ($metodeList as $mp) {
                        if (is_array($mp)) {
                            $lbl = $mp['label'] ?? '';
                            if (strtolower($lbl) === 'lainnya' && !empty($mp['custom'])) {
                                $lbl = $mp['custom'];
                            }
                            $metodeNames[] = $lbl;
                        } else {
                            $metodeNames[] = $mp;
                        }
                    }
                } else {
                    $metodeNames[] = (string)$metodeList;
                }
                $metodeText = implode(' ', $metodeNames);

                $textToSearch = '';
                $pustakaList = $detail->pustaka;
                if (is_string($pustakaList)) {
                    $decoded = json_decode($pustakaList, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $pustakaList = $decoded;
                    }
                }
                if (is_array($pustakaList)) {
                    $textToSearch .= ($pustakaList['materi'] ?? '');
                    $refIndices = $pustakaList['referensi_indices'] ?? [];
                    $allRefs = is_array($rps->pustaka) ? $rps->pustaka : (is_string($rps->pustaka) ? json_decode($rps->pustaka, true) ?: [$rps->pustaka] : []);
                    foreach ($refIndices as $idx) {
                        if (!empty($allRefs[$idx])) {
                            $textToSearch .= ' ' . $allRefs[$idx];
                        }
                    }
                } else {
                    $textToSearch .= ($detail->pustaka ?? '');
                }

                $containsUtsUas = (bool) preg_match('/\b(UTS|UAS|Ujian\s+Tengah\s+Semester|Ujian\s+Akhir\s+Semester)\b/i', $textToSearch);
                $isUtsUas = $containsUtsUas;
            @endphp
            <tr class="{{ $isUtsUas ? 'bg-navy-row' : '' }}">
                <td class="text-center">{{ $detail->minggu }} / {{ $detail->pertemuan ?? '-' }}</td>
                <td>
                    @php
                        $rawWaktu = $detail->waktu ?? '-';
                        $waktuLines = array_filter(array_map('trim', preg_split('/\r?\n|;\s*|\s+(?=(?:Kelas|Kls|Class)\s+[A-Z0-9_\-\/]+)/i', $rawWaktu)));
                        $formattedWaktu = '-';
                        if (!empty($waktuLines)) {
                            $formattedParts = [];
                            $isFirst = true;
                            foreach ($waktuLines as $wLine) {
                                if (!$isFirst && preg_match('/^(Kelas|Kls|Class)\b/i', $wLine)) {
                                    $formattedParts[] = '<br><br>' . e($wLine);
                                } elseif (!$isFirst) {
                                    $formattedParts[] = '<br>' . e($wLine);
                                } else {
                                    $formattedParts[] = e($wLine);
                                }
                                $isFirst = false;
                            }
                            $formattedWaktu = implode('', $formattedParts);
                        }
                    @endphp
                    {!! $formattedWaktu !!}
                </td>
                <td>
                    @php
                        $rawSub = $detail->sub_cpmk;
                        $subCodes = [];
                        if (is_string($rawSub) && str_starts_with(trim($rawSub), '[')) {
                            $decoded = json_decode($rawSub, true);
                            $subCodes = is_array($decoded) ? $decoded : [$rawSub];
                        } elseif (is_array($rawSub)) {
                            $subCodes = $rawSub;
                        } else {
                            $subCodes = $rawSub ? [$rawSub] : [];
                        }
                        $subCodes = array_values(array_filter(array_map('trim', $subCodes)));
                    @endphp

                    @forelse($subCodes as $scCode)
                        @php
                            $kurikulumId = $rps->mataKuliah?->kurikulum_id;
                            $prodiName = $prodi?->nama_prodi;
                            $prodiKode = $prodi?->kode_prodi;
                            $scModel = \App\Models\SubCpmk::where('kode_sub_cpmk', $scCode)
                                ->when($kurikulumId, fn($q) => $q->where('kurikulum_id', $kurikulumId))
                                ->when($prodiName, function($q) use ($prodiName, $prodiKode) {
                                    $q->where(function($subQ) use ($prodiName, $prodiKode) {
                                        $subQ->where('prodi', $prodiName);
                                        if ($prodiKode) {
                                            $subQ->orWhere('prodi', $prodiKode);
                                        }
                                    });
                                })
                                ->first() ?? \App\Models\SubCpmk::where('kode_sub_cpmk', $scCode)->first();
                        @endphp
                        <div style="margin-bottom: 4px;">
                            <strong style="color: {{ $isUtsUas ? '#ffffff' : '#000000' }};">{!! $scCode !!}</strong>
                            @if($scModel && !empty($scModel->uraian_sub_cpmk))
                                <br><span style="font-size: 8pt; color: {{ $isUtsUas ? '#cbd5e1' : '#334155' }}; font-weight: normal;">{!! $scModel->uraian_sub_cpmk !!}</span>
                            @elseif($detail->subCpmkModel && !empty($detail->subCpmkModel->uraian_sub_cpmk))
                                <br><span style="font-size: 8pt; color: {{ $isUtsUas ? '#cbd5e1' : '#334155' }}; font-weight: normal;">{!! $detail->subCpmkModel->uraian_sub_cpmk !!}</span>
                            @endif
                        </div>
                    @empty
                        -
                    @endforelse
                </td>
                <td>
                    @if(is_array($detail->indikator))
                        <ul style="margin:0; padding-left:15px;">
                        @foreach($detail->indikator as $ind)
                            <li>{!! $ind !!}</li>
                        @endforeach
                        </ul>
                    @else
                        {!! $detail->indikator ?? '-' !!}
                    @endif
                </td>
                <td>
                    @php
                        $metodeList = $detail->metode_penilaian;
                        if (is_string($metodeList)) {
                            $decoded = json_decode($metodeList, true);
                            if (json_last_error() === JSON_ERROR_NONE) {
                                $metodeList = $decoded;
                            }
                        }
                    @endphp
                    @if(is_array($metodeList))
                        <ul style="margin:0; padding-left:15px;">
                        @foreach($metodeList as $mp)
                            <li>
                                @if(is_array($mp))
                                    @php
                                        $lbl = ($mp['label'] ?? '');
                                        if (! empty($mp['custom'])) {
                                            $lbl = $mp['custom'];
                                        }
                                        $bbt = ($mp['bobot'] ?? 0);
                                    @endphp
                                    {!! $lbl !!} ({!! $bbt !!}%)
                                @else
                                    {!! $mp !!}
                                @endif
                            </li>
                        @endforeach
                        </ul>
                    @else
                        {!! $detail->metode_penilaian ?? '-' !!}
                    @endif
                </td>
                <td>
                    @php
                        $mpbList = $detail->metode_pembelajaran;
                        if (is_string($mpbList)) {
                            $decoded = json_decode($mpbList, true);
                            if (json_last_error() === JSON_ERROR_NONE) {
                                $mpbList = $decoded;
                            }
                        }
                    @endphp
                    @if(is_array($mpbList))
                        @php
                            $teknik = $mpbList['teknik'] ?? '';
                            $metode = $mpbList['metode'] ?? '';
                            $daring = !empty($mpbList['daring']);
                            $luring = !empty($mpbList['luring']);
                            
                            $mode = [];
                            if ($daring) { $mode[] = 'Daring'; }
                            if ($luring) { $mode[] = 'Luring'; }
                            $modeStr = !empty($mode) ? '(' . implode(' & ', $mode) . ')' : '';
                        @endphp
                        @if(!empty($teknik))
                            <strong>Teknik:</strong> {!! $teknik !!}<br>
                        @endif
                        @if(!empty($metode))
                            <strong>Metode:</strong> {!! $metode !!}<br>
                        @endif
                        @if(!empty($modeStr))
                            <span style="font-size: 8pt; color: {{ $isUtsUas ? '#e2e8f0' : '#4b5563' }}; font-style: italic;">{!! $modeStr !!}</span>
                        @endif
                    @else
                        {!! $detail->metode_pembelajaran ?? '-' !!}
                    @endif
                </td>
                <td>
                    @if(is_array($detail->pengalaman_belajar))
                        <ul style="margin:0; padding-left:15px;">
                        @foreach($detail->pengalaman_belajar as $pb)
                            <li>{!! $pb !!}</li>
                        @endforeach
                        </ul>
                    @else
                        {!! $detail->pengalaman_belajar ?? '-' !!}
                    @endif
                </td>
                <td>
                    @php
                        $pustakaList = $detail->pustaka;
                        if (is_string($pustakaList)) {
                            $decoded = json_decode($pustakaList, true);
                            if (json_last_error() === JSON_ERROR_NONE) {
                                $pustakaList = $decoded;
                            }
                        }
                    @endphp
                    @if(is_array($pustakaList))
                        @php
                            $materi = $pustakaList['materi'] ?? '';
                            $refIndices = $pustakaList['referensi_indices'] ?? [];
                            $allRefs = is_array($rps->pustaka) ? $rps->pustaka : (is_string($rps->pustaka) ? json_decode($rps->pustaka, true) ?: [$rps->pustaka] : []);
                        @endphp
                        @if(!empty($materi))
                            <strong>Materi:</strong> {!! $materi !!}<br>
                        @endif
                        @if(!empty($refIndices))
                            <div style="margin-top: 4px; font-size: 8pt; color: {{ $isUtsUas ? '#e2e8f0' : '#374151' }};">
                                <strong>Pustaka:</strong>
                                @php
                                    $nums = [];
                                    foreach ($refIndices as $idx) {
                                        $nums[] = '[' . ($idx + 1) . ']';
                                    }
                                    echo implode(', ', $nums);
                                @endphp
                            </div>
                        @endif
                    @else
                        {!! $detail->pustaka ?? '-' !!}
                    @endif
                </td>
                <td class="text-center">
                    @php
                        $calculatedBobot = (float) ($detail->bobot ?? 0);
                        if ($calculatedBobot <= 0) {
                            $metodeList = $detail->metode_penilaian;
                            if (is_string($metodeList)) {
                                $decoded = json_decode($metodeList, true);
                                if (json_last_error() === JSON_ERROR_NONE) {
                                    $metodeList = $decoded;
                                }
                            }
                            if (is_array($metodeList)) {
                                foreach ($metodeList as $mp) {
                                    if (is_array($mp) && isset($mp['bobot'])) {
                                        $calculatedBobot += (float) $mp['bobot'];
                                    }
                                }
                            }
                        }
                        if ($calculatedBobot <= 0 && !empty($detail->kriteria)) {
                            preg_match_all('/\((\d+(?:\.\d+)?)\%\)/', $detail->kriteria, $bobotMatches);
                            if (!empty($bobotMatches[1])) {
                                $calculatedBobot = array_sum(array_map('floatval', $bobotMatches[1]));
                            }
                        }
                    @endphp
                    {{ $calculatedBobot > 0 ? (float) $calculatedBobot : ($detail->bobot ?? 0) }}%
                </td>
                <td>
                    @php
                        $dosenListNames = [];
                        $pIds = [];
                        if (!empty($detail->pengampu_ids)) {
                            $pIds = is_array($detail->pengampu_ids) ? $detail->pengampu_ids : json_decode($detail->pengampu_ids, true);
                        }
                        if (empty($pIds) && $detail->pengampu_id) {
                            $pIds = [$detail->pengampu_id];
                        }
                        if (empty($pIds) && $rps->pengampu && $rps->pengampu->count() > 0) {
                            $pIds = $rps->pengampu->pluck('id')->toArray();
                        }

                        if (is_array($pIds)) {
                            foreach ($pIds as $pId) {
                                $formattedName = formatDosenWithGelar($pId);
                                if (!empty($formattedName)) {
                                    $dosenListNames[] = $formattedName;
                                }
                            }
                        }
                        if (empty($dosenListNames) && $detail->pengampu) {
                            $dosenListNames[] = formatDosenWithGelar($detail->pengampu);
                        }
                        $dosenListNames = array_values(array_unique(array_filter($dosenListNames)));
                        if (count($dosenListNames) > 0) {
                            $pengampuColHtml = '<ul style="margin: 0; padding-left: 14px; text-align: left; line-height: 1.3; list-style-type: disc;">';
                            foreach ($dosenListNames as $dName) {
                                $pengampuColHtml .= '<li style="margin-bottom: 3px;">' . e($dName) . '</li>';
                            }
                            $pengampuColHtml .= '</ul>';
                        } else {
                            $pengampuColHtml = '-';
                        }
                    @endphp
                    {!! $pengampuColHtml !!}
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

    @php
        $groupedTugas = $rps->tugas->groupBy(function($item) {
            $typeLower = strtolower($item->tipe ?? '');
            if ($typeLower === '') {
                return 'TUGAS';
            } elseif (str_contains($typeLower, 'partisipasi') || str_contains($typeLower, 'kehadiran') || str_contains($typeLower, 'keaktifan')) {
                return 'PARTISIPASI / KEAKTIFAN';
            } elseif ($typeLower === 'quiz') {
                return 'QUIZ';
            } elseif ($typeLower === 'praktik') {
                return 'PRAKTIK';
            } elseif ($typeLower === 'mbkm') {
                return 'MBKM';
            } else {
                return strtoupper($item->tipe);
            }
        });
    @endphp

    @forelse($groupedTugas as $tipeLabel => $tugasList)
        <div class="page-break">
            @foreach($tugasList as $tugas)
                @php
                    $typeLower = strtolower($tugas->tipe ?? '');
                    if ($typeLower === '') {
                        $headerBg = '#b5894b'; // Gold
                        $headerColor = '#000000'; // Black text
                    } elseif (str_contains($typeLower, 'partisipasi') || str_contains($typeLower, 'kehadiran') || str_contains($typeLower, 'keaktifan')) {
                        $headerBg = '#1a365d'; // Navy Blue
                        $headerColor = '#ffffff'; // White text
                    } elseif ($typeLower === 'quiz') {
                        $headerBg = '#2c7a7b'; // Teal
                        $headerColor = '#ffffff'; // White text
                    } elseif ($typeLower === 'praktik') {
                        $headerBg = '#c05621'; // Deep Orange
                        $headerColor = '#ffffff'; // White text
                    } elseif ($typeLower === 'mbkm') {
                        $headerBg = '#553c9a'; // Purple
                        $headerColor = '#ffffff'; // White text
                    } else {
                        $headerBg = '#4a5568'; // Dark Gray
                        $headerColor = '#ffffff'; // White text
                    }
                    $tipeTitle = ucwords(strtolower($tipeLabel));
                @endphp
                
                <div class="mb-4" style="page-break-inside: auto; break-inside: auto;">
                    @if($loop->first)
                        <h2 class="text-center font-bold uppercase text-navy mb-4" style="page-break-after: avoid; break-after: avoid;">RANCANGAN {{ $tipeLabel }} MAHASISWA & KRITERIA PENILAIAN</h2>
                    @endif

                    <div style="border: 1px solid #000; margin-bottom: 15px; page-break-inside: auto; break-inside: auto;">
                        <div class="font-bold p-2 text-center" style="background-color: {{ $headerBg }}; color: {{ $headerColor }}; border-bottom: 1px solid #000;">
                            RANCANGAN {{ $tipeLabel }} PERTEMUAN KE-{{ is_array($tugas->pertemuan) ? implode(', ', $tugas->pertemuan) : $tugas->pertemuan }}
                        </div>

                        <table class="nested-table" style="margin-bottom: 0; width: 100%; border-collapse: collapse; border: none;">
                            <tr>
                                <td width="20%" class="font-bold" style="border: 1px solid #000; border-top: none; border-left: none;">Nama Mata Kuliah</td>
                                <td width="30%" style="border: 1px solid #000; border-top: none;">: {{ $rps->mataKuliah->nama_mk ?? '-' }}</td>
                                <td width="20%" class="font-bold" style="border: 1px solid #000; border-top: none;">sks MK</td>
                                <td width="30%" style="border: 1px solid #000; border-top: none; border-right: none;">: {{ ($rps->mataKuliah->sks_teori ?? 0) + ($rps->mataKuliah->sks_praktik ?? 0) }} SKS</td>
                            </tr>
                            <tr>
                                <td class="font-bold" style="border: 1px solid #000; border-left: none;">Program Studi</td>
                                <td style="border: 1px solid #000;">: {{ $displayProdiName ?: ($prodi?->nama_prodi ?? '-') }}</td>
                                <td class="font-bold" style="border: 1px solid #000;">Pertemuan ke</td>
                                <td style="border: 1px solid #000; border-right: none;">: {{ is_array($tugas->pertemuan) ? implode(', ', $tugas->pertemuan) : $tugas->pertemuan }}</td>
                            </tr>
                            @php
                                $pertemuanList = is_array($tugas->pertemuan) ? $tugas->pertemuan : [$tugas->pertemuan];
                                $taskSubCpmkList = [];
                                $taskMateriList = [];
                                $taskPustakaList = [];
                                
                                $allRefs = is_array($rps->pustaka) ? $rps->pustaka : (is_string($rps->pustaka) ? json_decode($rps->pustaka, true) ?: [$rps->pustaka] : []);

                                foreach ($rps->details as $detail) {
                                    if (in_array($detail->pertemuan, $pertemuanList)) {
                                        if ($detail->sub_cpmk) {
                                            $rawSub = $detail->sub_cpmk;
                                            $subCodes = [];
                                            if (is_string($rawSub) && str_starts_with(trim($rawSub), '[')) {
                                                $decoded = json_decode($rawSub, true);
                                                $subCodes = is_array($decoded) ? $decoded : [$rawSub];
                                            } elseif (is_array($rawSub)) {
                                                $subCodes = $rawSub;
                                            } else {
                                                $subCodes = $rawSub ? [$rawSub] : [];
                                            }
                                            foreach (array_filter(array_map('trim', $subCodes)) as $scCode) {
                                                $kurikulumId = $rps->mataKuliah?->kurikulum_id;
                                                $prodiName = $prodi?->nama_prodi;
                                                $prodiKode = $prodi?->kode_prodi;
                                                $scModel = \App\Models\SubCpmk::where('kode_sub_cpmk', $scCode)
                                                    ->when($kurikulumId, fn($q) => $q->where('kurikulum_id', $kurikulumId))
                                                    ->when($prodiName, function($q) use ($prodiName, $prodiKode) {
                                                        $q->where(function($subQ) use ($prodiName, $prodiKode) {
                                                            $subQ->where('prodi', $prodiName);
                                                            if ($prodiKode) {
                                                                $subQ->orWhere('prodi', $prodiKode);
                                                            }
                                                        });
                                                    })
                                                    ->first() ?? \App\Models\SubCpmk::where('kode_sub_cpmk', $scCode)->first();
                                                if ($scModel && ! empty($scModel->uraian_sub_cpmk)) {
                                                    $taskSubCpmkList[] = $scCode.': '.strip_tags($scModel->uraian_sub_cpmk);
                                                } else {
                                                    $taskSubCpmkList[] = $scCode;
                                                }
                                            }
                                        }
                                        
                                        $pustakaList = $detail->pustaka;
                                        if (is_string($pustakaList)) {
                                            $decoded = json_decode($pustakaList, true);
                                            if (json_last_error() === JSON_ERROR_NONE) {
                                                $pustakaList = $decoded;
                                            }
                                        }
                                        if (is_array($pustakaList)) {
                                            if (!empty($pustakaList['materi'])) {
                                                $taskMateriList[] = trim(strip_tags($pustakaList['materi']));
                                            }
                                            if (!empty($pustakaList['referensi_indices'])) {
                                                foreach ($pustakaList['referensi_indices'] as $idx) {
                                                    $taskPustakaList[] = '[' . ($idx + 1) . ']';
                                                }
                                            }
                                        } elseif (is_string($pustakaList) && trim($pustakaList) !== '') {
                                            $taskMateriList[] = trim(strip_tags($pustakaList));
                                        }
                                    }
                                 }
                                 
                                 $taskSubCpmkText = !empty($taskSubCpmkList) ? implode(', ', array_unique($taskSubCpmkList)) : '-';
                                 $taskMateriText = !empty($taskMateriList) ? implode('; ', array_unique($taskMateriList)) : '';
                                 $taskPustakaText = !empty($taskPustakaList) ? implode(', ', array_unique($taskPustakaList)) : '';
                                 
                                 $materiPustakaCombined = [];
                                 if ($taskMateriText !== '') {
                                     $materiPustakaCombined[] = 'Materi: ' . $taskMateriText;
                                 }
                                 if ($taskPustakaText !== '') {
                                     $materiPustakaCombined[] = 'Pustaka: ' . $taskPustakaText;
                                 }
                                 $materiPustakaResult = !empty($materiPustakaCombined) ? implode(' | ', $materiPustakaCombined) : '-';
                            @endphp
                            <tr>
                                <td class="font-bold" style="border: 1px solid #000; border-left: none;">Kemampuan Akhir Tiap Tahapan Belajar (SubCPMK)</td>
                                <td colspan="3" style="border: 1px solid #000; border-right: none;">: {{ $taskSubCpmkText }}</td>
                            </tr>
                            <tr>
                                <td class="font-bold" style="border: 1px solid #000; border-left: none;">Materi Pembelajaran dan Pustaka</td>
                                <td colspan="3" style="border: 1px solid #000; border-right: none;">: {!! $materiPustakaResult !!}</td>
                            </tr>
                            @php
                                $tipeLower = strtolower($tugas->tipe ?? '');
                                $hideTujuanKriteria = (str_contains($tipeLower, 'partisipasi') || str_contains($tipeLower, 'kehadiran') || str_contains($tipeLower, 'keaktifan') || str_contains($tipeLower, 'quiz') || str_contains($tipeLower, 'kuis'));
                            @endphp
                            @if(!$hideTujuanKriteria)
                            <tr>
                                <td class="font-bold text-navy" style="border: 1px solid #000; border-left: none; border-bottom: none;">Tujuan {{ $tipeTitle }}</td>
                                <td colspan="3" style="border: 1px solid #000; border-right: none; border-bottom: none;">: {!! $tugas->tujuan ?: '-' !!}</td>
                            </tr>
                            @endif
                        </table>

                        <div style="border-top: 1px solid #000; padding: 8px; page-break-inside: auto; break-inside: auto;">
                            <div class="font-bold text-navy" style="margin-bottom: 5px;">Uraian {{ $tipeTitle }}:</div>
                            <div class="uraian-content" style="text-align: justify; line-height: 1.45; page-break-inside: auto; break-inside: auto;">
                                {!! $tugas->uraian ?: '-' !!}
                            </div>
                        </div>

                        @if(!$hideTujuanKriteria)
                        <div style="border-top: 1px solid #000; padding: 8px; page-break-inside: avoid; break-inside: avoid;">
                            <div class="font-bold text-navy" style="margin-bottom: 5px;">Kriteria Penilaian {{ $tipeTitle }}:</div>
                            <div class="kriteria-table-wrapper" style="page-break-inside: avoid; break-inside: avoid;">
                                @if(is_array($tugas->kriteria))
                                    @if(isset($tugas->kriteria['type']) && $tugas->kriteria['type'] === 'html')
                                        {!! $tugas->kriteria['content'] !!}
                                    @else
                                        <ul style="margin:0; padding-left:15px;">
                                        @foreach($tugas->kriteria as $krit)
                                            <li>{!! is_array($krit) ? ($krit['dimensi'] ?? '') . ' (' . ($krit['bobot'] ?? 0) . '%)' : $krit !!}</li>
                                        @endforeach
                                        </ul>
                                    @endif
                                @else
                                    {!! $tugas->kriteria ?? '-' !!}
                                @endif
                            </div>
                        </div>
                        @endif
                    </div>
            </div>
        @endforeach
        </div>
    @empty
        <div class="avoid-break">
            <h2 class="text-center font-bold uppercase text-navy mb-4">RANCANGAN TUGAS MAHASISWA & KRITERIA PENILAIAN</h2>
            <p>Belum ada rancangan tugas untuk mata kuliah ini.</p>
        </div>
    @endforelse

<!-- PAGE Y: RANCANGAN SOAL UJIAN -->
<div class="page-break">
    <div class="avoid-break">
        <h2 class="text-center font-bold uppercase text-navy mb-4">RANCANGAN SOAL UJIAN</h2>
        
        <table style="width: 100%;">
            <tr class="bg-gold font-bold text-center">
                <td colspan="4" style="padding: 8px;">IDENTITAS UJIAN</td>
            </tr>
            <tr>
                <td width="20%" class="font-bold">Nama Mata Kuliah</td>
                <td width="30%">: {{ $rps->mataKuliah->nama_mk ?? '-' }}</td>
                <td width="20%" class="font-bold">sks MK</td>
                <td width="30%">: {{ ($rps->mataKuliah->sks_teori ?? 0) + ($rps->mataKuliah->sks_praktik ?? 0) }} SKS</td>
            </tr>
            <tr>
                <td class="font-bold">Program Studi</td>
                <td>: {{ $displayProdiName ?: ($prodi?->nama_prodi ?? '-') }}</td>
                <td class="font-bold">Tahun Akademik</td>
                <td>: {{ $rps->tahun_ajaran ?? '-' }}</td>
            </tr>
        </table>
    </div>

    @php
        $uts = $rps->ujian->where('tipe', 'UTS');
        $uas = $rps->ujian->where('tipe', 'UAS');
        
        $renderExamSection = function($examType, $exams, $rps) {
            $exam = $exams->first();
            if (!$exam) {
                return '<p class="italic text-gray-400 mt-2">Belum ada rancangan soal ' . $examType . '</p>';
            }
            
            $materiArray = $exam->materi;
            $tujuan = $materiArray['tujuan'] ?? '';
            $ruangLingkup = $materiArray['ruang_lingkup'] ?? '';
            $soalList = $materiArray['soal'] ?? [];
            
            $html = '';
            
            // A. Tujuan Penilaian
            $html .= '<h4 class="font-bold mt-4 mb-1" style="font-size: 11pt; color: #1a365d;">A. Tujuan Penilaian</h4>';
            if (trim($tujuan) !== '') {
                $html .= '<div style="text-align: justify; padding-left: 10px; font-size: 9pt;">' . $tujuan . '</div>';
            } else {
                $html .= '<p class="italic text-gray-400" style="padding-left: 10px; font-size: 9pt;">Tujuan penilaian belum diatur.</p>';
            }
            
            // B. Ruang Lingkup
            $html .= '<h4 class="font-bold mt-4 mb-1" style="font-size: 11pt; color: #1a365d;">B. Ruang Lingkup</h4>';
            if (trim($ruangLingkup) !== '') {
                $html .= '<div style="text-align: justify; padding-left: 10px; font-size: 9pt;">' . $ruangLingkup . '</div>';
            } else {
                $html .= '<p class="italic text-gray-400" style="padding-left: 10px; font-size: 9pt;">Ruang lingkup belum diatur.</p>';
            }
            
            // C. Desain dan Pemetaan
            $html .= '<h4 class="font-bold mt-4 mb-2" style="font-size: 11pt; color: #1a365d;">C. Desain dan Pemetaan</h4>';
            
            $html .= '<table style="width: 100%; border-collapse: collapse; border: 1px solid #000000;">';
            $html .= '  <tr class="font-bold text-center" style="font-size: 9pt;">';
            $html .= '      <th width="8%" style="background-color: #b5894b; color: #000000; padding: 5px; border: 1px solid #000000;">Pertemuan</th>';
            $html .= '      <th width="15%" style="background-color: #b5894b; color: #000000; padding: 5px; border: 1px solid #000000;">Kode Sub-CPMK</th>';
            $html .= '      <th width="30%" style="background-color: #b5894b; color: #000000; padding: 5px; border: 1px solid #000000;">Materi Pembelajaran</th>';
            $html .= '      <th width="10%" style="background-color: #b5894b; color: #000000; padding: 5px; border: 1px solid #000000;">Jumlah Soal</th>';
            $html .= '      <th width="10%" style="background-color: #b5894b; color: #000000; padding: 5px; border: 1px solid #000000;">Level Kognitif</th>';
            $html .= '      <th width="10%" style="background-color: #b5894b; color: #000000; padding: 5px; border: 1px solid #000000;">Tipe Soal</th>';
            $html .= '      <th width="12%" style="background-color: #b5894b; color: #000000; padding: 5px; border: 1px solid #000000;">Pembuat Soal</th>';
            $html .= '      <th width="8%" style="background-color: #b5894b; color: #000000; padding: 5px; border: 1px solid #000000;">Bobot Nilai (%)</th>';
            $html .= '  </tr>';
            
            if (empty($soalList)) {
                $html .= '  <tr><td colspan="8" class="text-center italic" style="padding: 8px; font-size: 9pt; border: 1px solid #000000;">Belum ada desain soal</td></tr>';
            } else {
                $totalSoal = 0;
                $totalBobot = 0;
                
                // Sort by meeting number
                ksort($soalList);
                
                $allRefs = is_array($rps->pustaka) ? $rps->pustaka : (is_string($rps->pustaka) ? json_decode($rps->pustaka, true) ?: [$rps->pustaka] : []);
                
                foreach ($soalList as $pertemuanKey => $soalData) {
                    $pertemuanDisplay = $soalData['pertemuan'] ?? $pertemuanKey;
                    $detail = is_numeric($pertemuanDisplay) ? $rps->details->where('pertemuan', (int)$pertemuanDisplay)->first() : null;
                    
                    $subCpmkCode = '-';
                    if ($detail) {
                        $rawSub = $detail->sub_cpmk ?? '-';
                        if (is_string($rawSub) && str_starts_with(trim($rawSub), '[')) {
                            $decoded = json_decode($rawSub, true);
                            $subCpmkCode = is_array($decoded) ? implode(', ', $decoded) : $rawSub;
                        } elseif (is_array($rawSub)) {
                            $subCpmkCode = implode(', ', $rawSub);
                        } else {
                            $subCpmkCode = $rawSub;
                        }
                    }
                    
                    // Extract materi
                    $materiText = '-';
                    if ($detail) {
                        $pustakaList = $detail->pustaka;
                        if (is_string($pustakaList)) {
                            $decoded = json_decode($pustakaList, true);
                            if (json_last_error() === JSON_ERROR_NONE) {
                                $pustakaList = $decoded;
                            }
                        }
                        if (is_array($pustakaList)) {
                            $materiText = $pustakaList['materi'] ?? '-';
                        } elseif (is_string($pustakaList) && trim($pustakaList) !== '') {
                            $materiText = $pustakaList;
                        }
                    }
                    
                    // Pembuat Soal for this meeting
                    $pembuatNames = [];
                    if ($detail) {
                        $pIds = !empty($detail->pengampu_ids)
                            ? (is_array($detail->pengampu_ids) ? $detail->pengampu_ids : json_decode($detail->pengampu_ids, true))
                            : [];
                        if (empty($pIds) && $detail->pengampu_id) {
                            $pIds = [$detail->pengampu_id];
                        }
                        if (is_array($pIds)) {
                            foreach ($pIds as $pId) {
                                $n = formatDosenWithGelar($pId);
                                if (!empty($n) && $n !== '-') {
                                    $pembuatNames[] = $n;
                                }
                            }
                        }
                        if (empty($pembuatNames) && $detail->pengampu) {
                            $n = formatDosenWithGelar($detail->pengampu);
                            if (!empty($n) && $n !== '-') {
                                $pembuatNames[] = $n;
                            }
                        }
                    }

                    // Fallback to all Dosen Pengampu on the RPS if meeting has no specific pengampu or if RPS has multiple pengampu
                    if (empty($pembuatNames) && $rps->pengampu && $rps->pengampu->count() > 0) {
                        foreach ($rps->pengampu as $pUser) {
                            $n = formatDosenWithGelar($pUser);
                            if (!empty($n) && $n !== '-') {
                                $pembuatNames[] = $n;
                            }
                        }
                    }

                    // Fallback to exam pembuat
                    if (empty($pembuatNames) && $exam->pembuat) {
                        $n = formatDosenWithGelar($exam->pembuat);
                        if (!empty($n) && $n !== '-') {
                            $pembuatNames[] = $n;
                        }
                    }

                    $pembuatNames = array_values(array_unique(array_filter($pembuatNames)));
                    if (count($pembuatNames) > 0) {
                        $dosenNameHtml = '<ul style="margin: 0; padding-left: 14px; text-align: left; line-height: 1.3; list-style-type: disc;">';
                        foreach ($pembuatNames as $pName) {
                            $dosenNameHtml .= '<li style="margin-bottom: 3px;">' . e($pName) . '</li>';
                        }
                        $dosenNameHtml .= '</ul>';
                    } else {
                        $dosenNameHtml = '-';
                    }
                    
                    $jumlahSoal = (int)($soalData['jumlah_soal'] ?? 0);
                    $bobot = (float)($soalData['bobot'] ?? 0);
                    $totalSoal += $jumlahSoal;
                    $totalBobot += $bobot;
                    
                    $html .= '  <tr class="text-center" style="font-size: 8.5pt;">';
                    $html .= '      <td style="border: 1px solid #000000; padding: 4px;">' . e($pertemuanDisplay) . '</td>';
                    $html .= '      <td class="font-bold" style="border: 1px solid #000000; padding: 4px;">' . e($subCpmkCode) . '</td>';
                    $html .= '      <td class="text-left" style="padding: 4px; border: 1px solid #000000;">' . $materiText . '</td>';
                    $html .= '      <td style="border: 1px solid #000000; padding: 4px;">' . $jumlahSoal . '</td>';
                    $html .= '      <td style="border: 1px solid #000000; padding: 4px;">' . e($soalData['level_kognitif'] ?? '-') . '</td>';
                    $html .= '      <td style="border: 1px solid #000000; padding: 4px;">' . e($soalData['tipe_soal'] ?? '-') . '</td>';
                    $html .= '      <td class="text-left" style="padding: 4px; border: 1px solid #000000;">' . $dosenNameHtml . '</td>';
                    $html .= '      <td style="border: 1px solid #000000; padding: 4px;">' . (float)round($bobot, 2) . '%</td>';
                    $html .= '  </tr>';
                }
                
                $html .= '  <tr class="font-bold text-center" style="font-size: 9pt;">';
                $html .= '      <td colspan="3" class="text-right" style="padding-right: 10px; background-color: #f8f9fa; border: 1px solid #000000;">TOTAL</td>';
                $html .= '      <td style="background-color: #f8f9fa; border: 1px solid #000000; padding: 4px;">' . $totalSoal . '</td>';
                $html .= '      <td colspan="3" style="background-color: #f8f9fa; border: 1px solid #000000;"></td>';
                $html .= '      <td style="background-color: #f8f9fa; border: 1px solid #000000; padding: 4px;">' . (int) ceil(round($totalBobot, 4)) . '%</td>';
                $html .= '  </tr>';
            }
            
            $html .= '</table>';
            
            return $html;
        };
    @endphp

    <h3 class="font-bold text-navy mt-4" style="font-size: 12pt; border-bottom: 2px solid #1a365d; padding-bottom: 4px;">A. Ujian Tengah Semester (UTS)</h3>
    <div style="margin-bottom: 20px;">
        {!! $renderExamSection('UTS', $uts, $rps) !!}
    </div>

    <h3 class="font-bold text-navy mt-4" style="font-size: 12pt; border-bottom: 2px solid #1a365d; padding-bottom: 4px;">B. Ujian Akhir Semester (UAS)</h3>
    <div>
        {!! $renderExamSection('UAS', $uas, $rps) !!}
    </div>
</div>

<!-- PAGE KELENGKAPAN RPS -->
<div class="page-break">
    <div style="font-family: Arial, sans-serif; font-size: 10px; color: #333; line-height: 1.3;">
        <div style="text-align: center; margin-bottom: 15px;">
            <h2 style="margin: 0; font-size: 13px; text-transform: uppercase; color: #1a365d; font-weight: bold;">{{ strtoupper(config('simpobe.institution.university_name', 'Universitas Darwan Ali')) }}</h2>
            <div style="font-weight: bold; margin-top: 3px; font-size: 11px; color: #1a365d;">CEK KELENGKAPAN DOKUMEN RENCANA PEMBELAJARAN SEMESTER (RPS)</div>
        </div>

        <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 10px;">
            <tr>
                <td style="padding: 2px 0; font-weight: bold; width: 20%;">Mata Kuliah</td>
                <td style="padding: 2px 0; width: 2%;">:</td>
                <td style="padding: 2px 0;">{{ $rps->mataKuliah?->nama_mk }} ({{ $rps->kode_mk }})</td>
            </tr>
            <tr>
                <td style="padding: 2px 0; font-weight: bold;">Program Studi</td>
                <td>:</td>
                <td>{{ $displayProdiName ?: ($prodi?->nama_prodi ?? '-') }}</td>
            </tr>
            <tr>
                <td style="padding: 2px 0; font-weight: bold;">Tahun Ajaran</td>
                <td>:</td>
                <td>{{ $rps->tahun_ajaran }}</td>
            </tr>
            <tr>
                <td style="padding: 2px 0; font-weight: bold;">Dosen Koordinator</td>
                <td>:</td>
                <td>{{ $koordinatorName }}</td>
            </tr>
            <tr>
                <td style="padding: 2px 0; font-weight: bold;">Tanggal Dibuat</td>
                <td>:</td>
                <td>{{ $tglDibuat ?? ($rps->created_at ? $rps->created_at->translatedFormat('d F Y') : date('d F Y')) }}</td>
            </tr>
        </table>

        <table style="width: 100%; border-collapse: collapse; margin-top: 5px; font-size: 10px;">
            <thead>
                <tr>
                    <th rowspan="2" style="border: 1px solid #000; padding: 4px; background-color: #f2f2f2; width: 5%; text-align: center;">No</th>
                    <th rowspan="2" style="border: 1px solid #000; padding: 4px; background-color: #f2f2f2; text-align: left;">Aspek</th>
                    <th colspan="2" style="border: 1px solid #000; padding: 4px; background-color: #f2f2f2; text-align: center; width: 20%;">Kelengkapan</th>
                </tr>
                <tr>
                    <th style="border: 1px solid #000; padding: 4px; background-color: #f2f2f2; text-align: center; width: 10%;">Sesuai</th>
                    <th style="border: 1px solid #000; padding: 4px; background-color: #f2f2f2; text-align: center; width: 10%;">Tidak Sesuai</th>
                </tr>
            </thead>
            <tbody>
                <tr style="font-weight: bold; background-color: #fafafa;">
                    <td style="border: 1px solid #000; padding: 4px; text-align: center;">A.</td>
                    <td colspan="3" style="border: 1px solid #000; padding: 4px;">Kelengkapan komponen PPP/RPS:</td>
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
                        <td style="border: 1px solid #000; padding: 4px; text-align: center; font-weight: bold;">{{ $num }}</td>
                        <td style="border: 1px solid #000; padding: 4px;">{{ $data[0] }}</td>
                        <td style="border: 1px solid #000; padding: 4px; text-align: center; font-family: DejaVu Sans, sans-serif; font-size: 11px;">
                            @if($data[1])
                                &#10003;
                            @endif
                        </td>
                        <td style="border: 1px solid #000; padding: 4px; text-align: center; font-family: DejaVu Sans, sans-serif; font-size: 11px;">
                            @if(!$data[1])
                                &#10007;
                            @endif
                        </td>
                    </tr>
                @endforeach

                <tr>
                    <td style="border: 1px solid #000; padding: 4px; text-align: center; font-weight: bold;">7</td>
                    <td style="border: 1px solid #000; padding: 4px; font-weight: bold;">Capaian Pembelajaran:</td>
                    <td style="border: 1px solid #000; padding: 4px; text-align: center; font-family: DejaVu Sans, sans-serif; font-size: 11px;">
                        @if($details['cpl'] && $details['cpmk'] && $details['subCpmk'] && $details['korelasi'])
                            &#10003;
                        @endif
                    </td>
                    <td style="border: 1px solid #000; padding: 4px; text-align: center; font-family: DejaVu Sans, sans-serif; font-size: 11px;">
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
                        <td style="border: 1px solid #000; padding: 4px;"></td>
                        <td style="border: 1px solid #000; padding: 4px; padding-left: 20px; color: #555;">{{ $letter }}. &nbsp; {{ $data[0] }}</td>
                        <td style="border: 1px solid #000; padding: 4px; text-align: center; font-family: DejaVu Sans, sans-serif; font-size: 11px;">
                            @if($data[1])
                                &#10003;
                            @endif
                        </td>
                        <td style="border: 1px solid #000; padding: 4px; text-align: center; font-family: DejaVu Sans, sans-serif; font-size: 11px;">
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
                        <td style="border: 1px solid #000; padding: 4px; text-align: center; font-weight: bold;">{{ $num }}</td>
                        <td style="border: 1px solid #000; padding: 4px;">{{ $data[0] }}</td>
                        <td style="border: 1px solid #000; padding: 4px; text-align: center; font-family: DejaVu Sans, sans-serif; font-size: 11px;">
                            @if($data[1])
                                &#10003;
                            @endif
                        </td>
                        <td style="border: 1px solid #000; padding: 4px; text-align: center; font-family: DejaVu Sans, sans-serif; font-size: 11px;">
                            @if(!$data[1])
                                &#10007;
                            @endif
                        </td>
                    </tr>
                @endforeach

                <tr style="border-top: 2px solid #000;">
                    <td style="border: 1px solid #000; padding: 4px; text-align: center; font-weight: bold;">B.</td>
                    <td style="border: 1px solid #000; padding: 4px; font-weight: bold;">Koordinator melakukan pendistribusian RPS ke mahasiswa melalui SCALSA</td>
                    <td style="border: 1px solid #000; padding: 4px; text-align: center; font-family: DejaVu Sans, sans-serif; font-size: 11px;">
                        @if($rps->distribusi_scalsa)
                            &#10003;
                        @endif
                    </td>
                    <td style="border: 1px solid #000; padding: 4px; text-align: center; font-family: DejaVu Sans, sans-serif; font-size: 11px;">
                        @if(!$rps->distribusi_scalsa)
                            &#10007;
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>

        <div style="margin-top: 20px; float: right; width: 40%; text-align: left; font-size: 10px;">
            <div>{{ config('simpobe.institution.city', 'Sampit') }}, {{ $tglPengesahan }}</div>
            <div style="font-weight: bold; margin-top: 3px;">Mengesahkan,</div>
            <div style="font-weight: bold;">{{ $verifierTitle ?? 'Ketua Program Studi' }}</div>
            <div style="height: 45px; line-height: 45px; margin-bottom: 5px;">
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
        <div style="clear: both;"></div>
    </div>
</div>
</div>
@if(!empty($isManual))
</div>
@endif
</body>
</html>
