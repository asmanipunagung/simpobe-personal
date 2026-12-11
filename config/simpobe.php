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

    'owner' => [
        'name' => env('SIMPOBE_OWNER_NAME', 'Agung Purwanto, M.Kom.'),
        'email' => env('SIMPOBE_OWNER_EMAIL', 'agoeng@si-unda.local'),
        'password' => env('SIMPOBE_OWNER_PASSWORD', 'password123'),
        'nuptk' => env('SIMPOBE_OWNER_NUPTK', '1146760661130213'),
    ],

    'institution' => [
        'university_name' => env('SIMPOBE_UNIVERSITY_NAME', 'Universitas Darwan Ali'),
        'university_short' => env('SIMPOBE_UNIVERSITY_SHORT', 'UNDA'),
        'city' => env('SIMPOBE_CITY', 'Sampit'),
        'qa_code' => env('SIMPOBE_QA_CODE', 'UNDA.FIKOM.SI.RPS'),
    ],
];
