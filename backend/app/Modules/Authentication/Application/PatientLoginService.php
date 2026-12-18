<?php

namespace App\Modules\Authentication\Application;

use App\Models\MedicalAccount;
use App\Modules\Authentication\Infrastructure\AccountStore;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Timebox;

class PatientLoginService
{
    public function __construct(private AccountStore $accounts) {}

    public function authenticate(string $phone, string $password): ?MedicalAccount
    {
        return (new Timebox)->call(function (Timebox $timer) use ($phone, $password) {
            $account = $this->accounts->activePatient($phone);
            if ($account && Hash::check($password, $account->password)) {
                $timer->returnEarly();

                return $account;
            }

            return null;
        }, 200000);
    }
}
