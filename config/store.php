<?php

// Tautan di footer toko. Hanya alamat https:// lengkap yang ditampilkan; yang kosong disembunyikan.
return [
    'social' => [
        'instagram' => env('STORE_INSTAGRAM_URL'),
        'tiktok' => env('STORE_TIKTOK_URL'),
        'facebook' => env('STORE_FACEBOOK_URL'),
        'youtube' => env('STORE_YOUTUBE_URL'),
    ],
    'apps' => [
        'google_play' => env('STORE_GOOGLE_PLAY_URL'),
        'app_store' => env('STORE_APP_STORE_URL'),
    ],
];
