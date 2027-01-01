<?php

namespace Tests\Feature;

use App\Models\MedicalAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

final class DoctorCatalogTest extends TestCase
{
    public function test_scoped_catalog_links_and_preserves_service_history(): void
    {
        config(['server.role' => 'CLOUD', 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        foreach ([
            'medical_centers (id TEXT,is_active INTEGER)', 'employees (id TEXT,user_id TEXT,center_id TEXT,employment_status TEXT)', 'users (id TEXT,account_type TEXT,is_active INTEGER,full_name TEXT,password TEXT)', 'roles (id TEXT,name TEXT)', 'permissions (id TEXT,name TEXT)', 'role_permissions (role_id TEXT,permission_id TEXT)', 'user_roles (user_id TEXT,role_id TEXT)',
            'audit_logs (id TEXT,user_id TEXT,action TEXT,entity_type TEXT,entity_id TEXT,source_server TEXT,new_values TEXT)',
            'departments (id TEXT,center_id TEXT,is_active INTEGER,name TEXT)', 'rooms (id TEXT,center_id TEXT,is_active INTEGER,room_number TEXT)',
            'services (id TEXT,name TEXT,default_duration INTEGER,is_active INTEGER)', 'specialties (id TEXT,name TEXT,is_active INTEGER)', 'doctors (id TEXT,employee_id TEXT,title TEXT,room_id TEXT,is_active INTEGER)', 'doctor_departments (doctor_id TEXT,department_id TEXT)', 'doctor_specialties (doctor_id TEXT,specialty_id TEXT)', 'doctor_services (id TEXT,doctor_id TEXT,service_id TEXT,duration_minutes INTEGER,is_active INTEGER DEFAULT 1)',
        ] as $table) {
            DB::statement('CREATE TABLE '.$table);
        }
        $employee = (string) Str::uuid();
        $department = (string) Str::uuid();
        DB::table('medical_centers')->insert(['id' => 'center', 'is_active' => 1]);
        DB::table('employees')->insert(['id' => $employee, 'user_id' => 'actor', 'center_id' => 'center', 'employment_status' => 'ACTIVE']);
        $password = Str::random(20);
        DB::table('users')->insert(['id' => 'actor', 'full_name' => 'طبيب تجريبي', 'account_type' => 'STAFF', 'is_active' => 1, 'password' => Hash::make($password)]);
        DB::table('departments')->insert(['id' => $department, 'name' => 'العيادات', 'is_active' => 1, 'center_id' => 'center']);
        DB::table('roles')->insert(['id' => 'role', 'name' => 'existing']);
        DB::table('user_roles')->insert(['role_id' => 'role', 'user_id' => 'actor']);
        DB::table('permissions')->insert(['id' => 'p', 'name' => 'doctors.manage']);
        $this->actingAs(MedicalAccount::findOrFail('actor'), 'staff');
        $this->assertSame('/staff/center-catalog', route('staff.catalog', [], false));
        $this->assertSame('/staff/catalog/doctors', route('staff.doctor-catalog', 'doctors', false));
        $url = '/staff/catalog/';
        $this->get($url.'services')->assertForbidden();
        DB::table('role_permissions')->insert(['role_id' => 'role', 'permission_id' => 'p']);
        $auth = ['current_password' => $password, 'is_active' => 1];
        $this->post($url.'services', ['name' => 'استشارة', 'default_duration' => 30, 'current_password' => 'wrong'] + $auth)->assertSessionHasErrors('current_password');
        $this->post($url.'services', ['name' => 'استشارة', 'default_duration' => 30] + $auth)->assertSessionHasNoErrors();
        $this->post($url.'specialties', ['name' => 'طب عام'] + $auth)->assertSessionHasNoErrors();
        $data = ['employee_id' => $employee, 'specialty_id' => DB::table('specialties')->value('id'), 'department_id' => $department, 'service_id' => DB::table('services')->value('id'), 'duration_minutes' => 20] + $auth;
        $this->post($url.'doctors', ['room_id' => (string) Str::uuid()] + $data)->assertSessionHasErrors('room_id');
        $this->assertDatabaseCount('doctors', 0);
        $room = (string) Str::uuid();
        DB::table('rooms')->insert(['id' => $room, 'center_id' => 'center', 'is_active' => 1, 'room_number' => '101']);
        $this->post($url.'doctors', ['room_id' => $room] + $data)->assertSessionHasNoErrors();
        $this->post($url.'doctors', ['id' => DB::table('doctors')->value('id'), 'title' => 'اختصاصي'] + $auth)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('doctors', ['room_id' => $room, 'title' => 'اختصاصي']);
        $this->get($url.'doctors?edit='.DB::table('doctors')->value('id'))->assertOk()->assertSee('طبيب تجريبي');
        $this->get($url.'specialties')->assertOk()->assertSee('طب عام');
        $this->get($url.'services?department='.$department)->assertOk()->assertSee('استشارة');
        $this->get($url.'services?q=absent')->assertSee('لا توجد نتائج');
        $this->post($url.'services', ['name' => 'استشارة', 'default_duration' => 25, 'id' => $data['service_id'], 'is_active' => 0] + $auth)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('services', ['is_active' => 0]);
        $this->assertDatabaseHas('doctor_services', ['duration_minutes' => 20]);
        $this->assertDatabaseCount('audit_logs', 5);
        config(['server.role' => 'LOCAL']);
        $this->get($url.'doctors')->assertForbidden();
    }
}
