<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;

$app = Application::configure(basePath: dirname(__DIR__))

    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware): void {
        //
    })

    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })

    ->create();

$app->afterBootstrapping(
    LoadEnvironmentVariables::class,
    function () use ($app) {

        $role = env('SERVER_ROLE');

        if (in_array($role, ['LOCAL', 'CLOUD'], true)) {

            $app->useStoragePath(
                $app->basePath(
                    'storage/' . strtolower($role)
                )
            );

        }
    }
);

return $app;    