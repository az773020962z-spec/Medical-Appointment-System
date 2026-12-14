<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffSessionTest extends TestCase
{
    public function test_only_an_active_employee_can_start_and_end_a_staff_session(): void
    {
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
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
        $this->post('/staff/login', $credentials)->assertRedirect(route('staff.home'));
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