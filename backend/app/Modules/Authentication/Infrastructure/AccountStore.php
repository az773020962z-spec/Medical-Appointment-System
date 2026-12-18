<?php

namespace App\Modules\Authentication\Infrastructure;

use App\Models\MedicalAccount;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountStore
{
    public function activePatient(string $phone): ?MedicalAccount
    {
        return MedicalAccount::where('phone', $phone)->where('account_type', 'PATIENT')
            ->where('is_active', true)->first();
    }

    public function createStaff(string $name, string $username, string $phone, string $passwordHash): string
    {
        $id = (string) Str::uuid();
        DB::table('users')->insert([
            'id' => $id, 'full_name' => $name, 'username' => $username,
            'phone' => $phone, 'password' => $passwordHash,
            'account_type' => 'STAFF', 'is_active' => true,
        ]);

        return $id;
    }

    public function roleId(string $name): ?string
    {
        return DB::table('roles')->where('name', $name)->value('id');
    }

    public function rolesForUsers(Collection $users): Collection
    {
        return DB::table('user_roles as ur')->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->whereIn('ur.user_id', $users)->get(['ur.user_id', 'r.name'])->groupBy('user_id');
    }

    public function assignedRoles(string $user): Collection
    {
        return DB::table('user_roles as ur')->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->where('ur.user_id', $user)->pluck('r.name', 'r.id');
    }

    public function assignRole(string $user, string $role): void
    {
        DB::table('user_roles')->insert(['user_id' => $user, 'role_id' => $role]);
    }

    public function removeRoles(string $user, Collection $roles): void
    {
        DB::table('user_roles')->where('user_id', $user)->whereIn('role_id', $roles)->delete();
    }

    public function ensureAdministratorRole(): string
    {
        $role = $this->namedRecord('roles', 'center_admin');
        foreach (['staff.manage', 'roles.manage'] as $permission) {
            DB::table('role_permissions')->upsert([
                'role_id' => $role,
                'permission_id' => $this->namedRecord('permissions', $permission),
            ], ['role_id', 'permission_id'], ['role_id']);
        }

        return $role;
    }

    private function namedRecord(string $table, string $name): string
    {
        DB::table($table)->upsert(['id' => (string) Str::uuid(), 'name' => $name], ['name'], ['name']);

        return DB::table($table)->where('name', $name)->value('id');
    }
}
