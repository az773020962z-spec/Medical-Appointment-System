<?php

namespace App\Modules\Audit\Infrastructure;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Participates in the caller's default-connection transaction; never commits on its own. */
class AuditLogWriter
{
    public function hasStaffFactorBootstrap(): bool
    {
        return DB::table('audit_logs')->where('action', 'staff.factor.bootstrapped')
            ->lockForUpdate()->first(['id']) !== null;
    }

    public function record(string $action, string $entity, string $id, array $values, ?string $actor = null, ?string $source = null): void
    {
        // Restrict event metadata before any SQL or exception can contain a submitted value.
        $allowed = match ($action) {
            'policy.submitted', 'policy.published' => [],
            'staff.factor.bootstrapped', 'staff.factor.invited', 'staff.factor.enrolled', 'staff.device.trusted',
            'staff.device.revoked', 'staff.factor.verified' => [],
            'foundation.connection.checked' => ['request_id', 'status'],
            'staff.created' => ['center_id', 'roles'],
            'staff.admin.bootstrapped' => ['center_id', 'role'],
            'staff.role.updated' => ['center_id', 'before', 'after'],
            'department.created', 'room.created' => ['center_id', 'fields'],
            'master.created', 'master.updated', 'patient.profile.updated' => ['fields'],
            'patient.password.changed' => ['sessions_revoked'],
            default => throw new \InvalidArgumentException('Unsupported audit event.'),
        };
        if (array_diff(array_keys($values), $allowed)) {
            throw new \InvalidArgumentException('Unexpected audit metadata.');
        }
        foreach ($values as $key => $value) {
            if (in_array($key, ['fields', 'roles', 'before', 'after'], true)) {
                if (! is_array($value) || ! array_is_list($value) || array_filter($value, fn ($v) => ! is_string($v))) {
                    throw new \InvalidArgumentException('Invalid audit list.');
                }
            } elseif (! is_scalar($value)) {
                throw new \InvalidArgumentException('Invalid audit value.');
            }
        }

        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            ...($actor === null ? [] : ['user_id' => $actor]),
            'action' => $action, 'entity_type' => $entity, 'entity_id' => $id,
            'source_server' => $source ?? config('server.role'),
            'new_values' => json_encode($values, JSON_THROW_ON_ERROR),
        ]);
    }
}
