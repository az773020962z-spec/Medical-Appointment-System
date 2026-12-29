<?php

namespace App\Modules\MasterData\Infrastructure;

use Illuminate\Support\Facades\DB;

class CatalogStore
{
    public function managedCenter(string $user): ?string
    {
        return DB::table('employees as e')
            ->join('medical_centers as c', 'c.id', '=', 'e.center_id')
            ->join('user_roles as ur', 'ur.user_id', '=', 'e.user_id')
            ->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->where('e.user_id', $user)->where('r.name', 'center_admin')
            ->where('e.employment_status', 'ACTIVE')->where('c.is_active', true)
            ->value('c.id');
    }

    public function listing(string $center): array
    {
        return [
            'departments' => DB::table('departments')->where('center_id', $center)->orderBy('name')->get(['name', 'is_active']),
            'rooms' => DB::table('rooms')->where('center_id', $center)->orderBy('room_number')->get(['room_number', 'name', 'is_active']),
        ];
    }

    public function insert(string $table, string $id, string $center, array $values): void
    {
        // The table is selected by CenterCatalog, never by HTTP input.
        DB::table($table)->insert(['id' => $id, 'center_id' => $center] + $values);
    }

    public function duplicate(string $table, string $center, string $field, mixed $value): bool
    {
        return DB::table($table)->where('center_id', $center)->where($field, $value)->exists();
    }

    public function roomNumber(string $id): ?string
    {
        return DB::table('rooms')->where('id', $id)->value('room_number');
    }

    /** A doctor can belong to several departments. A shift selects exactly one. */
    public function policyPath(string $type, ?string $id): array
    {
        $path = ['SYSTEM' => [null]];
        if ($type === 'SYSTEM') {
            abort_if($id !== null, 422);

            return $path;
        }
        abort_unless($id && in_array($type, ['CENTER', 'DEPARTMENT', 'DOCTOR', 'SHIFT'], true), 422);
        if ($type === 'SHIFT') {
            $shift = DB::table('shifts')->where('id', $id)->first();
            abort_unless($shift, 422);
            $path['SHIFT'] = [$id];
            $id = $shift->doctor_id;
        }
        if (isset($shift) || $type === 'DOCTOR') {
            $doctor = DB::table('doctors as d')->join('employees as e', 'e.id', '=', 'd.employee_id')
                ->where('d.id', $id)->where('d.is_active', true)->where('e.employment_status', 'ACTIVE')->first(['e.center_id']);
            abort_unless($doctor, 422);
            $path['DOCTOR'] = [$id];
            $departments = DB::table('doctor_departments')->where('doctor_id', $id)
                ->when(isset($shift), fn ($q) => $q->where('department_id', $shift->department_id))->pluck('department_id');
        }
        if (isset($departments) || $type === 'DEPARTMENT') {
            $departments ??= collect([$id]);
            $centers = DB::table('departments')->whereIn('id', $departments)->where('is_active', true)->pluck('center_id');
            abort_unless($centers->count() === $departments->count() && $centers->unique()->count() === 1, 422);
            $path['DEPARTMENT'] = $departments->all();
            $id = $centers->first();
            abort_if(isset($doctor) && $doctor->center_id !== $id, 422);
        }
        abort_unless(DB::table('medical_centers')->where('id', $id)->where('is_active', true)->exists(), 422);
        $path['CENTER'] = [$id];

        return $path;
    }
}
