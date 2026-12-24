<?php

namespace Tests\Feature;

use App\Application\UpdatePatientProfile;
use App\Models\MedicalAccount;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\TestCase;

class PatientProfileTest extends TestCase
{
    private const ME = '/api/v1/auth/me';
    private const PROFILE = '/api/v1/auth/profile';

    private MedicalAccount $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        config(['server.role' => 'CLOUD', 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->assertSame('sqlite', DB::getDefaultConnection());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        DB::statement('CREATE TABLE users (id TEXT PRIMARY KEY, full_name TEXT, phone TEXT UNIQUE,
            account_type TEXT, is_active INTEGER)');
        DB::statement('CREATE TABLE audit_logs (id TEXT PRIMARY KEY, user_id TEXT, action TEXT,
            entity_type TEXT, entity_id TEXT, source_server TEXT, new_values TEXT)');
        DB::statement('CREATE TABLE patients (id TEXT PRIMARY KEY, full_name TEXT)');
        DB::statement('CREATE TABLE patient_accounts (patient_id TEXT, user_id TEXT)');
        (require database_path('migrations/2026_12_15_000001_create_personal_access_tokens_table.php'))->up();
        $this->user = $this->account('+12025550123');
        $this->token = $this->user->createToken('mobile', ['patient'])->plainTextToken;
    }

    private function account(string $phone, string $type = 'PATIENT'): MedicalAccount
    {
        $id = (string) Str::uuid();
        DB::table('users')->insert(['id' => $id, 'full_name' => 'Original', 'phone' => $phone,
            'account_type' => $type, 'is_active' => true]);

        return MedicalAccount::findOrFail($id);
    }

    public function test_only_the_explicit_phone_option_expands_the_current_account(): void
    {
        $other = $this->account('+12025550124');
        $this->withToken($this->token)->getJson(self::ME)
            ->assertOk()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertExactJson(['success' => true, 'message' => 'بيانات الحساب.',
                'data' => ['user' => $this->user->only(['id', 'full_name'])]]);
        Auth::forgetGuards();
        $this->getJson(self::ME.'?include=phone&id='.$other->id)->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertExactJson(['success' => true, 'message' => 'بيانات الحساب.',
                'data' => ['user' => $this->user->only(['id', 'full_name', 'phone'])]]);
        foreach (['password', '', 'phone,password', 'phone[]'] as $value) {
            $this->getJson(self::ME.'?include='.$value)->assertUnprocessable()->assertJsonValidationErrors('include');
        }
        $this->getJson(self::ME.'?include[]=phone')->assertUnprocessable()->assertJsonValidationErrors('include');
    }

    public function test_name_change_is_audited_once_without_values_and_preserves_sessions_and_medical_data(): void
    {
        $id = $this->user->id;
        $other = $this->account('+12025550124');
        $second = $this->user->createToken('tablet', ['patient'])->plainTextToken;
        DB::table('patients')->insert(['id' => 'p', 'full_name' => 'Beneficiary']);
        DB::table('patient_accounts')->insert(['patient_id' => 'p', 'user_id' => $id]);
        $name = 'اسم  مختلف';
        $this->withToken($this->token)->patchJson(self::PROFILE, ['full_name' => "  $name  "])
            ->assertOk()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertExactJson(['success' => true, 'message' => 'تم حفظ بيانات الحساب.',
                'data' => ['user' => ['id' => $id, 'full_name' => $name]]]);
        Auth::forgetGuards();
        $this->patchJson(self::PROFILE, ['full_name' => $name])->assertOk();
        foreach ([$this->token, $second] as $token) {
            Auth::forgetGuards();
            $this->withToken($token)->getJson(self::ME.'?include=phone')->assertOk()
                ->assertJsonPath('data.user.full_name', $name)->assertJsonPath('data.user.phone', $this->user->phone);
        }
        $this->assertDatabaseCount('personal_access_tokens', 2);
        $this->assertDatabaseHas('users', $other->getAttributes());
        $this->assertDatabaseHas('patients', ['id' => 'p', 'full_name' => 'Beneficiary']);
        $this->assertDatabaseHas('patient_accounts', ['patient_id' => 'p', 'user_id' => $id]);
        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $id, 'entity_id' => $id, 'entity_type' => 'user',
            'source_server' => 'CLOUD', 'action' => 'patient.profile.updated', 'new_values' => '{"fields":["full_name"]}']);
    }

    public function test_name_limits_count_characters_after_trimming(): void
    {
        $this->withToken($this->token);
        foreach ([[], ['full_name' => null], ['full_name' => false], ['full_name' => 3], ['full_name' => []],
            ['full_name' => " \t\n"], ['full_name' => str_repeat('م', 151)]] as $data) {
            $this->patchJson(self::PROFILE, $data)->assertUnprocessable()
                ->assertJsonPath('error_code', 'VALIDATION_FAILED')->assertJsonValidationErrors('full_name');
        }
        $this->assertDatabaseCount('audit_logs', 0);
        foreach (['م', '0', str_repeat('م', 150)] as $name) {
            $this->patchJson(self::PROFILE, ['full_name' => "  $name  "])->assertOk()
                ->assertJsonPath('data.user.full_name', $name);
            $this->assertSame($name, $this->user->fresh()->full_name);
        }
    }

    public function test_disallowed_fields_even_null_and_query_overrides_fail_without_writes(): void
    {
        $other = $this->account('+12025550124');
        $this->withToken($this->token);
        foreach (['id' => $other->id, 'user_id' => $other->id, 'phone' => null, 'patient_id' => 'p',
            'account_type' => 'STAFF', 'is_active' => false, 'password' => 'hidden', 'roles' => [], 'extra' => ''] as $field => $value) {
            $this->patchJson(self::PROFILE, ['full_name' => 'Edited', $field => $value])
                ->assertUnprocessable()->assertJsonValidationErrors($field === 'phone' ? 'phone' : 'fields');
        }
        $this->patchJson(self::PROFILE.'?id='.$other->id, ['full_name' => 'Edited'])->assertUnprocessable();
        $this->patch(self::PROFILE, ['full_name' => 'Edited'])->assertUnprocessable();
        $this->assertDatabaseHas('users', $other->getAttributes());
        $this->assertDatabaseHas('users', $this->user->getAttributes());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    private function assertDenied(int $status): void
    {
        Auth::forgetGuards();
        $this->getJson(self::ME.'?include=phone')->assertStatus($status)->assertJsonMissingPath('data');
        Auth::forgetGuards();
        $response = $this->patchJson(self::PROFILE, ['full_name' => 'Denied'])->assertStatus($status);
        if ($status === 401) {
            $response->assertJsonPath('error_code', 'UNAUTHENTICATED');
        }
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_requires_active_patient_with_valid_personal_token_and_patient_ability(): void
    {
        $this->assertDenied(401);
        $staff = $this->account('+12025550124', 'STAFF');
        $revoked = $this->user->createToken('revoked', ['patient']);
        $revoked->accessToken->delete();
        foreach (['invalid', $staff->createToken('staff', ['patient'])->plainTextToken,
            $this->user->createToken('wrong', ['other'])->plainTextToken,
            $this->user->createToken('expired', ['patient'], now()->subMinute())->plainTextToken,
            $revoked->plainTextToken] as $token) {
            $this->withToken($token);
            $this->assertDenied(401);
        }
        DB::table('users')->where('id', $this->user->id)->update(['is_active' => false]);
        $this->withToken($this->token);
        $this->assertDenied(401);
        $this->assertFalse(app(UpdatePatientProfile::class)->execute($this->user->id, 'Denied'));
        $this->assertSame('Original', $this->user->fresh()->full_name);
        $this->assertSame('Original', $staff->fresh()->full_name);
    }

    public function test_local_rejects_even_a_valid_token(): void
    {
        config(['server.role' => 'LOCAL']);
        $this->withToken($this->token);
        $this->assertDenied(404);
    }

    public function test_failed_audit_rolls_back_name_and_hides_exception_details(): void
    {
        DB::statement("CREATE TRIGGER reject_audit BEFORE INSERT ON audit_logs BEGIN SELECT RAISE(ABORT, 'private'); END");
        Log::spy();
        $this->withToken($this->token)->patchJson(self::PROFILE, ['full_name' => 'Changed'])
            ->assertStatus(500)->assertExactJson(['success' => false, 'message' => 'تعذّر إتمام الطلب.',
                'error_code' => 'SERVER_ERROR', 'errors' => []]);
        Log::shouldHaveReceived('error')->once()->with('Patient profile update failed',
            ['exception_type' => \Illuminate\Database\QueryException::class]);
        $this->assertDatabaseHas('users', $this->user->getAttributes());
        $this->assertDatabaseCount('audit_logs', 0);
    }
}
