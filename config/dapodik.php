<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Default Web Service Dapodik
    |--------------------------------------------------------------------------
    | Nilai ini dipakai sebagai fallback apabila pengaturan di database belum diisi.
    | Operator sekolah dapat mengubahnya langsung melalui menu Pengaturan Dapodik.
    */
    'base_url' => env('DAPODIK_BASE_URL', 'http://localhost:5774'),
    'npsn' => env('DAPODIK_NPSN', ''),
    'token' => env('DAPODIK_TOKEN', ''),
    'timeout' => (int) env('DAPODIK_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Sync Bridge Secret (untuk deployment VPS Online)
    |--------------------------------------------------------------------------
    | Digunakan oleh skrip/agent lokal di komputer server Dapodik sekolah untuk
    | mengirim (push) JSON hasil Web Service lokal ke server VPS online.
    */
    'sync_bridge_secret' => env('DAPODIK_SYNC_BRIDGE_SECRET', ''),

    /*
    |--------------------------------------------------------------------------
    | Endpoint Standar Web Service Lokal Dapodik
    |--------------------------------------------------------------------------
    */
    'endpoints' => [
        'sekolah' => '/WebService/getSekolah',
        'pengguna' => '/WebService/getPengguna',
        'gtk' => '/WebService/getGtk',
        'rombel' => '/WebService/getRombonganBelajar',
        'peserta_didik' => '/WebService/getPesertaDidik',
    ],
];
