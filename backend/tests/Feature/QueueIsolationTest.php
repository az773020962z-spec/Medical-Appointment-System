<?php

namespace Tests\Feature;

use PDO;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class QueueIsolationTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().'/medical-queue-'.bin2hex(random_bytes(8));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory.'/*') as $file) {
            unlink($file);
        }
        rmdir($this->directory);
        parent::tearDown();
    }

    public function test_workers_retry_only_jobs_in_their_own_database(): void
    {
        $dispatch = <<<'PHP'
        require 'vendor/autoload.php';
        $app = require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $app->make(Illuminate\Contracts\Bus\Dispatcher::class)->dispatch(
            new Tests\Fixtures\QueueIsolationProbe($argv[1])
        );
        PHP;

        foreach (['LOCAL', 'CLOUD'] as $role) {
            touch($this->directory."/$role.sqlite");
            $this->runPhp($role, ['artisan', 'migrate', '--force',
                '--path=database/migrations/0001_01_01_000002_create_jobs_table.php']);
            $this->runPhp($role, ['-r', $dispatch, $this->directory."/$role.txt"]);
            $this->assertSame([0], $this->pendingAttempts($role));
        }

        $worker = ['artisan', 'queue:work', '--once', '--sleep=0', '--backoff=0', '--tries=2'];
        $this->runPhp('LOCAL', $worker);
        $this->assertSame([1], $this->pendingAttempts('LOCAL'));
        $this->assertSame([0], $this->pendingAttempts('CLOUD'));

        $this->runPhp('CLOUD', $worker);
        $this->assertSame([1], $this->pendingAttempts('CLOUD'));
        $this->runPhp('CLOUD', $worker);
        $this->assertSame([], $this->pendingAttempts('CLOUD'));
        $this->assertSame([1], $this->pendingAttempts('LOCAL'));

        $this->runPhp('LOCAL', $worker);
        $this->assertSame([], $this->pendingAttempts('LOCAL'));
        foreach (['LOCAL', 'CLOUD'] as $role) {
            $this->assertSame(["$role:1", "$role:2"], file($this->directory."/$role.txt", FILE_IGNORE_NEW_LINES));
        }
    }

    private function pendingAttempts(string $role): array
    {
        $db = new PDO('sqlite:'.$this->directory."/$role.sqlite");
        return $db->query('SELECT attempts FROM jobs')->fetchAll(PDO::FETCH_COLUMN);
    }

    private function runPhp(string $role, array $arguments): void
    {
        // Use the same queue name so that isolation depends on the database boundary.
        $process = new Process([PHP_BINARY, ...$arguments], dirname(__DIR__, 2), [
            'APP_ENV' => 'testing',
            'APP_CONFIG_CACHE' => $this->directory.'/config.php',
            'SERVER_ROLE' => $role,
            'QUEUE_CONNECTION' => 'database',
            'DB_QUEUE_CONNECTION' => 'sqlite',
            'DB_QUEUE' => 'isolation_test',
            'DB_QUEUE_TABLE' => 'jobs',
            'DB_CONNECTION' => 'sqlite',
            'DB_URL' => '',
            'DB_DATABASE' => $this->directory."/$role.sqlite",
            'CACHE_STORE' => 'array',
            'LOG_CHANNEL' => 'stderr',
        ]);
        $process->mustRun();
    }
}
