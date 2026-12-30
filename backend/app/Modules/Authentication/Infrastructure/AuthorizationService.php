<?php

namespace App\Modules\Authentication\Infrastructure;

use Illuminate\Database\ConnectionInterface;

/** RBAC lookup only. Resource scope is checked by the operation's application service. */
class AuthorizationService
{
    public function hasPermission(ConnectionInterface $connection, string $accountId, string $permission, ?string $role = null): bool
    {
        if ($permission === '') {
            return false;
        }

        return $connection->table('user_roles')
            ->join('users', 'users.id', '=', 'user_roles.user_id')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->join('role_permissions', 'role_permissions.role_id', '=', 'roles.id')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('users.id', $accountId)
            ->where('users.is_active', true)
            ->when($role !== null, fn ($query) => $query->where('roles.name', $role))
            ->where('permissions.name', $permission)
            ->exists();
    }
}
