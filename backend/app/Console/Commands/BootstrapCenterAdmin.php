<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class BootstrapCenterAdmin extends Command
{
    protected $signature = 'staff:bootstrap-admin {center : Existing center UUID}';

    protected $description = 'Create the first administrator for an active medical center';

    public function handle(): int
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
        $validator = Validator::make($input, [
            'name' => 'required|string|max:150',
            'username' => 'required|alpha_dash:ascii|max:50',
            'phone' => ['required', 'regex:/^\+[1-9][0-9]{7,14}$/D'],
            'password' => 'required|string|min:12|max:72|confirmed',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        try {
            $passwordHash = Hash::make($input['password']);
            unset($input['password'], $input['password_confirmation']);

            DB::transaction(function () use ($center, $role, $input, $passwordHash): void {
                $activeCenter = DB::table('medical_centers')->where('id', $center)
                    ->where('is_active', true)->lockForUpdate()->first();

                if (! $activeCenter) {
                    throw new \DomainException('The center does not exist or is inactive.');
                }

                if (DB::table('employees')->join('user_roles', 'user_roles.user_id', '=', 'employees.user_id')
                    ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                    ->where('employees.center_id', $center)->where('roles.name', 'center_admin')->exists()) {
                    throw new \DomainException('This center already has an administrator.');
                }

                $roleId = $this->namedRecord('roles', 'center_admin');
                foreach (['staff.manage', 'roles.manage'] as $permission) {
                    DB::table('role_permissions')->upsert([
                        'role_id' => $roleId,
                        'permission_id' => $this->namedRecord('permissions', $permission),
                    ], ['role_id', 'permission_id'], ['role_id']);
                }

                $user = (string) Str::uuid();
                DB::table('users')->insert([
                    'id' => $user, 'full_name' => $input['name'], 'username' => $input['username'],
                    'phone' => $input['phone'], 'password' => $passwordHash,
                    'account_type' => 'STAFF', 'is_active' => true,
                ]);
                DB::table('employees')->insert([
                    'id' => (string) Str::uuid(), 'user_id' => $user, 'center_id' => $center,
                    'job_title' => 'مدير المركز',
                    'employment_status' => 'ACTIVE',
                ]);
                DB::table('user_roles')->insert(['user_id' => $user, 'role_id' => $roleId]);
                DB::table('audit_logs')->insert([
                    'id' => (string) Str::uuid(), 'action' => 'staff.admin.bootstrapped',
                    'entity_type' => 'user', 'entity_id' => $user, 'source_server' => $role,
                    'new_values' => json_encode(['center_id' => $center, 'role' => 'center_admin'], JSON_THROW_ON_ERROR),
                ]);
            }, 3);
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

    private function namedRecord(string $table, string $name): string
    {
        DB::table($table)->upsert(['id' => (string) Str::uuid(), 'name' => $name], ['name'], ['name']);

        return DB::table($table)->where('name', $name)->value('id');
    }
}
