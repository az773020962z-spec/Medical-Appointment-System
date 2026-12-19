<?php

namespace App\Models;

use App\Modules\Authentication\Infrastructure\AuthorizationService;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class MedicalAccount extends Authenticatable
{
    use HasApiTokens;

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

        return app(AuthorizationService::class)->hasPermission($this->getConnection(), (string) $this->getKey(), $permission);
    }
}
