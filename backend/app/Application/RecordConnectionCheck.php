<?php

namespace App\Application;

use App\Modules\Audit\Infrastructure\AuditLogWriter;
use App\Modules\Synchronization\Infrastructure\OutboxService;
use Illuminate\Support\Facades\DB;

class RecordConnectionCheck
{
    public function __construct(private AuditLogWriter $audit, private OutboxService $outbox) {}

    public function record(string $role, string $requestId): void
    {
        $values = ['request_id' => $requestId, 'status' => 'ok'];
        $payload = json_encode($values, JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($role, $requestId, $values, $payload) {
            $this->audit->record('foundation.connection.checked', 'foundation_check', $requestId, $values, source: $role);
            $this->outbox->append([
                'source_server' => $role, 'entity_type' => 'foundation_check', 'entity_id' => $requestId,
                'entity_version' => 1, 'event_type' => 'foundation.connection.checked',
                'payload' => $payload, 'sync_status' => 'PENDING',
            ]);
        });
    }
}
