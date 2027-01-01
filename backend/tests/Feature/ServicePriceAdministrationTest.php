<?php

namespace Tests\Feature;

use App\Models\MedicalAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ServicePriceAdministrationTest extends TestCase
{
    public function test_price_publication_requires_permission_and_keeps_existing_ranges(): void
    {
        config(['server.role' => 'CLOUD', 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->travelTo(now()->startOfDay());
        foreach ([
            'medical_centers (id TEXT, is_active INTEGER)',
            'users (id TEXT, account_type TEXT, is_active INTEGER, full_name TEXT, password TEXT)',
            'employees (id TEXT, user_id TEXT, center_id TEXT, employment_status TEXT)',
            'roles (id TEXT, name TEXT)',
            'permissions (id TEXT, name TEXT)',
            'user_roles (user_id TEXT, role_id TEXT)',
            'role_permissions (role_id TEXT, permission_id TEXT)',
            'doctors (id TEXT, employee_id TEXT, is_active INTEGER)',
            'services (id TEXT, name TEXT, is_active INTEGER)',
            'doctor_services (id TEXT, doctor_id TEXT, service_id TEXT, is_active INTEGER)',
            'service_prices (id TEXT, doctor_service_id TEXT, price TEXT, effective_from TEXT, effective_to TEXT)',
            'audit_logs (id TEXT, user_id TEXT, action TEXT, entity_type TEXT, entity_id TEXT, source_server TEXT, new_values TEXT)',
        ] as $table) {
            DB::statement('CREATE TABLE '.$table);
        }
        $service = '9e19ab94-b446-496b-ab59-974172d10d28';
        $password = 'synthetic-test-password';
        DB::table('medical_centers')->insert(['id' => 'center', 'is_active' => 1]);
        DB::table('users')->insert(['id' => 'actor', 'account_type' => 'STAFF', 'is_active' => 1,
            'full_name' => 'Demo Doctor', 'password' => Hash::make($password)]);
        DB::table('employees')->insert(['id' => 'employee', 'user_id' => 'actor', 'center_id' => 'center', 'employment_status' => 'ACTIVE']);
        DB::table('roles')->insert(['id' => 'role', 'name' => 'existing']);
        DB::table('permissions')->insert(['id' => 'permission', 'name' => 'service_prices.manage']);
        DB::table('user_roles')->insert(['user_id' => 'actor', 'role_id' => 'role']);
        DB::table('doctors')->insert(['id' => 'doctor', 'employee_id' => 'employee', 'is_active' => 1]);
        DB::table('services')->insert(['id' => 'service', 'name' => 'Demo Service', 'is_active' => 1]);
        DB::table('doctor_services')->insert(['id' => $service, 'doctor_id' => 'doctor', 'service_id' => 'service', 'is_active' => 1]);
        $this->actingAs(MedicalAccount::findOrFail('actor'), 'staff');
        $url = '/staff/service-prices';
        $this->get($url)->assertForbidden();
        DB::table('role_permissions')->insert(['role_id' => 'role', 'permission_id' => 'permission']);
        $this->get($url)->assertOk()->assertSee('Demo Service');

        $data = ['doctor_service_id' => $service, 'price' => '20.00',
            'effective_from' => now()->addDay()->format('Y-m-d\TH:i'),
            'effective_to' => now()->addDays(2)->format('Y-m-d\TH:i')];
        $this->post($url, $data + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertDatabaseCount('service_prices', 0);
        $this->post($url, $data + ['current_password' => $password])->assertSessionHasNoErrors();
        $this->post($url, $data + ['current_password' => $password])->assertSessionHasErrors('effective_from');

        $this->post($url, array_replace($data, ['current_password' => $password, 'price' => '22.00',
            'effective_from' => $data['effective_to'], 'effective_to' => null]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('service_prices', 2);
        $this->assertDatabaseHas('service_prices', ['price' => '20.00']);
        $this->assertDatabaseCount('audit_logs', 2);
        $this->assertStringNotContainsString($password, DB::table('audit_logs')->pluck('new_values')->implode(''));
        DB::statement('CREATE TABLE service_default_prices(id TEXT,service_id TEXT,price TEXT,effective_from TEXT,effective_to TEXT)');
        $key = (string) Str::uuid();
        DB::table('services')->insert(['id' => $key, 'name' => 'Default test', 'is_active' => 1]);
        $this->get($url)->assertOk()->assertSee('Default test');
        $base = ['service_id' => $key, 'price' => '15.00', 'effective_from' => $data['effective_from'], 'current_password' => $password];
        $this->post($url, $base + ['doctor_service_id' => $service])->assertSessionHasErrors('doctor_service_id');
        $this->post($url, $base)->assertSessionHasNoErrors();
        $next = array_replace($base, ['effective_from' => $data['effective_to'], 'price' => '18.00']);
        $this->post($url, $next)->assertSessionHasErrors('effective_from');
        $this->post($url, $next + ['replace_open' => '1'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('service_default_prices', 2);
        $this->assertDatabaseHas('service_default_prices', ['price' => '15.00', 'effective_to' => now()->addDays(2)->toDateTimeString()]);
        config(['server.role' => 'LOCAL']);
        $this->get($url)->assertForbidden();
    }
}
