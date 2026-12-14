<?php

namespace Tests\Feature;

use App\Models\MedicalAccount;
use Database\Seeders\StaffAccessSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    public function test_manager_can_create_and_change_staff_only_inside_their_center(): void
    {
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32)), 'server.role' => 'LOCAL']);
        foreach ([
            'medical_centers (id TEXT PRIMARY KEY, is_active INTEGER)',
            'users (id TEXT PRIMARY KEY, username TEXT UNIQUE, full_name TEXT, phone TEXT UNIQUE, password TEXT, account_type TEXT, is_active INTEGER)',
            "employees (id TEXT PRIMARY KEY, user_id TEXT UNIQUE, center_id TEXT, job_title TEXT, employment_status TEXT, employee_number TEXT UNIQUE DEFAULT ('EMP-' || hex(randomblob(10))))",
            'roles (id TEXT PRIMARY KEY, name TEXT UNIQUE)',
            'permissions (id TEXT PRIMARY KEY, name TEXT UNIQUE)',
            'role_permissions (role_id TEXT, permission_id TEXT, PRIMARY KEY(role_id,permission_id))',
            'user_roles (user_id TEXT, role_id TEXT, PRIMARY KEY(user_id,role_id))',
            'audit_logs (id TEXT PRIMARY KEY, user_id TEXT, action TEXT, entity_type TEXT, entity_id TEXT, source_server TEXT, new_values TEXT)',
        ] as $definition) {
            DB::statement('CREATE TABLE '.$definition);
        }
        $this->seed(StaffAccessSeeder::class);
        foreach (['a','b'] as $center) {
            DB::table('medical_centers')->insert(['id' => $center, 'is_active' => true]);
            DB::table('users')->insert(['id' => $center, 'username' => 'manager-'.$center, 'is_active' => true]);
            DB::table('employees')->insert(['id' => 'emp-'.$center, 'user_id' => $center, 'center_id' => $center, 'employment_status' => 'ACTIVE']);
        }
        DB::table('roles')->insert(['id' => 'admin', 'name' => 'center_admin']);
        DB::table('user_roles')->insert(['user_id' => 'a', 'role_id' => 'admin']);
        foreach (['staff.manage','roles.manage'] as $name) {
            DB::table('permissions')->insert(['id' => $name, 'name' => $name]);
            DB::table('role_permissions')->insert(['role_id' => 'admin', 'permission_id' => $name]);
        }
        $this->get('/staff/employees')->assertForbidden();
        $manager = MedicalAccount::findOrFail('a');
        $this->actingAs($manager, 'staff');
        $this->get('/staff/employees')->assertOk()->assertSee('manager-a')->assertDontSee('manager-b');
        $payload = ['full_name' => 'Test Employee', 'username' => 'test-tech', 'phone' => '+967700000000',
            'password' => 'Synthetic-test-password', 'password_confirmation' => 'Synthetic-test-password',
            'job_title' => 'Support', 'role' => 'technician', 'center_id' => 'b'];
        $this->post('/staff/employees', array_merge($payload, ['role' => 'center_admin']))->assertSessionHasErrors('role');
        $this->post('/staff/employees', $payload)->assertRedirect(route('staff.employees'));
        $user = MedicalAccount::where('username', 'test-tech')->firstOrFail();
        $employee = DB::table('employees')->where('user_id', $user->id)->first();
        $this->assertSame('a', $employee->center_id);
        $this->assertStringStartsWith('EMP-', $employee->employee_number);
        $this->patch('/staff/employees/emp-b/role', ['role'=>'staff'])->assertNotFound();
        $this->post('/staff/logout');
        $this->post('/staff/login', ['username'=>'test-tech', 'password'=>$payload['password']])->assertRedirect(route('staff.home'));
        $this->get('/staff/technical/errors')->assertOk();
        $this->get('/staff/employees')->assertForbidden();
        $this->actingAs($manager, 'staff')->patch('/staff/employees/'.$employee->id.'/role', ['role'=>'staff'])->assertRedirect();
        $this->actingAs($user, 'staff')->get('/staff/technical/errors')->assertForbidden();
        $this->assertDatabaseCount('audit_logs', 2);
    }
}
