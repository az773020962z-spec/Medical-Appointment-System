<?php

namespace App\Console\Commands;

use App\Modules\Authentication\Infrastructure\AccountStore;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use Throwable;

class CreateDevPatient extends Command
{
    protected $signature = 'dev:create-patient';

    protected $description = 'Create one synthetic patient login on an opted-in development CLOUD only';

    // Reserved fictional number, never send messages to it.
    private const PHONE = '+12025550123';

    public function handle(AccountStore $accounts): int
    {
        try {
            if (! $this->input->isInteractive() || ! $accounts->allowsDevelopmentFixture()) {
                $this->error('Disabled. Requires an interactive, opted-in development CLOUD.');

                return self::FAILURE;
            }

            $password = $this->secret('Local test password', false);
            $confirmation = $this->secret('Confirm password', false);
            if (! is_string($password) || $password !== $confirmation || trim($password) === ''
                || str_contains($password, "\0") || mb_strlen($password, 'UTF-8') < 15 || strlen($password) > 72) {
                $this->error('Use matching test passwords of at least 15 characters and at most 72 bytes.');

                return self::FAILURE;
            }

            $accounts->createPatient('APP02 Synthetic Patient', self::PHONE, Hash::make($password));
        } catch (UniqueConstraintViolationException) {
            $this->error('Account conflict. No existing account was modified.');

            return self::FAILURE;
        } catch (Throwable) {
            $this->error('Unable to create the test account. Check the development connection and schema.');

            return self::FAILURE;
        }

        $this->info('Synthetic login created. Phone: '.self::PHONE);

        return self::SUCCESS;
    }
}
