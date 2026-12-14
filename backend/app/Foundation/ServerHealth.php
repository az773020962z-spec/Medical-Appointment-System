<?php

namespace App\Foundation;

use Illuminate\Support\Facades\DB;

class ServerHealth
{
    public function inspect(): array
    {
        $role = config('server.role');
        $expected = match ($role) {
            'LOCAL' => 'medical_local',
            'CLOUD' => 'medical_cloud',
            default => null,
        };
        $row = DB::selectOne('SELECT DATABASE() AS db, @app_server AS server_role,
            @@session.time_zone AS timezone, VERSION() AS version');
        $healthy = $expected !== null && $row->db === $expected
            && $row->server_role === $role && $row->timezone === '+00:00';

        return [
            'status' => $healthy ? 'ok' : 'error',
            'application' => config('app.name'),
            'environment' => app()->environment(),
            'debug' => config('app.debug'),
            'server' => ['role' => $role, 'id' => config('server.id'), 'peer_url' => config('server.peer_url')],
            'database' => ['name' => $row->db, 'expected_name' => $expected,
                'server_role' => $row->server_role, 'timezone' => $row->timezone, 'version' => $row->version],
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
