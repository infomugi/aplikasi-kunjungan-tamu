<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'minio'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        // Berkas tamu: tanpa URL dan tanpa 'serve'. Unduhan hanya lewat
        // UnduhBerkasKunjunganController (Policy, tautan 5 menit, audit).
        'kunjungan' => [
            'driver' => 'local',
            'root' => storage_path('app/private/berkas-kunjungan'),
            'visibility' => 'private',
            'throw' => true,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

        'minio' => [
            'driver' => 's3',
            'key' => env('MINIO_KEY', ''),
            'secret' => env('MINIO_SECRET', ''),
            'region' => env('MINIO_REGION', 'us-east-1'),
            'bucket' => env('MINIO_BUCKET', 'aplikasi-website-kormi'),
            'url' => env('MINIO_URL', 'https://bedasdata.bandungkab.go.id'),
            'endpoint' => env('MINIO_ENDPOINT', 'https://bedasdataapi.bandungkab.go.id'),
            'use_path_style_endpoint' => true,
            'throw' => true,
            'report' => false,
            'visibility' => 'private',
        ],

        'supabase' => [
            'driver' => 's3',
            'key' => env('SUPABASE_STORAGE_KEY', env('AWS_ACCESS_KEY_ID', '')),
            'secret' => env('SUPABASE_STORAGE_SECRET', env('AWS_SECRET_ACCESS_KEY', '')),
            'region' => env('SUPABASE_STORAGE_REGION', 'ap-southeast-1'),
            'bucket' => env('SUPABASE_STORAGE_BUCKET', 'website-starterkit-laravel'),
            'url' => env('SUPABASE_STORAGE_URL', env('SUPABASE_URL', 'https://cjvwmyzgmzwfdunjjwyu.supabase.co') . '/storage/v1/object/public/' . env('SUPABASE_STORAGE_BUCKET', 'website-starterkit-laravel')),
            'endpoint' => env('SUPABASE_STORAGE_ENDPOINT', env('SUPABASE_URL', 'https://cjvwmyzgmzwfdunjjwyu.supabase.co') . '/storage/v1/s3'),
            'use_path_style_endpoint' => env('SUPABASE_STORAGE_USE_PATH_STYLE', true),
            'throw' => false,
            'report' => false,
            'visibility' => 'public',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
