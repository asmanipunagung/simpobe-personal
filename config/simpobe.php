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
];
