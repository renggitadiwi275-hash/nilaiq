<?php

/*
|--------------------------------------------------------------------------
| NILAIQ Application Bootstrap
|--------------------------------------------------------------------------
| Struktur klasik Laravel 10 (Kernel + Provider). Struktur ini juga didukung
| penuh oleh Laravel 11, sehingga Composer dapat memilih versi framework
| yang sesuai dengan versi PHP di komputer/hosting Anda.
*/

$app = new Illuminate\Foundation\Application(
    $_ENV['APP_BASE_PATH'] ?? dirname(__DIR__)
);

$app->singleton(
    Illuminate\Contracts\Http\Kernel::class,
    App\Http\Kernel::class
);

$app->singleton(
    Illuminate\Contracts\Console\Kernel::class,
    App\Console\Kernel::class
);

$app->singleton(
    Illuminate\Contracts\Debug\ExceptionHandler::class,
    App\Exceptions\Handler::class
);

return $app;
