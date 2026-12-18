<?php

namespace App\Modules\Synchronization\Infrastructure;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Persists an event in the caller's transaction. Delivery/deduplication are not implemented here. */
class OutboxService
{
    public function append(array $event): void
    {
        DB::table('sync_events')->insert(['id' => (string) Str::uuid()] + $event);
    }
}
