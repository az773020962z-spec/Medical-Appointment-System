<?php

namespace Tests\Feature;

use App\Models\MedicalAccount;
use Database\Seeders\StaffAccessSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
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
    }

    public function test_combined_permissions_and_center_scope_match_dashboard_and_direct_requests(): void
    {
        $manager = MedicalAccount::findOrFail('a');
        $this->actingAs($manager, 'staff');
        $this->get('/staff/home')->assertOk()->assertSee(route('staff.employees'))->assertDontSee(route('staff.technical.errors'));
        DB::table('user_roles')->insert(['user_id' => 'a', 'role_id' => DB::table('roles')->where('name', 'technician')->value('id')]);
        $this->get('/staff/home')->assertOk()->assertSee(route('staff.employees'))->assertSee(route('staff.technical.errors'));
        $this->get('/staff/technical/errors')->assertOk();
        $this->get('/staff/employees')->assertOk()->assertDontSee('manager-b');
        $this->patch('/staff/employees/emp-a/role', ['role' => 'staff'])->assertForbidden();

        DB::table('medical_centers')->where('id', 'a')->update(['is_active' => false]);
        $this->assertManagementDenied();
        DB::table('medical_centers')->where('id', 'a')->update(['is_active' => true]);
        DB::table('employees')->where('user_id', 'a')->update(['employment_status' => 'INACTIVE']);
        $this->assertManagementDenied();
        DB::table('employees')->where('user_id', 'a')->update(['employment_status' => 'ACTIVE']);
        DB::table('role_permissions')->where('permission_id', 'roles.manage')->delete();
        $this->assertManagementDenied();
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('user_roles', 2);
    }

    public function test_policy_history_only_exposes_center_metadata_to_its_active_manager(): void
    {
        DB::statement('CREATE TABLE policies (id TEXT, name TEXT)');
        DB::statement('CREATE TABLE policy_versions (id TEXT, policy_id TEXT, scope_id TEXT, scope_type TEXT,
            version_number INTEGER, effective_from TEXT, effective_to TEXT, configuration TEXT)');
        foreach (['a', 'b', 'global'] as $key) {
            DB::table('policies')->insert(['id' => $key, 'name' => 'Policy-'.$key]);
            DB::table('policy_versions')->insert(['id' => $key, 'policy_id' => $key, 'scope_id' => $key,
                'scope_type' => $key === 'global' ? 'SYSTEM' : 'CENTER', 'configuration' => 'private-config',
                'version_number' => 1, 'effective_from' => '2026-01-01']);
        }
        $url = '/staff/policies';
        $this->get($url)->assertForbidden();
        $this->actingAs(MedicalAccount::findOrFail('b'), 'staff')->get($url)->assertForbidden();
        $this->actingAs(MedicalAccount::findOrFail('a'), 'staff')->get($url.'?center_id=b')
            ->assertOk()->assertSee('Policy-a')->assertDontSee('Policy-b')->assertDontSee('Policy-global')
            ->assertDontSee('private-config')->assertHeaderContains('Cache-Control', 'no-store');
        DB::table('medical_centers')->where('id', 'a')->update(['is_active' => false]);
        $this->get($url)->assertForbidden();
    }

    public function test_central_permissions_are_separate_and_audit_excludes_account_numbers(): void
    {
        DB::statement('CREATE TABLE payment_methods (id TEXT PRIMARY KEY, name TEXT, method_type TEXT, provider_code TEXT, is_active INTEGER DEFAULT 1)');
        DB::statement('CREATE TABLE collection_accounts (id TEXT PRIMARY KEY, account_name TEXT, account_number TEXT, payment_method_id TEXT, is_active INTEGER DEFAULT 1)');
        DB::statement('CREATE TABLE reference_values (id TEXT PRIMARY KEY, category TEXT, code TEXT, label TEXT, is_active INTEGER DEFAULT 1, UNIQUE(category,code))');
        config(['server.role' => 'CLOUD']);
        $this->seed(StaffAccessSeeder::class);
        $this->seed(StaffAccessSeeder::class);
        $role = DB::table('roles')->where('name', 'central_admin')->value('id');
        $this->assertSame(3, DB::table('role_permissions')->where('role_id', $role)->count());
        $password = ' Synthetic-staff-phrase ';
        DB::table('users')->where('id', 'a')->update(['account_type' => 'STAFF', 'password' => \Illuminate\Support\Facades\Hash::make($password)]);
        $this->actingAs(MedicalAccount::findOrFail('a'), 'staff');
        $base = '/staff/master-data/';
        foreach (['methods', 'accounts', 'references'] as $section) {
            $this->get($base.$section)->assertForbidden();
            $this->post($base.$section)->assertForbidden();
        }
        DB::table('user_roles')->insert(['role_id' => $role, 'user_id' => 'a']);
        $this->get($base.'methods')->assertOk();
        $this->post($base.'methods', ['staff_totp_actor' => 'a'])->assertSessionHasErrors('current_password');
        $this->post($base.'methods', ['current_password' => trim($password)])->assertSessionHasErrors('current_password');
        $this->assertDatabaseCount('payment_methods', 0);
        config(['server.role' => 'LOCAL']);
        $this->get($base.'methods')->assertForbidden();
        $this->post($base.'methods')->assertForbidden();
        config(['server.role' => 'CLOUD']);
        $this->post($base.'methods', ['current_password' => $password, 'name' => 'Wallet', 'method_type' => 'WALLET'])->assertSessionHasErrors();
        $this->post($base.'methods', ['current_password' => $password, 'name' => 'Wallet', 'method_type' => 'WALLET', 'provider_code' => 'test'])->assertSessionHasNoErrors();
        $method = DB::table('payment_methods')->value('id');
        $this->post($base.'accounts', ['current_password' => $password, 'account_name' => 'Test', 'payment_method_id' => $method,
            'account_number' => 'PRIVATE-DEMO'])->assertSessionHasNoErrors();
        $this->get($base.'accounts')->assertOk()->assertSee('Test')->assertDontSee('PRIVATE-DEMO');
        $ref = ['current_password' => $password, 'category' => 'test', 'code' => 'a', 'label' => 'Initial'];
        $this->post($base.'references', $ref)->assertSessionHasNoErrors();
        $this->post($base.'references', $ref)->assertSessionHasErrors();
        $id = DB::table('reference_values')->value('id');
        $url = $base.'references/'.$id;
        $this->patch($url, ['current_password' => $password, 'code' => 'b', 'is_active' => 0, 'label' => 'Edited'])->assertSessionHasErrors();
        $this->patch($url, ['current_password' => $password, 'is_active' => 0, 'label' => 'Edited'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reference_values', ['id' => $id, 'code' => 'a', 'label' => 'Edited', 'is_active' => 0]);
        $this->assertDatabaseCount('audit_logs', 4);
        $this->assertStringNotContainsString('PRIVATE-DEMO', DB::table('audit_logs')->pluck('new_values')->implode(''));
    }

    private function assertManagementDenied(): void
    {
        $this->get('/staff/home')->assertOk()->assertDontSee(route('staff.employees'));
        $this->get('/staff/employees')->assertForbidden();
        $this->post('/staff/employees', [])->assertForbidden();
        $this->patch('/staff/employees/emp-a/role', ['role' => 'staff'])->assertForbidden();
    }

    public function test_manager_can_create_and_change_staff_only_inside_their_center(): void
    {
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
        $url = '/staff/employees/'.$employee->id.'/role';
        $this->patch($url, ['role' => ['staff', 'center_admin']])->assertSessionHasErrors('role.1');
        $this->patch($url, ['role' => ['staff', 'technician']])->assertRedirect();
        $this->patch($url, ['role' => ['technician', 'staff']])->assertRedirect();
        $this->assertSame(2, DB::table('user_roles')->where('user_id', $user->id)->count());
        $this->assertDatabaseCount('audit_logs', 2);
        $this->post('/staff/logout');
        $this->post('/staff/login', ['username'=>'test-tech', 'password'=>$payload['password']])->assertRedirect(route('staff.home'));
        $this->get('/staff/technical/errors')->assertOk();
        $this->get('/staff/employees')->assertForbidden();
        $this->actingAs($manager, 'staff')->patch('/staff/employees/'.$employee->id.'/role', ['role'=>'staff'])->assertRedirect();
        $this->actingAs($user, 'staff')->get('/staff/technical/errors')->assertForbidden();
        $this->assertDatabaseCount('audit_logs', 3);
    }
}
