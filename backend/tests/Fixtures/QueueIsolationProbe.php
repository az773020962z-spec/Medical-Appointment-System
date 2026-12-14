<?php

namespace Tests\Fixtures;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;

class QueueIsolationProbe implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $receipt)
    {
    }

    public function handle(): void
    {
        $attempt = $this->attempts();
        file_put_contents($this->receipt, config('server.role').":$attempt\n", FILE_APPEND | LOCK_EX);

        if ($attempt === 1) {
            throw new RuntimeException('Synthetic failure for retry verification.');
        }
    }
}
