<?php

namespace App\Modules\Authentication\Application;

use App\Modules\Authentication\Infrastructure\AccountStore;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;

final class PatientRegistrationService
{
    public function __construct(private AccountStore $accounts) {}

    /** Null means the phone was already claimed, including by a concurrent insert. */
    public function register(string $name, string $phone, string $password): ?string
    {
        try {
            return $this->accounts->createPatient($name, $phone, Hash::make($password));
        } catch (UniqueConstraintViolationException $error) {
            $detail = $error->errorInfo[2] ?? '';
            if (str_contains($detail, 'uq_users_1') || str_contains($detail, 'UNIQUE constraint failed: users.phone')) {
                return null;
            }

            throw $error;
        }
    }
}
