<?php

namespace Tests\Feature;

use App\Models\MedicalAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class BeneficiaryTest extends TestCase
{
    public function test_review_is_required_and_unlink_preserves_the_file(): void
    {
        config(['server.role' => 'CLOUD', 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (['users(id TEXT,full_name TEXT,phone TEXT, account_type TEXT,is_active INTEGER,password TEXT)', 'medical_centers(id TEXT,is_active INTEGER)', 'employees(user_id TEXT,center_id TEXT,employment_status TEXT)', 'roles(id TEXT,name TEXT)', 'permissions(id TEXT,name TEXT)', 'user_roles(user_id TEXT,role_id TEXT)', 'role_permissions(role_id TEXT,permission_id TEXT)', 'patients(id TEXT,phone TEXT,birth_date TEXT,full_name TEXT,patient_number TEXT,owner_role TEXT,is_active INTEGER)', 'audit_logs(id TEXT,user_id TEXT,action TEXT,entity_type TEXT,entity_id TEXT,source_server TEXT,new_values TEXT)', 'patient_accounts(id TEXT,user_id TEXT,patient_id TEXT,relationship TEXT,is_primary INTEGER,authorization_status TEXT)', 'beneficiary_link_requests(id TEXT,user_id TEXT,center_id TEXT,relationship TEXT,status TEXT,reviewed_by TEXT,patient_id TEXT,review_reference TEXT,reviewed_at TEXT,created_at TEXT)'] as $table) {
            DB::statement('CREATE TABLE '.$table);
        }
        (require database_path('migrations/2026_12_15_000001_create_personal_access_tokens_table.php'))->up();
        $pw = Str::random(19);
        foreach (['actor' => 'STAFF', 'person' => 'PATIENT'] as $id => $type) {
            DB::table('users')->insert(['id' => $id, 'is_active' => 1, 'full_name' => 'Demo', 'phone' => '123', 'account_type' => $type, 'password' => Hash::make($pw)]);
        }
        DB::table('medical_centers')->insert(['id' => 'c', 'is_active' => 1]);
        DB::table('employees')->insert(['user_id' => 'actor', 'employment_status' => 'ACTIVE', 'center_id' => 'c']);
        DB::table('patients')->insert(['id' => 'patient', 'owner_role' => 'LOCAL', 'full_name' => 'Private Name', 'patient_number' => 'P-1', 'is_active' => 1]);
        DB::table('roles')->insert(['id' => 'r', 'name' => 'staff']);
        DB::table('permissions')->insert(['id' => 'p', 'name' => 'patients.beneficiaries.review']);
        DB::table('user_roles')->insert(['role_id' => 'r', 'user_id' => 'actor']);
        $url = '/api/v1/patients/beneficiaries';
        $this->getJson($url)->assertUnauthorized();
        $token = MedicalAccount::findOrFail('person')->createToken('test', ['patient'])->plainTextToken;
        $this->withToken($token);
        $request = ['relationship' => 'relative'];
        $this->postJson($url, $request + ['patient_id' => 'patient'])->assertUnprocessable();
        $id = $this->postJson($url, $request)->assertStatus(202)->assertDontSee('Private Name')->json('data.request_id');
        $this->getJson($url)->assertJsonCount(0, 'data.items');
        $this->actingAs(MedicalAccount::findOrFail('actor'), 'staff');
        $staff = '/staff/beneficiaries';
        $this->get($staff)->assertForbidden();
        DB::table('role_permissions')->insert(['role_id' => 'r', 'permission_id' => 'p']);
        $this->get($staff)->assertOk()->assertSee($id);
        $decision = ['current_password' => $pw, 'review_reference' => 'TEST-REF', 'patient_number' => 'P-1', 'decision' => 'ACTIVE'];
        $this->post("$staff/$id", ['current_password' => 'invalid'] + $decision)->assertSessionHasErrors('current_password');
        $this->assertDatabaseCount('patient_accounts', 0);
        $this->post("$staff/$id", $decision)->assertRedirect($staff);
        $this->post("$staff/$id", $decision)->assertStatus(409);
        $link = $this->getJson($url)->assertJsonPath('data.items.0.full_name', 'Private Name')->json('data.items.0.id');
        $this->deleteJson("$url/$link")->assertOk();
        $this->assertDatabaseCount('patients', 1);
        $this->getJson($url)->assertJsonCount(0, 'data.items');
        $id = $this->postJson($url, $request)->json('data.request_id');
        $this->post("$staff/$id", ['decision' => 'REJECTED'] + $decision)->assertRedirect($staff);
        $this->assertDatabaseHas('beneficiary_link_requests', ['status' => 'REJECTED']);
        $id = $this->postJson($url, $request)->json('data.request_id');
        $this->post("$staff/$id", $decision)->assertRedirect($staff);
        $this->assertDatabaseCount('patient_accounts', 1);
        $this->assertDatabaseHas('patient_accounts', ['id' => $link, 'authorization_status' => 'ACTIVE']);
        DB::table('patient_accounts')->update(['authorization_status' => 'ACTIVE', 'is_primary' => 1]);
        $this->deleteJson("$url/$link")->assertForbidden();
        DB::table('patient_accounts')->update(['user_id' => 'other']);
        $this->getJson($url)->assertJsonCount(0, 'data.items');
        $this->deleteJson("$url/$link")->assertNotFound();
        DB::table('patients')->update(['phone' => '123']);
        $this->postJson($url.'/self')->assertStatus(409);
        DB::table('patients')->update(['phone' => null]);
        $self = $this->postJson($url.'/self')->assertCreated()->assertJsonPath('data.beneficiary.is_primary', true)->json('data.beneficiary.id');
        $this->postJson($url.'/self')->assertStatus(409);
        $this->patchJson("$url/$self", ['full_name' => 'Edited'])->assertOk();
        $this->assertDatabaseHas('users', ['id' => 'person', 'full_name' => 'Demo']);
        $this->patchJson("$url/$self", ['owner_role' => 'LOCAL'])->assertUnprocessable();
        DB::table('patients')->update(['owner_role' => 'LOCAL']);
        $this->patchJson("$url/$self", ['full_name' => 'Change'])->assertForbidden();
        $this->assertStringNotContainsString('TEST-REF', DB::table('audit_logs')->pluck('new_values')->implode(''));
    }
}
