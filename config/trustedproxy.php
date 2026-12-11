<?php

$proxies = trim((string) env('TRUSTED_PROXIES', ''));

return [

    // IP load balancer atau CDN di depan aplikasi, dipisah koma. Kosong = header X-Forwarded-* diabaikan,
    // supaya pengunjung tidak bisa memalsukan IP untuk mengakali batas percobaan login.
    'proxies' => $proxies === '' ? null : array_map('trim', explode(',', $proxies)),

];
