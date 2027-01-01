<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StaffAccessSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            foreach (['staff', 'technician'] as $name) {
                DB::table('roles')->upsert(['id' => (string) Str::uuid(), 'name' => $name], ['name'], ['name']);
            }
            if (config('server.role') === 'CLOUD') {
                DB::table('roles')->upsert(['id' => (string) Str::uuid(), 'name' => 'central_admin'], ['name'], ['name']);
                $central = DB::table('roles')->where('name', 'central_admin')->value('id');
                foreach ([
                    'payment_methods.manage', 'collection_accounts.manage', 'reference_values.manage',
                    'policies.propose', 'policies.approve', 'doctors.manage', 'service_prices.manage', 'patients.beneficiaries.review',
                ] as $permission) {
                    DB::table('permissions')->upsert(['id' => (string) Str::uuid(), 'name' => $permission], ['name'], ['name']);
                    DB::table('role_permissions')->upsert([
                        'role_id' => $central, 'permission_id' => DB::table('permissions')->where('name', $permission)->value('id'),
                    ], ['role_id', 'permission_id'], ['permission_id']);
                }
            }
            // لا ننشئ مديرًا ولا نمنح موظفي المركز صلاحيات السحابة.
            if (config('server.role') === 'LOCAL' && ($role = DB::table('roles')->where('name', 'center_admin')->value('id'))) {
                $name = 'patients.reception.manage';
                DB::table('permissions')->upsert(['id' => (string) Str::uuid(), 'name' => $name], ['name'], ['name']);
                DB::table('role_permissions')->upsert(['role_id' => $role, 'permission_id' => DB::table('permissions')->where('name', $name)->value('id')], ['role_id', 'permission_id'], ['permission_id']);
            }
            $name = 'technical.errors.view';
            DB::table('permissions')->upsert(['id' => (string) Str::uuid(), 'name' => $name], ['name'], ['name']);
            DB::table('role_permissions')->upsert([
                'role_id' => DB::table('roles')->where('name', 'technician')->value('id'),
                'permission_id' => DB::table('permissions')->where('name', $name)->value('id'),
            ], ['role_id', 'permission_id'], ['permission_id']);
        });
    }
}
