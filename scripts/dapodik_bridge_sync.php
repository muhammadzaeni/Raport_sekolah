<?php

/**
 * Skrip Ringan "Sync Bridge" untuk dijalankan di Komputer Server Dapodik Sekolah
 * ketika aplikasi e-Rapor SMA sudah di-hosting di VPS Online.
 *
 * Cara pakai:
 *   php scripts/dapodik_bridge_sync.php
 */

$dapodikUrl = 'http://localhost:5774';
$npsn = 'ISI_NPSN_SEKOLAH';
$dapodikToken = 'ISI_TOKEN_WEB_SERVICE_DAPODIK';

$vpsEndpoint = 'https://erapor.sekolahanda.sch.id/api/v1/dapodik-push';
$bridgeSecret = 'ubah-dengan-secret-panjang-dan-acak'; // Harus sama dengan DAPODIK_SYNC_BRIDGE_SECRET di .env VPS

function fetchDapodik(string $url, string $token): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Authorization: Bearer '.$token,
        ],
    ]);
    $body = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err || $code >= 400) {
        throw new RuntimeException("Gagal tarik {$url} (HTTP {$code}): {$err} {$body}");
    }

    return json_decode($body, true) ?: [];
}

$payload = [
    'sekolah' => fetchDapodik("{$dapodikUrl}/WebService/getSekolah?npsn={$npsn}", $dapodikToken),
    'gtk' => fetchDapodik("{$dapodikUrl}/WebService/getGtk?npsn={$npsn}", $dapodikToken),
    'rombel' => fetchDapodik("{$dapodikUrl}/WebService/getRombonganBelajar?npsn={$npsn}", $dapodikToken),
    'peserta_didik' => fetchDapodik("{$dapodikUrl}/WebService/getPesertaDidik?npsn={$npsn}", $dapodikToken),
];

$ch = curl_init($vpsEndpoint);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_TIMEOUT => 60,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Accept: application/json',
        'X-Sync-Secret: '.$bridgeSecret,
    ],
    CURLOPT_POSTFIELDS => json_encode($payload),
]);
$res = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP {$httpCode}: {$res}\n";
