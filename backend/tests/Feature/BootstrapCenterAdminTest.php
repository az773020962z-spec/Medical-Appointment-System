<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BootstrapCenterAdminTest extends TestCase
{
    public function test_bootstrap_creates_and_audits_one_administrator_per_center(): void
    {
        config(['server.role' => 'LOCAL']);
        foreach ([
            'medical_centers (id TEXT PRIMARY KEY, is_active INTEGER)',
            'users (id TEXT PRIMARY KEY, full_name TEXT, username TEXT UNIQUE, phone TEXT UNIQUE, password TEXT, account_type TEXT, is_active INTEGER)',
            'employees (id TEXT PRIMARY KEY, user_id TEXT UNIQUE, center_id TEXT, employee_number TEXT NOT NULL UNIQUE DEFAULT (\'EMP-\' || upper(hex(randomblob(10)))), job_title TEXT, employment_status TEXT)',
            'roles (id TEXT PRIMARY KEY, name TEXT UNIQUE)',
            'permissions (id TEXT PRIMARY KEY, name TEXT UNIQUE)',
            'role_permissions (role_id TEXT, permission_id TEXT, PRIMARY KEY (role_id, permission_id))',
            'user_roles (user_id TEXT, role_id TEXT, PRIMARY KEY (user_id, role_id))',
            'audit_logs (id TEXT PRIMARY KEY, action TEXT, entity_type TEXT, entity_id TEXT, source_server TEXT, new_values TEXT)',
        ] as $table) {
            DB::statement('CREATE TABLE '.$table);
        }

        $center = '298d8500-ea18-4b31-86dd-c7df8d106587';
        DB::table('medical_centers')->insert(['id' => $center, 'is_active' => true]);
        $password = 'Synthetic-Admin-2026';

        foreach ([0, 1] as $expectedExit) {
            $this->artisan('staff:bootstrap-admin', ['center' => $center])
                ->expectsQuestion('Full name', 'Synthetic administrator')
                ->expectsQuestion('Username', 'synthetic-admin')
                ->expectsQuestion('Phone, in international format', '+12025550101')
                ->expectsQuestion('Password', $password)
                ->expectsQuestion('Confirm password', $password)
                ->assertExitCode($expectedExit);
        }

        $account = \App\Models\MedicalAccount::firstOrFail();
        $this->assertTrue(Hash::check($password, $account->password));
        $this->assertTrue($account->hasPermission('staff.manage'));
        $this->assertTrue($account->hasPermission('roles.manage'));
        $this->assertMatchesRegularExpression('/^EMP-[0-9A-F]{20}$/', DB::table('employees')->value('employee_number'));
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertDatabaseHas('audit_logs', [
            'entity_id' => $account->id, 'action' => 'staff.admin.bootstrapped',
        ]);
    }
}
