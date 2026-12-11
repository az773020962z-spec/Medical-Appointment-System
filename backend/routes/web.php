<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;

// ==========================================
// Server Health Check
// ==========================================

Route::get('/health', function () {

    abort_unless(
        in_array(request()->server('REMOTE_ADDR'), [
            '127.0.0.1',
            '::1',
        ], true),
        403
    );

    $role = config('server.role');

    $expectedDatabase = match ($role) {
        'LOCAL' => 'medical_local',
        'CLOUD' => 'medical_cloud',
        default => null,
    };

    $database = DB::selectOne(
        'SELECT
            DATABASE() AS db,
            @app_server AS server_role,
            @@session.time_zone AS timezone,
            VERSION() AS version'
    );

    $healthy =
        $expectedDatabase !== null
        && $database->db === $expectedDatabase
        && $database->server_role === $role
        && $database->timezone === '+00:00';

    return response()->json([

        'status' => $healthy ? 'ok' : 'error',
        'application' => config('app.name'),
        'environment' => app()->environment(),
        'debug' => config('app.debug'),

        'server' => [
            'role' => $role,
            'id' => config('server.id'),
            'peer_url' => config('server.peer_url'),
        ],

        'database' => [
            'name' => $database->db,
            'expected_name' => $expectedDatabase,
            'server_role' => $database->server_role,
            'timezone' => $database->timezone,
            'version' => $database->version,
        ],

        'timestamp' => now()->toIso8601String(),

    ], $healthy ? 200 : 503);
});


// ==========================================
// Temporary Session Isolation Test
// ==========================================

Route::get('/session-test', function () {

    abort_unless(
        config('app.debug')
        && in_array(
            config('server.role'),
            ['LOCAL', 'CLOUD'],
            true
        )
        && in_array(request()->server('REMOTE_ADDR'), [
            '127.0.0.1',
            '::1',
        ], true),
        404
    );

    $counter = session()->get('isolation_counter', 0);

    $counter++;

    session()->put('isolation_counter', $counter);

    return response()->json([

        'status' => 'ok',
        'server_role' => config('server.role'),
        'session_driver' => config('session.driver'),
        'session_cookie' => config('session.cookie'),
        'counter' => $counter,

    ])->header('Cache-Control', 'no-store');
});