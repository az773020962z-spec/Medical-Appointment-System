<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class MedicalAccount extends Authenticatable
{
    protected $table = 'users';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $hidden = ['password', 'pin_hash'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->exists || ! $this->is_active || $permission === '') {
            return false;
        }

        return $this->getConnection()->table('user_roles')
            ->join('users', 'users.id', '=', 'user_roles.user_id')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->join('role_permissions', 'role_permissions.role_id', '=', 'roles.id')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('users.id', $this->getKey())
            ->where('users.is_active', true)
            ->where('permissions.name', $permission)
            ->exists();
    }
}