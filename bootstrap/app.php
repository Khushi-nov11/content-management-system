<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // web: __DIR__.'/../routes/web.php',
        web: [
            base_path('routes/web.php'),
        ],
        api:[
            base_path('routes/cms.php'),
        ],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',

    )
    ->withMiddleware(function (Middleware $middleware): void {
        Illuminate\Http\Middleware\HandleCors::class;
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        Illuminate\Http\Middleware\HandleCors::class;
    })->create();


