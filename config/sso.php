<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Server SSO Muhijunior (OAuth2 / Laravel Passport)
    |--------------------------------------------------------------------------
    |
    | Autentikasi terpusat untuk guru, wali kelas, guru BK, admin, dan siswa
    | KAIH Muhijunior menggunakan https://sso.muhijunior.id.
    |
    | Daftarkan redirect URI berikut di panel SSO:
    | https://kaih.muhijunior.id/auth/sso/callback
    |
    */

    'base_url'      => env('SSO_BASE_URL', 'https://sso.muhijunior.id'),
    'client_id'     => env('SSO_CLIENT_ID', ''),
    'client_secret' => env('SSO_CLIENT_SECRET', ''),
    'redirect_uri'  => env('SSO_REDIRECT_URI', env('APP_URL', 'https://kaih.muhijunior.id') . '/auth/sso/callback'),
    'scopes'        => env('SSO_SCOPES', ''),
    'timeout'       => (int) env('SSO_TIMEOUT', 15),
    'verify_ssl'    => (bool) env('SSO_VERIFY_SSL', true),

    'endpoints' => [
        'authorize' => env('SSO_ENDPOINT_AUTHORIZE', '/oauth/authorize'),
        'token'     => env('SSO_ENDPOINT_TOKEN', '/oauth/token'),
        'user'      => env('SSO_ENDPOINT_USER', '/api/user'),
        'logout'    => env('SSO_ENDPOINT_LOGOUT', '/logout'),
    ],
];
