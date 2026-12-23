<?php

namespace Tests\Feature;

use App\Models\MedicalAccount;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PatientLoginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['server.role' => 'CLOUD', 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        DB::statement('CREATE TABLE users (id TEXT PRIMARY KEY, full_name TEXT, phone TEXT UNIQUE,
            account_type TEXT, is_active INTEGER, password TEXT)');
        (require database_path('migrations/2026_12_15_000001_create_personal_access_tokens_table.php'))->up();
    }

    private function account(string $phone, string $type = 'PATIENT', bool $active = true): MedicalAccount
    {
        $id = (string) Str::uuid();
        DB::table('users')->insert(['id' => $id, 'full_name' => 'Test Patient', 'phone' => $phone,
            'account_type' => $type, 'is_active' => $active, 'password' => Hash::make('example-password')]);
        return MedicalAccount::findOrFail($id);
    }

    public function test_patient_expiry_is_absolute_even_after_activity(): void
    {
        $this->freezeSecond();
        $user = $this->account('+12025550110');
        $start = now();
        $token = $this->postJson('/api/v1/auth/login', [
            'phone' => $user->phone, 'password' => 'example-password',
        ])->assertOk()->json('data.access_token');

        $this->assertTrue($user->tokens()->sole()->expires_at->equalTo($start->copy()->addDay()));
        $this->travelTo($start->copy()->addSeconds(86399));
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();
        Auth::forgetGuards();
        $this->travelTo($start->copy()->addSeconds(86401));
        $this->getJson('/api/v1/auth/me')->assertUnauthorized()
            ->assertJsonPath('error_code', 'UNAUTHENTICATED');
        Auth::forgetGuards();
        $this->postJson('/api/v1/auth/logout')->assertUnauthorized();
        $this->travelBack();
    }

    public function test_only_opted_in_cloud_development_gets_expiry_outside_testing(): void
    {
        $user = $this->account('+12025550111');
        foreach ([['cloud', false, false], ['cloud', true, true], ['production', true, false]] as [$env, $enabled, $expires]) {
            $this->app['env'] = $env;
            config(['auth.patient_development' => $enabled]);
            $this->postJson('/api/v1/auth/login', [
                'phone' => $user->phone, 'password' => 'example-password',
            ])->assertOk();
            $this->assertSame($expires, $user->tokens()->latest('id')->firstOrFail()->expires_at !== null);
        }
        $this->assertNull(config('sanctum.expiration'));
    }

    public function test_patient_can_read_account_and_revoke_only_the_current_token(): void
    {
        $user = $this->account('+967700000001');
        $other = $user->createToken('other-device', ['patient'])->plainTextToken;
        $response = $this->postJson('/api/v1/auth/login', ['phone' => $user->phone, 'password' => 'example-password'])
            ->assertOk()->assertJsonPath('data.user', $user->only(['id', 'full_name']))
            ->assertJsonPath('data.token_type', 'Bearer')->assertJsonPath('success', true);
        $token = $response->json('data.access_token');
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.user.id', $user->id);
        Auth::forgetGuards();
        $this->postJson('/api/v1/auth/logout')->assertOk();
        Auth::forgetGuards();
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        Auth::forgetGuards();
        $this->withToken($other)->getJson('/api/v1/auth/me')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_rejects_invalid_inputs_credentials_staff_and_inactive_accounts(): void
    {
        $this->postJson('/api/v1/auth/login', [])->assertUnprocessable()->assertJsonValidationErrors(['phone','password']);
        $phones = ['+967700000002', '+967700000003', '+967700000004', '+967700000005'];
        $this->account($phones[1], 'STAFF');
        $this->account($phones[2], 'PATIENT', false);
        $this->account($phones[3]);
        foreach ($phones as $i => $phone) {
            $this->postJson('/api/v1/auth/login', ['phone' => $phone, 'password' => $i === 3 ? 'wrong' : 'example-password'])
                ->assertUnauthorized()->assertJsonPath('error_code', 'INVALID_CREDENTIALS');
        }
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->postJson('/api/v1/auth/login', [])->assertStatus(429)->assertHeader('Retry-After');
    }

    public function test_requires_cloud_and_rechecks_patient_state_on_protected_requests(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        $user = $this->account('+967700000006');
        $token = $user->createToken('mobile', ['patient'])->plainTextToken;
        DB::table('users')->where('id', $user->id)->update(['is_active' => false]);
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
        config(['server.role' => 'LOCAL']);
        $this->postJson('/api/v1/auth/login', [])->assertNotFound();
    }
}
