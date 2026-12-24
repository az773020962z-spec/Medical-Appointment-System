<?php

namespace App\Console\Commands;

use App\Application\StaffSecurity;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Throwable;

/** مدخل طرفية لتأسيس العامل الأول لحساب موجود ومخول مسبقًا. */
final class BootstrapFirstStaffFactor extends Command
{
    protected $signature = 'staff:bootstrap-first-factor {account : Existing staff UUID}';

    protected $description = 'Enroll the first central staff factor from a private CLOUD terminal';

    public function handle(StaffSecurity $security): int
    {
        $id = $this->argument('account');
        if (! $this->input->isInteractive() || config('server.role') !== 'CLOUD' || ! Str::isUuid($id)) {
            $this->error('Requires an interactive CLOUD terminal and an existing staff UUID.');

            return self::FAILURE;
        }

        try {
            $password = $this->secret('Current staff password', false);
            if (! is_string($password) || $password === '') {
                return self::FAILURE;
            }

            $encrypted = $security->prepareFirstFactor($id, $password);
            $deadline = now()->addMinutes(5);
            // هذا العرض محصور بالطرفية الخاصة. لا يُكتب المفتاح إلى التدقيق أو السجلات.
            $this->line('Enter this setup key in the authenticator. Do not record or share it.');
            $this->line(Crypt::decryptString($encrypted));
            $code = $this->secret('Current authenticator code', false);
            if (! is_string($code) || now()->greaterThanOrEqualTo($deadline)) {
                return self::FAILURE;
            }

            $security->bootstrapFirstFactor($id, $password, $encrypted, $code);
        } catch (Throwable) {
            $this->error('Enrollment denied or unavailable. Check CLOUD, eligibility, and whether enrollment already exists.');

            return self::FAILURE;
        }

        $this->info('First staff factor activated and audited.');

        return self::SUCCESS;
    }
}
