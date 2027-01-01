<?php

namespace Tests\Feature;

use App\Models\MedicalAccount;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class ReceptionPatientsTest extends TestCase
{
    public function test_local_reception_search_and_registration_preserve_owner_and_audit(): void
    {
        config(['server.role' => 'LOCAL', 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        foreach ([
            "patients (id TEXT PRIMARY KEY, patient_number TEXT DEFAULT 'P-TEST', full_name TEXT, phone TEXT, birth_date TEXT, owner_role TEXT)",
            'medical_centers (id TEXT, is_active INTEGER)',
            'users (id TEXT, is_active INTEGER, account_type TEXT)',
            'employees (user_id TEXT, center_id TEXT, employment_status TEXT)',
            'roles (id TEXT, name TEXT)',
            'permissions (id TEXT, name TEXT)',
            'user_roles (user_id TEXT, role_id TEXT)',
            'role_permissions (role_id TEXT, permission_id TEXT)',
            'audit_logs (id TEXT, user_id TEXT, action TEXT, entity_type TEXT, entity_id TEXT, source_server TEXT, new_values TEXT)',
        ] as $table) {
            DB::statement('CREATE TABLE '.$table);
        }
        DB::table('medical_centers')->insert(['id' => 'center', 'is_active' => 1]);
        DB::table('users')->insert(['id' => 'staff', 'is_active' => 1, 'account_type' => 'STAFF']);
        DB::table('employees')->insert(['user_id' => 'staff', 'center_id' => 'center', 'employment_status' => 'ACTIVE']);
        DB::table('roles')->insert(['id' => 'reception', 'name' => 'reception']);
        DB::table('permissions')->insert(['id' => 'access', 'name' => 'patients.reception.manage']);
        DB::table('user_roles')->insert(['user_id' => 'staff', 'role_id' => 'reception']);
        $this->actingAs(MedicalAccount::findOrFail('staff'), 'staff');
        $this->get('/staff/patients')->assertForbidden();
        DB::table('role_permissions')->insert(['role_id' => 'reception', 'permission_id' => 'access']);
        $request = ['full_name' => 'Sample Patient', 'phone' => '+967700000099', 'owner_role' => 'CLOUD'];
        $this->post('/staff/patients', $request)->assertRedirect('/staff/patients');
        $this->assertDatabaseHas('patients', ['full_name' => 'Sample Patient', 'owner_role' => 'LOCAL']);
        $this->post('/staff/patients', $request)->assertSessionHasErrors('full_name');
        $this->assertDatabaseCount('patients', 1);
        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertStringNotContainsString($request['phone'], DB::table('audit_logs')->value('new_values'));
        $this->get('/staff/patients?search=P-TEST')->assertOk()->assertSee('Sample Patient');
        $this->get('/staff/patients?search=absent')->assertOk()->assertDontSee('Sample Patient');
        $path = '/staff/patients/'.DB::table('patients')->value('id');
        $this->patch($path, ['full_name' => 'Edited'] + $request)->assertRedirect('/staff/patients');
        $this->assertDatabaseHas('patients', ['full_name' => 'Edited', 'owner_role' => 'LOCAL']);
        foreach (['CLOUD', null] as $owner) {
            DB::table('patients')->update(['owner_role' => $owner]);
            $this->patch($path, $request)->assertForbidden();
        }
        $this->assertDatabaseCount('audit_logs', 2);
        config(['server.role' => 'CLOUD']);
        $this->get('/staff/patients')->assertForbidden();
    }
}
