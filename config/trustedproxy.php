<?php

$proxies = env('TRUSTED_PROXIES');

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Alamat IP atau CIDR reverse proxy TLS yang dipercaya oleh aplikasi
    | (pisahkan dengan koma, atau "*" jika container hanya dapat diakses
    | melalui reverse proxy internal). Kosongkan bila tidak di belakang proxy.
    |
    */

    'proxies' => is_string($proxies) && trim($proxies) !== '' ? trim($proxies) : null,

];
