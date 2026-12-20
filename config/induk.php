<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Server Pusat Data Induk (induk.muhijunior.id)
    |--------------------------------------------------------------------------
    |
    | Konfigurasi integrasi sinkronisasi data master KAIH Muhijunior dari
    | Pusat Data Induk (https://induk.muhijunior.id).
    | API bersifat publik (tanpa API key / bearer token), namun token tetap
    | didukung secara opsional jika suatu saat diaktifkan.
    |
    */

    'base_url'   => env('INDUK_BASE_URL', 'https://induk.muhijunior.id'),
    'api_key'    => env('INDUK_API_KEY', ''),
    'token'      => env('INDUK_BEARER_TOKEN', env('INDUK_API_KEY', '')),
    'timeout'    => (int) env('INDUK_TIMEOUT', 30),
    'verify_ssl' => (bool) env('INDUK_VERIFY_SSL', true),

    /*
    |--------------------------------------------------------------------------
    | Endpoints API Data Induk
    |--------------------------------------------------------------------------
    */
    'endpoints' => [
        'teachers'       => env('INDUK_ENDPOINT_TEACHERS', '/api/ptk/guru'),
        'tendik'         => env('INDUK_ENDPOINT_TENDIK', '/api/ptk/tendik'),
        'students'       => env('INDUK_ENDPOINT_STUDENTS', '/api/peserta-didik'),
        'academic_years' => env('INDUK_ENDPOINT_ACADEMIC_YEARS', '/api/v1/academic-years'),
        'classes'        => env('INDUK_ENDPOINT_CLASSES', '/api/v1/classes'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Password untuk Akun Baru yang Terbuat saat Sinkronisasi
    |--------------------------------------------------------------------------
    */
    'default_user_password' => env('INDUK_DEFAULT_PASSWORD', 'muhijunior123'),

    /*
    |--------------------------------------------------------------------------
    | Katalog Fallback Wali Kelas Data Induk (jika endpoint classes 404)
    |--------------------------------------------------------------------------
    */
    'fallback_academic_years' => [
        ['code' => '2026/2027-GANJIL', 'name' => '2026/2027 Ganjil', 'year' => '2026/2027', 'is_active' => true],
        ['code' => '2025/2026-GENAP',  'name' => '2025/2026 Genap',  'year' => '2025/2026', 'is_active' => false],
    ],
];
