<?php

namespace Tests\Feature;

use App\Application\StaffAdministration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class StaffWorkflowTransactionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['server.role' => 'LOCAL']);
        foreach ([
            'medical_centers (id TEXT PRIMARY KEY, is_active INTEGER)',
            'users (id TEXT PRIMARY KEY, full_name TEXT, username TEXT UNIQUE, phone TEXT UNIQUE, password TEXT, account_type TEXT, is_active INTEGER)',
            'employees (id TEXT PRIMARY KEY, user_id TEXT UNIQUE, center_id TEXT, job_title TEXT, employment_status TEXT)',
            'roles (id TEXT PRIMARY KEY, name TEXT UNIQUE)',
            'permissions (id TEXT PRIMARY KEY, name TEXT UNIQUE)',
            'role_permissions (role_id TEXT, permission_id TEXT, PRIMARY KEY(role_id,permission_id))',
            'user_roles (user_id TEXT, role_id TEXT, PRIMARY KEY(user_id,role_id))',
            'audit_logs (id TEXT PRIMARY KEY, user_id TEXT, action TEXT, entity_type TEXT, entity_id TEXT, source_server TEXT, new_values TEXT)',
        ] as $definition) {
            DB::statement('CREATE TABLE '.$definition);
        }
        DB::table('medical_centers')->insert(['id' => 'center', 'is_active' => true]);
    }

    public function test_audit_rejects_unexpected_secret_fields_and_nested_payloads(): void
    {
        $writer = app(\App\Modules\Audit\Infrastructure\AuditLogWriter::class);
        foreach ([['password' => 'private'], ['token' => 'private'], ['pin_hash' => 'private'],
            ['fields' => [['password' => 'private']]], ['fields' => ['secret' => 'private']]] as $data) {
            try {
                $writer->record('patient.profile.updated', 'user', 'id', $data);
                $this->fail('Unexpected metadata accepted');
            } catch (\InvalidArgumentException $exception) {
                $this->assertStringNotContainsString('private', $exception->getMessage());
            }
        }
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_failed_bootstrap_audit_rolls_back_accounts_employees_roles_and_permissions(): void
    {
        DB::unprepared("CREATE TRIGGER reject_audit BEFORE INSERT ON audit_logs BEGIN SELECT RAISE(ABORT, 'synthetic failure'); END");
        try {
            app(StaffAdministration::class)->bootstrap('center', 'LOCAL', [
                'name' => 'Synthetic Admin', 'username' => 'synthetic', 'phone' => '+967700000001',
            ], Hash::make('Synthetic-password'));
            $this->fail('Expected audit failure');
        } catch (QueryException) {
            foreach (['users', 'employees', 'roles', 'permissions', 'role_permissions', 'user_roles', 'audit_logs'] as $table) {
                $this->assertDatabaseCount($table, 0);
            }
        }
        $this->assertDatabaseCount('medical_centers', 1);
    }

    public function test_role_retry_is_a_noop_and_admin_role_cannot_be_replaced(): void
    {
        DB::table('employees')->insert(['id' => 'employee', 'user_id' => 'user', 'center_id' => 'center']);
        DB::table('roles')->insert([['id' => 'staff', 'name' => 'staff'], ['id' => 'admin', 'name' => 'center_admin']]);
        DB::table('user_roles')->insert(['user_id' => 'user', 'role_id' => 'staff']);
        app(StaffAdministration::class)->updateRole('center', 'actor', 'employee', 'staff');
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('user_roles', 1);
        DB::table('user_roles')->insert(['user_id' => 'user', 'role_id' => 'admin']);
        try {
            app(StaffAdministration::class)->updateRole('center', 'actor', 'employee', 'staff');
            $this->fail('Expected protected role rejection');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        $this->assertDatabaseHas('user_roles', ['user_id' => 'user', 'role_id' => 'admin']);
        $this->assertDatabaseCount('user_roles', 2);
        $this->assertDatabaseCount('audit_logs', 0);
    }
}
