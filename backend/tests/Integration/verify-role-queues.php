<?php

// Run from the development checkout with Composer's dev autoloader installed.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Process\Process;
use Tests\Fixtures\QueueIsolationProbe;

chdir(dirname(__DIR__, 2));
require 'vendor/autoload.php';

function runStep(string $role, string $action, string $queue, string $directory): string
{
    $process = new Process([PHP_BINARY, __FILE__, $role, $action, $queue, $directory]);
    $process->mustRun();

    $output = trim($process->getOutput());
    check($action === 'state' || $output === 'OK', "$role $action did not finish");

    return $output;
}

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

if ($argc === 5) {
    [, $role, $action, $queue, $directory] = $argv;
    check(in_array($role, ['local', 'cloud'], true), 'Invalid role');
    check((bool) preg_match('/^inf07_[a-f0-9]{24}$/D', $queue), 'Invalid queue');
    check(realpath($directory) === realpath(sys_get_temp_dir().'/'.$queue) && is_dir($directory), 'Invalid receipt directory');
    $app = require 'bootstrap/app.php';
    $app->loadEnvironmentFrom('.env.'.$role);
    $app->make(Kernel::class)->bootstrap();
    $config = config('queue.connections.database');
    $db = $app['db']->connection($config['connection']);
    check(config('server.role') === strtoupper($role) && $db->getDriverName() === 'mysql'
        && $config['table'] === 'jobs' && $db->getConfig('host') === '127.0.0.1', 'Unexpected role or database configuration');
    $identity = $db->selectOne('SELECT DATABASE() AS db, @app_server AS role');
    check($identity->db === 'medical_'.$role && $identity->role === strtoupper($role), 'Unexpected database identity');
    $jobs = $db->table('jobs')->where('queue', $queue);

    switch ($action) {
        case 'check':
            check(config('queue.default') === 'database' && $config['queue'] === 'medical_'.$role, 'Unexpected default queue');
            $other = $role === 'local' ? 'medical_cloud' : 'medical_local';
            try {
                $db->select("SELECT id FROM `$other`.jobs LIMIT 0");
                throw new RuntimeException('Peer jobs table is readable');
            } catch (Illuminate\Database\QueryException $error) {
                check(in_array((int) $error->errorInfo[1], [1044, 1142], true), 'Unexpected peer database error');
            }
            check(!$jobs->exists(), 'Probe queue is already occupied');
            break;
        case 'send':
            $app['queue']->connection()->pushOn($queue, new QueueIsolationProbe($directory.'/'.$role.'.txt'));
            break;
        case 'work':
            check(Artisan::call('queue:work', ['--queue' => $queue,
                '--once' => true, '--tries' => 2, '--sleep' => 0, '--backoff' => 0]) === 0, 'Worker failed');
            break;
        case 'state':
            echo json_encode($jobs->pluck('attempts')->map(fn ($value) => (int) $value)->all(), JSON_THROW_ON_ERROR);
            break;
        case 'cleanup':
            $jobs->delete();
            break;
        default:
            throw new RuntimeException('Unknown action');
    }
    if ($action !== 'state') {
        echo 'OK';
    }
    exit;
}

check($argc === 1, 'Run without arguments');
$queue = 'inf07_'.bin2hex(random_bytes(12));
$directory = sys_get_temp_dir().'/'.$queue;
check(mkdir($directory), 'Cannot create temporary directory');
$roles = ['local', 'cloud'];
$started = [];
try {
    foreach ($roles as $role) {
        runStep($role, 'check', $queue, $directory);
    }
    foreach ($roles as $role) {
        $started[] = $role;
        runStep($role, 'send', $queue, $directory);
        check(runStep($role, 'state', $queue, $directory) === '[0]', "$role dispatch failed");
    }

    foreach (['local', 'cloud', 'cloud', 'local'] as $index => $role) {
        runStep($role, 'work', $queue, $directory);
        $expected = [['[1]', '[0]'], ['[1]', '[1]'], ['[1]', '[]'], ['[]', '[]']][$index];
        foreach ($roles as $position => $owner) {
            check(runStep($owner, 'state', $queue, $directory) === $expected[$position], "$owner retry state mismatch");
        }
    }

    foreach ($roles as $role) {
        $attempts = file($directory.'/'.$role.'.txt', FILE_IGNORE_NEW_LINES);
        check($attempts === [strtoupper($role).':1', strtoupper($role).':2'], "$role receipt mismatch");
        echo implode(' -> ', $attempts).PHP_EOL;
    }
    echo "Both queues drained and peer-table reads denied.".PHP_EOL;
} finally {
    foreach ($started as $role) {
        runStep($role, 'cleanup', $queue, $directory);
    }
    foreach ($roles as $role) {
        $receipt = $directory.'/'.$role.'.txt';
        if (is_file($receipt)) {
            unlink($receipt);
        }
    }
    rmdir($directory);
}
