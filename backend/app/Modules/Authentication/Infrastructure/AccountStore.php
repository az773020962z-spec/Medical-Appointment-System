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
            ->where('is_active', true)->lockForUpdate()->first();
    }

    public function lockActivePatient(string $id): ?MedicalAccount
    {
        return MedicalAccount::query()->whereKey($id)->where('account_type', 'PATIENT')
            ->where('is_active', true)->lockForUpdate()->first(['id', 'full_name', 'password']);
    }

    public function lockPatientToken(MedicalAccount $patient, int $tokenId): bool
    {
        $token = $patient->tokens()->whereKey($tokenId)->lockForUpdate()->first();
        $minutes = config('sanctum.expiration');

        return $token && $token->can('patient') && ! $token->expires_at?->isPast()
            && (! $minutes || $token->created_at->gt(now()->subMinutes($minutes)));
    }

    public function replacePasswordAndRevokeTokens(MedicalAccount $patient, string $hash): void
    {
        DB::table('users')->where('id', $patient->getKey())->update(['password' => $hash]);
        $patient->tokens()->delete();
    }

    public function renamePatient(MedicalAccount $patient, string $name): void
    {
        DB::table('users')->where('id', $patient->getKey())->update(['full_name' => $name]);
    }

    public function allowsDevelopmentFixture(): bool
    {
        if (config('server.role') !== 'CLOUD' || config('server.allow_dev_patient') !== true) {
            return false;
        }

        $testing = app()->environment('testing');
        if ($testing && DB::getDefaultConnection() === 'sqlite') {
            return DB::connection()->getDatabaseName() === ':memory:';
        }

        if ((! $testing && ! app()->environment('cloud')) || DB::getDefaultConnection() !== 'mysql'
            || app()->configurationIsCached()) {
            return false;
        }

        // Match the isolated V1 lab or the local XAMPP development profile, never a mix.
        $schema = $testing ? 'medical_setup_test_cloud' : 'medical_cloud';
        $port = $testing ? 34177 : 3306;
        $cfg = config('database.connections.mysql');
        if ($cfg['driver'] !== 'mysql' || $cfg['host'] !== '127.0.0.1'
            || (string) $cfg['port'] !== (string) $port || $cfg['database'] !== $schema
            || ! empty($cfg['unix_socket']) || ! empty($cfg['url'])
            || isset($cfg['read']) || isset($cfg['write']) || ! empty($cfg['prefix'])) {
            return false;
        }

        $db = DB::connection();
        $db->setReconnector(static function () {
            throw new \RuntimeException('Development database connection lost.');
        });
        $actual = $db->selectOne('SELECT DATABASE() AS db_name, @@port AS db_port, @app_server AS db_role', [], false);

        return $actual->db_name === $schema && (int) $actual->db_port === $port && $actual->db_role === 'CLOUD';
    }

    public function createPatient(string $name, string $phone, string $passwordHash): string
    {
        $id = (string) Str::uuid();
        DB::table('users')->insert([
            'id' => $id, 'full_name' => $name, 'phone' => $phone, 'password' => $passwordHash,
            'account_type' => 'PATIENT', 'is_active' => true,
        ]);

        return $id;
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
