<?php

use App\Foundation\RoleApplication;
use App\Http\Middleware\RequestId;
use App\Shared\Infrastructure\TechnicalErrorLog;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = RoleApplication::configure(basePath: dirname(__DIR__))

    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(RequestId::class);
        $middleware->web(append: [\App\Http\Middleware\StaffSecurityGate::class]);
        $middleware->trimStrings(except: ['pin', 'otp', 'invitation']);
        //
    })

    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['pin', 'otp', 'invitation', 'account_number', 'password', 'password_confirmation', 'current_password']);
        $exceptions->report(TechnicalErrorLog::capture(...));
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
                    'storage/'.strtolower($role)
                )
            );

        }
    }
);

return $app;
