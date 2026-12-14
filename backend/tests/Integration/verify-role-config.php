<?php

use Symfony\Component\Process\Process;

chdir(dirname(__DIR__, 2));
require 'vendor/autoload.php';

function verify(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

function artisan(string $command, string $role): void
{
    (new Process([PHP_BINARY, 'artisan', $command, '--env='.$role]))->mustRun();
}

function inspectRole(string $role, bool $cached): void
{
    $probe = <<<'PHP'
    require 'vendor/autoload.php';
    $app = require 'bootstrap/app.php';
    $app->loadEnvironmentFrom('.env.'.$argv[1]);
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    echo json_encode([config('server.role'), config('database.connections.mysql.database'),
        config('queue.connections.database.queue'), realpath(storage_path()), $app->configurationIsCached(),
        basename($app->getCachedConfigPath())], JSON_THROW_ON_ERROR);
    PHP;
    $process = new Process([PHP_BINARY, '-r', $probe, '--', $role]);
    $process->mustRun();
    $result = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
    verify($result === [strtoupper($role), 'medical_'.$role, 'medical_'.$role,
        realpath('storage/'.$role), $cached, 'config-'.$role.'.php'], "Configuration mismatch for $role");
}

function startServer(string $role): array
{
    // Ask Windows for a free loopback port. Leave existing dev servers alone.
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    $port = substr(strrchr($address, ':'), 1);
    $process = new Process([PHP_BINARY, 'artisan', 'serve', '--env='.$role, '--host=127.0.0.1',
        '--port='.$port, '--tries=1']);
    $process->start();

    return [$process, 'http://'.$address.'/health'];
}

function verifyServer(array $server, string $role): void
{
    [$process, $url] = $server;
    $context = stream_context_create(['http' => ['timeout' => 1]]);
    for ($i = 0; $i < 40; $i++) {
        verify($process->isRunning(), "$role server exited");
        $body = @file_get_contents($url, false, $context);
        if ($body !== false) {
            $data = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
            verify($data['status'] === 'ok' && $data['server']['role'] === strtoupper($role)
                && $data['database']['name'] === 'medical_'.$role, "$role HTTP identity mismatch");
            return;
        }
        usleep(150000);
    }
    throw new RuntimeException("$role health check timed out");
}

$roles = ['local', 'cloud'];
$paths = [];
foreach ($roles as $role) {
    $paths[$role] = "bootstrap/cache/config-$role.php";
    verify(! file_exists($paths[$role]), "Existing $role cache; run in an uncached dev checkout");
    inspectRole($role, false);
}
$servers = [];
$built = [];
try {
    foreach ($roles as $role) {
        $built[] = $role;
        artisan('config:cache', $role);
        inspectRole($role, true);
        if ($role === 'local') {
            $localHash = hash_file('sha256', $paths['local']);
            inspectRole('cloud', false);
        }
    }
    verify(hash_file('sha256', $paths['local']) === $localHash, 'Cloud build changed local cache');
    foreach ($roles as $role) {
        $servers[$role] = startServer($role);
        verifyServer($servers[$role], $role);
    }
    foreach ($roles as $role) {
        $other = $role === 'local' ? 'cloud' : 'local';
        $hash = hash_file('sha256', $paths[$other]);
        $servers[$role][0]->stop();
        $port = parse_url($servers[$role][1], PHP_URL_PORT);
        $listener = @stream_socket_client('tcp://127.0.0.1:'.$port, timeout: 1);
        verify($listener === false, "$role HTTP listener still running");
        verifyServer($servers[$other], $other);
        artisan('config:clear', $role);
        inspectRole($role, false);
        inspectRole($other, true);
        artisan('config:cache', $role);
        verify(hash_file('sha256', $paths[$other]) === $hash, "$role changed peer cache");
        $servers[$role] = startServer($role);
        verifyServer($servers[$role], $role);
        echo "$role stopped, cleared, rebuilt and restarted; $other healthy".PHP_EOL;
    }
} finally {
    foreach ($servers as [$process]) {
        $process->stop();
    }
    foreach ($built as $role) {
        artisan('config:clear', $role);
    }
}
foreach ($roles as $role) {
    inspectRole($role, false);
}
echo "Both profiles restored to uncached mode.".PHP_EOL;
