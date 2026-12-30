<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Hash;
use App\Models\MedicalAccount;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\TestCase;

class PatientPasswordTest extends TestCase
{
    private const ME = '/api/v1/auth/me';
    private const URL = '/api/v1/auth/change-password';
    private const OLD = '  Previous-pass-01 ';
    private const NEXT = '  Updated-pass-02 ';

    private MedicalAccount $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        config(['server.role' => 'CLOUD', 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->assertSame('sqlite', DB::getDefaultConnection());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        DB::statement('CREATE TABLE users (id TEXT PRIMARY KEY, full_name TEXT, phone TEXT UNIQUE,
            account_type TEXT, is_active INTEGER, password TEXT)');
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
            'account_type' => $type, 'is_active' => true, 'password' => Hash::make(self::OLD)]);

        return MedicalAccount::findOrFail($id);
    }

    private function payload(string $new = self::NEXT): array
    {
        return ['current_password' => self::OLD, 'password' => $new, 'password_confirmation' => $new];
    }

    private function sendChange(array $data, ?string $token = null)
    {
        Auth::forgetGuards();

        return $this->withToken($token ?? $this->token)->postJson(self::URL, $data);
    }

    public function test_rotates_password_and_revokes_only_this_patients_devices(): void
    {
        $other = $this->account('+12025550124');
        $keep = $other->createToken('other', ['patient'])->plainTextToken;
        $second = $this->user->createToken('tablet', ['patient'])->plainTextToken;
        $this->sendChange($this->payload())->assertOk()->assertExactJson([
            'success' => true, 'message' => 'تم تغيير كلمة المرور. سجّل الدخول مجددًا.',
            'data' => ['reauthentication_required' => true],
        ]);
        $this->assertDatabaseCount('personal_access_tokens', 1);
        foreach ([$this->token, $second, $keep] as $token) {
            Auth::forgetGuards();
            $this->withToken($token)->getJson(self::ME)->assertStatus($token === $keep ? 200 : 401);
        }
        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertDatabaseHas('audit_logs', ['action' => 'patient.password.changed',
            'user_id' => $this->user->id, 'entity_id' => $this->user->id, 'new_values' => '{"sessions_revoked":true}']);
        $this->assertSame($this->user->phone, $this->user->fresh()->phone);
        $this->assertDatabaseCount('patients', 0);
        foreach ([self::OLD, trim(self::NEXT), self::NEXT] as $password) {
            $this->postJson('/api/v1/auth/login', ['phone' => $this->user->phone, 'password' => $password])
                ->assertStatus($password === self::NEXT ? 200 : 401);
        }
    }

    public function test_wrong_reused_missing_confirmation_mismatch_and_extra_fields(): void
    {
        $input = $this->payload();
        $this->sendChange(['current_password' => trim(self::OLD)] + $input)
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->sendChange($this->payload(self::OLD))->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->sendChange($input + ['id' => 'other'])->assertUnprocessable();
        $this->sendChange(['password_confirmation' => 'wrong'] + $input)->assertUnprocessable();
        unset($input['password_confirmation']);
        $this->sendChange($input)->assertUnprocessable()->assertJsonValidationErrors('password_confirmation');
        $this->assertDatabaseHas('users', $this->user->getAttributes());
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_blank_rejection_preserves_hash_and_sessions(): void
    {
        $hash = $this->user->fresh()->password;
        $other = $this->user->createToken('other', ['patient'])->plainTextToken;
        foreach ([' ', "\t", "\u{00a0}"] as $space) {
            $this->sendChange($this->payload(str_repeat($space, 15)))
                ->assertUnprocessable()->assertJsonValidationErrors('password');
        }
        $this->assertSame($hash, $this->user->fresh()->password);
        $this->assertDatabaseCount('audit_logs', 0);
        foreach ([$this->token, $other] as $token) {
            Auth::forgetGuards();
            $this->withToken($token)->getJson(self::ME)->assertOk();
        }
    }

    private function assertLogin(string $password): void
    {
        $this->postJson('/api/v1/auth/login', ['phone' => $this->user->phone, 'password' => $password])->assertOk();
    }

    public function test_utf8_limits_are_independent(): void
    {
        foreach ([str_repeat('م', 14), str_repeat('م', 36).'a', str_repeat('a', 73), self::NEXT."\0"] as $bad) {
            $this->sendChange($this->payload($bad))->assertUnprocessable()->assertJsonValidationErrors('password');
        }
        $this->sendChange($this->payload(str_repeat('م', 36)))->assertOk();
        $this->assertLogin(str_repeat('م', 36));
    }

    public function test_fifteen_characters_and_legacy_current_are_accepted(): void
    {
        DB::table('users')->where('id', $this->user->id)->update(['password' => Hash::make('legacy')]);
        $this->assertLogin('legacy');
        $this->sendChange(['current_password' => 'legacy'] + $this->payload(str_repeat('م', 15)))->assertOk();
        $this->assertLogin(str_repeat('م', 15));
    }

    public function test_scope_and_token_checks(): void
    {
        $this->postJson(self::URL, [])->assertUnauthorized();
        $staff = $this->account('+12025550125', 'STAFF');
        $revoked = $this->user->createToken('revoked', ['patient']);
        $revoked->accessToken->delete();
        foreach ([$staff->createToken('s', ['patient']), $this->user->createToken('x', ['other']),
            $this->user->createToken('e', ['patient'], now()->subMinute()), $revoked] as $bad) {
            $this->sendChange($this->payload(), $bad->plainTextToken)->assertUnauthorized();
        }
        DB::table('users')->where('id', $this->user->id)->update(['is_active' => false]);
        $this->sendChange($this->payload())->assertUnauthorized();
        config(['server.role' => 'LOCAL']);
        $this->sendChange($this->payload())->assertNotFound();
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_account_limiter_is_shared_across_devices_and_ips(): void
    {
        $second = $this->user->createToken('tablet', ['patient'])->plainTextToken;
        for ($i = 0; $i < 5; $i++) {
            $this->sendChange([])->assertUnprocessable();
        }
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.2']);
        $this->sendChange([], $second)->assertStatus(429)->assertHeader('Retry-After');
        $this->travel(901)->seconds();
        $this->sendChange([])->assertUnprocessable();
    }

    public function test_ip_limiter_is_shared_across_accounts(): void
    {
        $second = $this->account('+12025550124')->createToken('b', ['patient'])->plainTextToken;
        $third = $this->account('+12025550125')->createToken('c', ['patient'])->plainTextToken;
        for ($i = 0; $i < 10; $i++) {
            $this->sendChange([], $i < 5 ? $this->token : $second)->assertUnprocessable();
        }
        $this->sendChange([], $third)->assertStatus(429)->assertJsonPath('error_code', 'TOO_MANY_ATTEMPTS');
        $this->travel(61)->seconds();
        $this->sendChange([], $third)->assertUnprocessable();
    }

    public function test_audit_failure_rolls_back_hash_and_revocations_without_disclosure(): void
    {
        $this->user->createToken('tablet', ['patient']);
        DB::statement("CREATE TRIGGER reject_audit BEFORE INSERT ON audit_logs BEGIN SELECT RAISE(ABORT, 'secret'); END");
        Log::spy();
        $this->sendChange($this->payload())->assertStatus(500)->assertExactJson(['success' => false,
            'message' => 'تعذّر إتمام الطلب.', 'error_code' => 'SERVER_ERROR', 'errors' => []]);
        Log::shouldHaveReceived('error')->once()->with('Password change failed',
            ['exception_type' => \Illuminate\Database\QueryException::class]);
        $this->assertDatabaseHas('users', $this->user->getAttributes());
        $this->assertDatabaseCount('personal_access_tokens', 2);
        $this->assertDatabaseCount('audit_logs', 0);
    }
}
