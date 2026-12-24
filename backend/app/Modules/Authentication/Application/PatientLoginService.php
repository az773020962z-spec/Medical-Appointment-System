<?php

namespace App\Modules\Authentication\Application;

use App\Modules\Authentication\Infrastructure\AccountStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Timebox;

class PatientLoginService
{
    public function __construct(private AccountStore $accounts) {}

    public function authenticate(string $phone, string $password): ?array
    {
        return (new Timebox)->call(function (Timebox $timer) use ($phone, $password) {
            // Hold the same account lock as password rotation until token issuance commits.
            return DB::transaction(function () use ($phone, $password, $timer) {
                $account = $this->accounts->activePatient($phone);
                if (! $account || ! Hash::check($password, $account->password)) {
                    return null;
                }

                $timer->returnEarly();
                $development = app()->environment('cloud') && config('auth.patient_development') === true;
                $expiresAt = app()->environment('testing') || $development ? now()->addSeconds(86400) : null;

                return [
                    'token' => $account->createToken('patient-mobile', ['patient'], $expiresAt)->plainTextToken,
                    'user' => $account->only(['id', 'full_name']),
                ];
            });
        }, 200000);
    }
}
