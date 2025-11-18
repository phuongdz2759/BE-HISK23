<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'dynamic.db' => \App\Http\Middleware\DynamicDB::class,
            'BacSiMiddleware'    =>  \App\Http\Middleware\BacSiMiddleware::class,
            'BenhNhanMiddleware' =>  \App\Http\Middleware\BenhNhanMiddleware::class,
            'AdminMiddleware'     =>  \App\Http\Middleware\AdminMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
