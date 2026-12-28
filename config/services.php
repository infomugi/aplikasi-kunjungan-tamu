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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'evolution' => [
        'url' => env('EVOLUTION_API_URL', 'http://localhost:8080'),
        'api_key' => env('EVOLUTION_API_KEY', ''),
        'instance' => env('EVOLUTION_INSTANCE_NAME', 'kormi-notif'),
    ],

    'openrouter' => [
        'url' => env('OPENROUTER_URL', 'https://openrouter.ai/api/v1'),
        'key' => env('OPENROUTER_API_KEY', ''),
        'model' => env('OPENROUTER_MODEL', 'openai/gpt-4o-mini'),
        'model_chat' => env('OPENROUTER_MODEL_CHAT', 'deepseek/deepseek-v4.1-flash'),
        'model_resume' => env('OPENROUTER_MODEL_RESUME', 'openai/gpt-4o-mini'),
    ],

    'cron' => [
        // Token pemanggil endpoint /api/cron/berita/*. Vercel Cron mengirimnya
        // otomatis sebagai header Authorization: Bearer bila env ini ada.
        'secret' => env('CRON_SECRET', ''),
    ],

    'youtube' => [
        // Opsional: hanya untuk enrichment durasi lewat YouTube Data API v3.
        // Bisa juga disimpan lewat halaman admin Sumber Video (prioritas lebih tinggi).
        'key' => env('YOUTUBE_API_KEY', ''),
    ],

    'geocoding' => [
        'nominatim_url' => env('NOMINATIM_URL', 'https://nominatim.openstreetmap.org'),
        'user_agent' => env('NOMINATIM_USER_AGENT', 'KormiLaporWarga/1.0 (+https://kormi-starterkit-laravel.test)'),
        'timeout' => (int) env('GEOCODING_TIMEOUT', 10),
        'bigdatacloud' => filter_var(env('GEOCODING_BIGDATACLOUD', true), FILTER_VALIDATE_BOOL),
    ],

];
