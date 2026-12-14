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
            $name = 'technical.errors.view';
            DB::table('permissions')->upsert(['id' => (string) Str::uuid(), 'name' => $name], ['name'], ['name']);
            DB::table('role_permissions')->upsert([
                'role_id' => DB::table('roles')->where('name', 'technician')->value('id'),
                'permission_id' => DB::table('permissions')->where('name', $name)->value('id'),
            ], ['role_id', 'permission_id'], ['permission_id']);
        });
    }
}
