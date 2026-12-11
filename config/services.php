<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // API JNE online shop (FSD §6). Host dan kredensial diberikan JNE saat onboarding.
    'jne' => [
        'base_url' => env('JNE_BASE_URL'),
        'username' => env('JNE_USERNAME'),
        'api_key' => env('JNE_API_KEY'),
        'branch' => env('JNE_BRANCH'),
        'cust_no' => env('JNE_CUST_NO'),
        'origin_code' => env('JNE_ORIGIN_CODE'),
        'timeout' => 5,
    ],

    // Xendit Invoice API (FSD §5). Mode test memakai secret key xnd_development_...
    'xendit' => [
        'base_url' => env('XENDIT_BASE_URL', 'https://api.xendit.co'),
        'secret_key' => env('XENDIT_SECRET_KEY'),
        'callback_token' => env('XENDIT_CALLBACK_TOKEN'),
        'timeout' => 10,
    ],

    // Login Google untuk pembeli (FR-01). Redirect relatif memakai APP_URL; daftarkan URL lengkapnya
    // (mis. https://domain/auth/google/callback) di Google Cloud Console. Kosong = tombol disembunyikan.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
