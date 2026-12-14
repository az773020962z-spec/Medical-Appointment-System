<?php

use App\Foundation\RoleApplication;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;

$app = RoleApplication::configure(basePath: dirname(__DIR__))

    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\App\Http\Middleware\RequestId::class);
        //
    })

    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(\App\Http\Controllers\TechnicalDiagnosticsController::capture(...));
        //
    })

    ->create();

$app->beforeBootstrapping(LoadEnvironmentVariables::class, function (RoleApplication $app): void {
    $app->selectRoleEnvironment();
});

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