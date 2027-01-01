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
            version_number INTEGER, effective_from TEXT, effective_to TEXT, is_locked INTEGER DEFAULT 0, configuration TEXT)');
        foreach (['a', 'b', 'global'] as $key) {
            DB::table('policies')->insert(['id' => $key, 'name' => 'Policy-'.$key]);
            DB::table('policy_versions')->insert(['id' => $key, 'policy_id' => $key, 'scope_id' => $key === 'global' ? null : $key,
                'scope_type' => $key === 'global' ? 'SYSTEM' : 'CENTER', 'configuration' => 'private-config',
                'version_number' => 1, 'effective_from' => '2026-01-01 00:00:00', 'is_locked' => $key === 'global']);
        }
        // Ignore malformed legacy imports even if the V1 check is absent in SQLite.
        DB::table('policies')->insert(['id' => 'invalid', 'name' => 'Malformed']);
        DB::table('policy_versions')->insert(['id' => 'invalid', 'policy_id' => 'invalid', 'scope_type' => 'SYSTEM',
            'scope_id' => 'a', 'version_number' => 1, 'effective_from' => '2026-01-01 00:00:00']);
        $url = '/staff/policies';
        $this->get($url)->assertForbidden();
        $this->actingAs(MedicalAccount::findOrFail('b'), 'staff')->get($url)->assertForbidden();
        $this->actingAs(MedicalAccount::findOrFail('a'), 'staff')->get($url.'?center_id=b')
            ->assertOk()->assertSee('Policy-a')->assertDontSee('Policy-b')->assertSee('Policy-global')->assertDontSee('Malformed')
            ->assertDontSee('private-config')->assertHeaderContains('Cache-Control', 'no-store');
        $this->get($url.'?policy=b&from=2026-01-01')->assertNotFound();
        $this->get($url.'?policy=a&from=2026-01-01')->assertSee('تتداخل الفترة');
        $this->get($url.'?policy=global&from=2026-01-01')->assertSee('سياسة النظام مقفلة');
        $this->get($url.'?policy=a&from=2025-01-01&to=2026-01-01')->assertSee('لم يظهر تداخل');
        $this->get($url.'?policy=a&from=2026-01-01&to=2025-01-01')->assertSessionHasErrors('to');
        $this->assertDatabaseCount('policy_versions', 4);
        DB::table('medical_centers')->where('id', 'a')->update(['is_active' => false]);
        $this->get($url)->assertForbidden();
    }

    public function test_policy_review_checks_actor_period_scope_lock_and_immutable_history(): void
    {
        config(['server.role' => 'CLOUD']);
        $this->seed(StaffAccessSeeder::class);
        $this->travelTo(now()->startOfDay());
        DB::statement('CREATE TABLE policies (id TEXT PRIMARY KEY, policy_key TEXT UNIQUE, name TEXT)');
        DB::statement('CREATE TABLE policy_versions (id TEXT PRIMARY KEY, policy_id TEXT, scope_type TEXT, scope_id TEXT,
            version_number INTEGER, is_locked INTEGER, effective_from TEXT, effective_to TEXT, configuration TEXT, approved_by TEXT)');
        DB::statement('CREATE TABLE appointments (id TEXT PRIMARY KEY, policy_version_id TEXT NOT NULL)');
        (require database_path('migrations/phase01/2026_12_23_000002_policy_reviews.php'))->up();
        $password = ' Synthetic-staff-phrase ';
        DB::table('users')->update(['account_type' => 'STAFF', 'password' => \Illuminate\Support\Facades\Hash::make($password)]);
        $author = MedicalAccount::findOrFail('a');
        $reviewer = MedicalAccount::findOrFail('b');
        $url = '/staff/policies/reviews';
        $this->actingAs($author, 'staff')->get($url)->assertForbidden();
        $role = DB::table('roles')->where('name', 'central_admin')->value('id');
        foreach (['a', 'b'] as $user) {
            DB::table('user_roles')->insert(['role_id' => $role, 'user_id' => $user]);
        }
        $this->get($url)->assertOk()->assertSee('payment_minutes');
        $this->post($url, ['staff_totp_actor' => 'a'])->assertSessionHasErrors('current_password');
        $this->post($url, ['current_password' => trim($password)])->assertSessionHasErrors('current_password');
        $this->assertDatabaseCount('policy_reviews', 0);
        config(['server.role' => 'LOCAL']);
        $this->get($url)->assertForbidden();
        config(['server.role' => 'CLOUD']);
        $system = ['policy_key' => 'payment_minutes', 'scope_type' => 'SYSTEM', 'locked' => 1, 'current_password' => $password,
            'from' => now()->addDay()->toDateString(), 'to' => now()->addDays(3)->toDateString()];
        $this->post($url, array_replace($system, ['to' => $system['from']]))->assertSessionHasErrors('to');
        $this->post($url, $system + ['amount' => 999])->assertRedirect();
        $first = DB::table('policy_reviews')->first();
        $this->assertSame(5, $first->amount);
        $publish = $url.'/'.$first->id.'/publish';
        $this->post($publish, ['confirm' => 1, 'current_password' => $password])->assertForbidden();
        $this->actingAs($reviewer, 'staff')->get($url)->assertOk()->assertSee($publish);
        $this->post($publish, ['confirm' => 1])->assertSessionHasErrors('current_password');
        $this->post($publish, ['confirm' => 1, 'current_password' => trim($password)])->assertSessionHasErrors('current_password');
        $this->post($publish, ['current_password' => $password])->assertSessionHasErrors('confirm');
        $this->post($publish, ['confirm' => 1, 'current_password' => $password])->assertRedirect();
        $this->post($publish, ['confirm' => 1, 'current_password' => $password])->assertConflict();
        $this->assertDatabaseHas('policy_versions', ['version_number' => 1, 'approved_by' => 'b']);
        $center = (string) \Illuminate\Support\Str::uuid();
        DB::table('medical_centers')->insert(['id' => $center, 'is_active' => true]);
        $child = array_replace($system, ['scope_type' => 'CENTER', 'scope_id' => $center]);
        foreach ([$child, $system] as $data) {
            $this->actingAs($author, 'staff')->post($url, $data)->assertRedirect();
            $draft = DB::table('policy_reviews')->whereNull('published_version_id')->where('scope_type', $data['scope_type'])->value('id');
            $this->actingAs($reviewer, 'staff')->post($url.'/'.$draft.'/publish', ['confirm' => 1, 'current_password' => $password])->assertSessionHasErrors('period');
        }
        $this->assertDatabaseCount('policy_versions', 1);
        $next = array_replace($system, ['from' => $system['to'], 'to' => now()->addDays(4)->toDateString()]);
        $this->actingAs($author, 'staff')->post($url, $next)->assertRedirect();
        $last = DB::table('policy_reviews')->where('effective_from', $next['from'].' 00:00:00')->value('id');
        $this->actingAs($reviewer, 'staff')->post($url.'/'.$last.'/publish', ['confirm' => 1, 'current_password' => $password])->assertRedirect();
        $this->assertDatabaseHas('policy_versions', ['version_number' => 2, 'approved_by' => 'b']);
        $this->assertDatabaseCount('policy_versions', 2);
        $this->assertDatabaseCount('audit_logs', 6);
        $path = app(\App\Modules\MasterData\Infrastructure\CatalogStore::class)->policyPath('CENTER', $center);
        $store = app(\App\Modules\Settings\Infrastructure\PolicyStore::class);
        $this->assertNull($store->effective('payment_minutes', $path, now()->toDateTimeString()));
        $this->assertSame(1, $store->effective('payment_minutes', $path, $first->effective_from)->version_number);
        $this->assertSame(2, $store->effective('payment_minutes', $path, $first->effective_to)->version_number);
        $this->assertNull($store->effective('payment_minutes', $path, $next['to'].' 00:00:00'));
        $this->get($url)->assertOk()->assertSee('مجدول');
        $query = $url.'?policy_key=payment_minutes&scope_type=CENTER&scope_id='.$center;
        $this->get($query)->assertOk()->assertSee('لا يوجد إصدار سارٍ لهذا السياق.');
        $this->travelTo(now()->parse($first->effective_from));
        $this->get($query)->assertOk()->assertSee('القيمة 5')->assertSee('الإصدار 1')->assertSee('النطاق SYSTEM')
            ->assertSee($first->effective_from);

        $published = DB::table('policy_versions')->where('version_number', 1)->first();
        DB::table('appointments')->insert(['id' => 'historic-booking', 'policy_version_id' => $published->id]);
        $restore = array_replace($system, [
            'locked' => 0,
            'restore_version_id' => $published->id,
            'from' => $next['to'],
            'to' => now()->addDays(6)->toDateString(),
        ]);
        $this->actingAs($author, 'staff')->post($url, $restore)->assertRedirect();
        $draft = DB::table('policy_reviews')->where('effective_from', $restore['from'].' 00:00:00')->first();
        $this->assertSame(1, $draft->is_locked);
        $this->actingAs($reviewer, 'staff')->get($url)->assertOk()
            ->assertSee('الحجوزات المرتبطة بإصدارات هذه السياسة في النطاق نفسه: 1');
        $this->post($url.'/'.$draft->id.'/publish', ['confirm' => 1, 'current_password' => $password])->assertRedirect();
        $this->assertDatabaseHas('policy_versions', ['version_number' => 3, 'is_locked' => 1]);
        $this->assertEquals($published, DB::table('policy_versions')->where('id', $published->id)->first());
        $this->assertDatabaseHas('appointments', ['id' => 'historic-booking', 'policy_version_id' => $published->id]);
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
        $permissions = DB::table('role_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('role_id', $role)->pluck('permissions.name')->all();
        $this->assertEqualsCanonicalizing([
            'payment_methods.manage', 'collection_accounts.manage', 'reference_values.manage',
            'policies.propose', 'policies.approve', 'doctors.manage', 'service_prices.manage', 'patients.beneficiaries.review',
        ], $permissions);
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
