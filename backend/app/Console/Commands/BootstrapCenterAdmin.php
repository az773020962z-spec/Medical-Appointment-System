<?php

namespace App\Console\Commands;

use App\Application\StaffAdministration;
use App\Modules\Authentication\Presentation\StaffAccountRules;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class BootstrapCenterAdmin extends Command
{
    protected $signature = 'staff:bootstrap-admin {center : Existing center UUID}';

    protected $description = 'Create the first administrator for an active medical center';

    public function handle(StaffAdministration $staff): int
    {
        $role = config('server.role');
        $center = $this->argument('center');

        if (! $this->input->isInteractive() || ! in_array($role, ['LOCAL', 'CLOUD'], true)
            || ! Str::isUuid($center)) {
            $this->error('Use an interactive session with a configured server role and center UUID.');

            return self::FAILURE;
        }

        $input = [
            'name' => $this->ask('Full name'),
            'username' => $this->ask('Username'),
            'phone' => $this->ask('Phone, in international format'),
            'password' => $this->secret('Password', false),
            'password_confirmation' => $this->secret('Confirm password', false),
        ];
        $validator = Validator::make($input, StaffAccountRules::creation('name'));

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        try {
            $passwordHash = Hash::make($input['password']);
            unset($input['password'], $input['password_confirmation']);

            $staff->bootstrap($center, $role, $input, $passwordHash);
        } catch (\DomainException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (QueryException) {
            $this->error('Creation failed. Check the database grants and whether identifiers are already in use.');

            return self::FAILURE;
        }

        $this->info('Center administrator created and recorded in the audit log.');

        return self::SUCCESS;
    }
}
