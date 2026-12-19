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
}
