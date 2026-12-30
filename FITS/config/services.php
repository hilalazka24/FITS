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

    // MyITS SSO (OpenID Connect). Isi di .env setelah aplikasi FITS didaftarkan ke DPTSI ITS.
    // Jika MYITS_CLIENT_ID kosong, FITS memakai mode simulasi login (untuk pengembangan).
    'myits' => [
        'client_id' => env('MYITS_CLIENT_ID'),
        'client_secret' => env('MYITS_CLIENT_SECRET'),
        'authorize_url' => env('MYITS_AUTHORIZE_URL'),
        'token_url' => env('MYITS_TOKEN_URL'),
        'userinfo_url' => env('MYITS_USERINFO_URL'),
        'scope' => env('MYITS_SCOPE', 'openid profile email'),
    ],

    // Supabase Storage untuk foto barang (dipakai Controller::unggah_foto_ke_supabase).
    'supabase' => [
        'url' => env('SUPABASE_URL'),
        'service_key' => env('SUPABASE_SERVICE_KEY'),
        'bucket' => env('SUPABASE_BUCKET', 'foto-barang'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
