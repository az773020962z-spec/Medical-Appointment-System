<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffSessionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    }

    public function test_staff_preview_is_removed(): void
    {
        $this->get('/preview/staff-login')->assertNotFound();
        $this->post('/preview/staff-login')->assertNotFound();
        $this->assertFalse(app('router')->has('preview.staff.login'));
        $this->assertFalse(app('router')->has('preview.staff.login.receive'));
    }

    public function test_staff_form_uses_the_real_endpoint_and_requires_credentials(): void
    {
        $this->get('/staff/login')->assertOk()
            ->assertSee('action="'.route('staff.authenticate').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="username"', false)
            ->assertSee('name="password"', false)
            ->assertSee('staff-login.css')->assertSee('staff-login.js')
            ->assertDontSee('name="remember"', false);
        $this->from('/staff/login')->post('/staff/login')
            ->assertRedirect('/staff/login')->assertSessionHasErrors(['username', 'password']);
    }

    public function test_sixth_staff_login_attempt_is_throttled(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/staff/login')->assertSessionHasErrors(['username', 'password']);
        }
        $this->post('/staff/login')->assertStatus(429);
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['LOCAL'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['CLOUD'])]
    public function test_only_an_active_employee_can_start_and_end_a_staff_session(string $role): void
    {
        config(['server.role' => $role]);
        DB::statement('CREATE TABLE users (id TEXT PRIMARY KEY, username TEXT, password TEXT, is_active INTEGER, full_name TEXT)');
        DB::statement('CREATE TABLE employees (user_id TEXT, center_id TEXT, employment_status TEXT)');
        DB::statement('CREATE TABLE medical_centers (id TEXT, is_active INTEGER)');
        DB::statement('CREATE TABLE roles (id TEXT, name TEXT)');
        DB::statement('CREATE TABLE permissions (id TEXT, name TEXT)');
        DB::statement('CREATE TABLE user_roles (user_id TEXT, role_id TEXT)');
        DB::statement('CREATE TABLE role_permissions (role_id TEXT, permission_id TEXT)');
        $password = 'Synthetic-staff-password';
        DB::table('users')->insert([
            'id' => 'staff-1', 'username' => 'demo', 'password' => Hash::make($password),
            'is_active' => false, 'full_name' => 'Demo Staff',
        ]);
        $credentials = ['username' => 'demo', 'password' => $password];

        $this->get('/staff/home')->assertRedirect(route('staff.login'));
        $this->post('/staff/login', $credentials)->assertSessionHasErrors('username');
        DB::table('users')->update(['is_active' => true]);
        $this->post('/staff/login', $credentials)->assertSessionHasErrors('username');
        DB::table('employees')->insert(['user_id' => 'staff-1']);
        $this->from('/staff/login')->post('/staff/login', [
            'username' => 'demo', 'password' => 'synthetic-invalid',
        ])->assertRedirect('/staff/login')->assertSessionHasErrors('username')
            ->assertSessionHasInput('username', 'demo')->assertSessionMissing('_old_input.password');
        $this->assertGuest('staff');
        $this->get('/staff/login')->assertSee('تعذّر تسجيل الدخول بهذه البيانات.')
            ->assertSee('value="demo"', false)->assertDontSee('synthetic-invalid');

        $before = session()->getId();
        $this->post('/staff/login', $credentials)->assertRedirect(route('staff.home'));
        $this->assertNotSame($before, session()->getId());
        $this->get('/staff/home')->assertOk()->assertSee('Demo Staff');
        $this->get('/staff/technical/errors')->assertForbidden();
        DB::table('roles')->insert(['id' => 'tech', 'name' => 'technician']);
        DB::table('permissions')->insert(['id' => 'read-errors', 'name' => 'technical.errors.view']);
        DB::table('user_roles')->insert(['user_id' => 'staff-1', 'role_id' => 'tech']);
        DB::table('role_permissions')->insert(['role_id' => 'tech', 'permission_id' => 'read-errors']);
        $this->get('/staff/technical/errors')->assertOk()->assertSee('أخطاء التشغيل');
        $this->post('/staff/logout')->assertRedirect(route('staff.login'));
        $this->assertGuest('staff');
    }
}