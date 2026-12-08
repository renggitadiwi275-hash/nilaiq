<?php

use Illuminate\Support\Facades\Facade;
use Illuminate\Support\ServiceProvider;

return [

    'name' => env('APP_NAME', 'NILAIQ'),

    'tagline' => 'Beyond Grades, Towards Growth.',

    'env' => env('APP_ENV', 'production'),

    'debug' => (bool) env('APP_DEBUG', false),

    'url' => env('APP_URL', 'http://localhost'),

    'asset_url' => env('ASSET_URL'),

    'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta'),

    'locale' => env('APP_LOCALE', 'id'),

    'fallback_locale' => 'id',

    'faker_locale' => 'id_ID',

    'key' => env('APP_KEY'),

    'previous_keys' => [],

    'cipher' => 'AES-256-CBC',

    'maintenance' => [
        'driver' => 'file',
    ],

    // Paksa URL https (aktifkan di hosting yang memakai HTTPS di balik proxy).
    'force_https' => (bool) env('APP_FORCE_HTTPS', false),

    // Mode demo: menampilkan akun demo di halaman login.

    'providers' => ServiceProvider::defaultProviders()->merge([
        App\Providers\AppServiceProvider::class,
        App\Providers\RouteServiceProvider::class,
    ])->toArray(),

    'aliases' => Facade::defaultAliases()->merge([
        // 'Pdf' => Barryvdh\DomPDF\Facade\Pdf::class,
    ])->toArray(),

];
