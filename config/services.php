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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

   'foto' => [
        'gis_base'        => env('GIS_FOTO_BASE_URL', 'http://192.168.0.22/GIS/foto'),
        'production_base' => env('PRODUCTION_FOTO_BASE_URL', 'http://192.168.0.22/production/public/foto'),
        'sample_base'     => env('SAMPLE_FOTO_BASE_URL', 'http://192.168.0.22/SOM/public/foto'),
    ],

    // aplikasi HRD (SPL): foto karyawan kar.fotoweb "../upload/foto/..." dibuka dari sini (sama dengan production_Live APP_HRD)
    'hrd' => [
        'url' => env('APP_HRD', 'http://192.168.0.22/HRD'),
    ],

    'packing' => [
        'url' => env('PACKING_API_URL', 'http://192.168.0.22/finishing-packing'),
        // wajib dikirim ke API Packing List (header X-Api-Key) -- lihat Http::packing()
        'key' => env('PACKING_API_KEY'),
    ],

    // Realtime Security Gate & halaman Shipment packinglist lewat websocket (server laravel-websockets SPS).
    // channel harus SAMA dengan REALTIME_CHANNEL di packinglist pasangannya; kosong = nonaktif.
    'realtime' => [
        'channel' => env('REALTIME_CHANNEL'),
        'app_id'  => env('REALTIME_APP_ID'),
        'key'     => env('REALTIME_KEY'),
        'secret'  => env('REALTIME_SECRET'),
        'host'    => env('REALTIME_HOST'),
        'port'    => env('REALTIME_PORT', 6001),
        'scheme'  => env('REALTIME_SCHEME', 'http'),
    ],

    // laporan packing list (PDF) di aplikasi finishing-packing, dibuka langsung dari browser
    // 'finishing_packing' => [
    //     'url' => env('FINISHING_PACKING_URL', 'http://192.168.0.22/finishing-packing'),
    // ],

];
