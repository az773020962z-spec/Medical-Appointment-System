<?php

namespace App\Modules\MasterData\Application;

use App\Models\MedicalAccount;
use App\Modules\Audit\Infrastructure\AuditLogWriter;
use App\Modules\MasterData\Infrastructure\CatalogStore;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CenterCatalog
{
    public function __construct(private CatalogStore $store, private AuditLogWriter $audit) {}

    public function listing(string $center): array
    {
        return $this->store->listing($center);
    }

    public function managedCenter(?MedicalAccount $user): ?string
    {
        if (! $user || ! $user->is_active) {
            return null;
        }

        return $this->store->managedCenter($user->id);
    }

    public function addDepartment(string $center, string $actor, string $name): void
    {
        $this->create('departments', 'department', $center, $actor, ['name' => $name], 'name', 'اسم القسم مستخدم في هذا المركز.');
    }

    public function addRoom(string $center, string $actor, ?string $name): void
    {
        $this->create('rooms', 'room', $center, $actor, ['name' => $name]);
    }

    private function create(string $table, string $entity, string $center, string $actor, array $values, ?string $field = null, ?string $duplicate = null): void
    {
        DB::transaction(function () use ($table, $entity, $center, $actor, $values, $field, $duplicate) {
            $id = (string) Str::uuid();
            try {
                $this->store->insert($table, $id, $center, $values);
            } catch (UniqueConstraintViolationException $error) {
                if ($field === null || ! $this->store->duplicate($table, $center, $field, $values[$field])) {
                    throw $error;
                }
                throw ValidationException::withMessages([$field => $duplicate]);
            }
            if ($table === 'rooms') {
                $values['room_number'] = $this->store->roomNumber($id);
            }
            $this->audit->record($entity.'.created', $entity, $id, ['center_id' => $center] + $values, $actor);
        });
    }
}
