<?php

namespace App\Modules\Audit\Infrastructure;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Participates in the caller's default-connection transaction; never commits on its own. */
class AuditLogWriter
{
    public function record(string $action, string $entity, string $id, array $values, ?string $actor = null, ?string $source = null): void
    {
        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            ...($actor === null ? [] : ['user_id' => $actor]),
            'action' => $action, 'entity_type' => $entity, 'entity_id' => $id,
            'source_server' => $source ?? config('server.role'),
            'new_values' => json_encode($values, JSON_THROW_ON_ERROR),
        ]);
    }
}
