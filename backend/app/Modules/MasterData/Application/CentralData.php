<?php

namespace App\Modules\MasterData\Application;

use App\Models\MedicalAccount;
use App\Modules\Audit\Infrastructure\AuditLogWriter;
use App\Modules\MasterData\Infrastructure\CentralDataStore;
use App\Modules\MasterData\Infrastructure\EmployeeDirectory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CentralData
{
    public const SECTIONS = [
        'methods' => ['payment_methods.manage', 'وسائل الدفع'],
        'accounts' => ['collection_accounts.manage', 'حسابات التحصيل'],
        'references' => ['reference_values.manage', 'القيم المرجعية'],
    ];

    public function __construct(private CentralDataStore $store, private EmployeeDirectory $employees, private AuditLogWriter $audit) {}

    public function allowed(?MedicalAccount $actor, string $section): bool
    {
        return config('server.role') === 'CLOUD' && isset(self::SECTIONS[$section])
            && $actor?->account_type === 'STAFF' && $actor->is_active
            && app(\App\Modules\Authentication\Infrastructure\AuthorizationService::class)->hasPermission(
                $actor->getConnection(), $actor->id, self::SECTIONS[$section][0], 'central_admin')
            && $this->employees->activeCenter($actor->id) !== null;
    }

    public function listing(?MedicalAccount $actor, string $section): array
    {
        abort_unless($this->allowed($actor, $section), 403);

        return $this->store->listing($section);
    }

    public function save(MedicalAccount $actor, string $section, ?string $id, array $values): void
    {
        try {
            DB::transaction(function () use ($actor, $section, $id, $values) {
                abort_unless($this->allowed($actor, $section), 403);
                $key = $id ?? (string) Str::uuid();
                if ($this->store->save($section, $key, $values, $id === null)) {
                    $this->audit->record($id === null ? 'master.created' : 'master.updated',
                        $section, $key, ['fields' => array_keys($values)], $actor->id);
                }
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['record' => 'السجل موجود بالفعل.']);
        }
    }
}
