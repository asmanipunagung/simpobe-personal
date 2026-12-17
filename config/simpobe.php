<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Personal Single-Lecturer Mode
    |--------------------------------------------------------------------------
    |
    | Saat bernilai true, aplikasi beroperasi dalam mode ruang kerja pribadi
    | dosen pengampu (registrasi publik nonaktif, seluruh rute dikunci login,
    | menu multi-dosen/fakultas disembunyikan, dan self-verification aktif).
    | Ubah ke false saat siap dinaikkan ke skala 1 Program Studi penuh.
    |
    */
    'personal_mode' => filter_var(env('SIMPOBE_PERSONAL_MODE', true), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | Legacy Unmapped MK Visibility
    |--------------------------------------------------------------------------
    |
    | Kompatibilitas data lama: MK yang belum memiliki baris di mk_pengampu tetap
    | dapat diakses dosen seperti perilaku sebelum pemetaan pengampu lengkap.
    | Matikan (false) setelah impor mk_pengampu selesai agar akses wajib berbasis
    | pemetaan pengampu. Risiko saat true: semua dosen dapat melihat/mengubah
    | portofolio dan penilaian MK yang belum terpetakan.
    |
    */
    'legacy_unmapped_mk_visible' => filter_var(env('SIMPOBE_LEGACY_UNMAPPED_MK_VISIBLE', true), FILTER_VALIDATE_BOOL),

    'owner' => [
        'name' => env('SIMPOBE_OWNER_NAME', 'Agung Purwanto, M.Kom.'),
        'email' => env('SIMPOBE_OWNER_EMAIL', 'agoeng@si-unda.local'),
        'password' => env('SIMPOBE_OWNER_PASSWORD'),
        'nuptk' => env('SIMPOBE_OWNER_NUPTK'),
    ],

    'institution' => [
        'university_name' => env('SIMPOBE_UNIVERSITY_NAME', 'Universitas Darwan Ali'),
        'university_short' => env('SIMPOBE_UNIVERSITY_SHORT', 'UNDA'),
        'city' => env('SIMPOBE_CITY', 'Sampit'),
        'qa_code' => env('SIMPOBE_QA_CODE', 'UNDA.FIKOM.SI.RPS'),
    ],
];
