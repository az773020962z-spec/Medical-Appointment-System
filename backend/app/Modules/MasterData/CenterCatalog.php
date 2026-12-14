<?php

namespace App\Modules\MasterData;

use App\Models\MedicalAccount;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CenterCatalog
{
    public function managedCenter(?MedicalAccount $user): ?string
    {
        if (! $user || ! $user->is_active) {
            return null;
        }

        return DB::table('employees as e')
            ->join('medical_centers as c', 'c.id', '=', 'e.center_id')
            ->join('user_roles as ur', 'ur.user_id', '=', 'e.user_id')
            ->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->where('e.user_id', $user->id)->where('r.name', 'center_admin')
            ->where('e.employment_status', 'ACTIVE')->where('c.is_active', true)
            ->value('c.id');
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
                DB::table($table)->insert(['id' => $id, 'center_id' => $center] + $values);
            } catch (UniqueConstraintViolationException $error) {
                if ($field === null || ! DB::table($table)->where('center_id', $center)->where($field, $values[$field])->exists()) {
                    throw $error;
                }
                throw ValidationException::withMessages([$field => $duplicate]);
            }
            if ($table === 'rooms') {
                $values['room_number'] = DB::table('rooms')->where('id', $id)->value('room_number');
            }
            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(), 'user_id' => $actor,
                'action' => $entity.'.created', 'entity_type' => $entity, 'entity_id' => $id,
                'source_server' => config('server.role'),
                'new_values' => json_encode(['center_id' => $center] + $values, JSON_THROW_ON_ERROR),
            ]);
        });
    }
}
