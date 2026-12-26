<?php

namespace Tests\Feature;

use App\Modules\Authentication\Infrastructure\AccountStore;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PatientRegistrationTest extends TestCase
{
    private const URL = '/api/v1/auth/register';

    private function data(string $phone = '+967700000009', string $password = ' Synthetic-123 '): array
    {
        return ['full_name' => '  اختبار  ', 'phone' => $phone, 'password' => $password,
            'password_confirmation' => $password];
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['server.role' => 'CLOUD', 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        DB::statement('CREATE TABLE users (id TEXT PRIMARY KEY, full_name TEXT, phone TEXT UNIQUE,
            account_type TEXT, is_active INTEGER, password TEXT)');
        (require database_path('migrations/2026_12_15_000001_create_personal_access_tokens_table.php'))->up();
    }

    public function test_creation_then_international_login_me_and_logout(): void
    {
        $data = $this->data();
        $created = $this->postJson(self::URL, $data)->assertCreated();
        $user = DB::table('users')->sole();
        $this->assertTrue(Str::isUuid($user->id));
        $this->assertSame('PATIENT', $user->account_type);
        $this->assertSame(1, $user->is_active);
        $this->assertSame($data['phone'], $user->phone);
        $this->assertSame('اختبار', $user->full_name);
        $this->assertTrue(Hash::check($data['password'], $user->password));
        $this->assertFalse(Hash::check(trim($data['password']), $user->password));
        $created->assertExactJson(['success' => true, 'message' => 'تم إنشاء الحساب.',
            'data' => ['user' => ['id' => $user->id, 'full_name' => $user->full_name]]]);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $token = $this->postJson('/api/v1/auth/login', ['phone' => $user->phone, 'password' => $data['password']])
            ->assertOk()->json('data.access_token');
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.user.id', $user->id);
        Auth::forgetGuards();
        $this->postJson('/api/v1/auth/logout')->assertOk();
        Auth::forgetGuards();
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_local_and_client_control_fields_are_refused(): void
    {
        config(['server.role' => 'LOCAL']);
        $this->postJson(self::URL, $this->data())->assertNotFound();
        config(['server.role' => 'CLOUD']);
        foreach (['id' => 'x', 'account_type' => 'STAFF', 'is_active' => false, 'roles' => []] as $key => $value) {
            $this->postJson(self::URL, $this->data() + [$key => $value])->assertUnprocessable();
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_trimmed_name_limits(): void
    {
        foreach (['   ', '', str_repeat('م', 151)] as $name) {
            $this->postJson(self::URL, ['full_name' => $name] + $this->data())
                ->assertUnprocessable()->assertJsonValidationErrors('full_name');
        }
        foreach ([1, 150] as $i => $size) {
            $name = str_repeat('م', $size);
            $this->postJson(self::URL, ['full_name' => " $name "] + $this->data('+96770000000'.$i))
                ->assertCreated()->assertJsonPath('data.user.full_name', $name);
        }
    }

    public function test_phone_must_be_canonical_yemeni_mobile(): void
    {
        foreach (['700000009', '00967700000009', '+12025550123', '+967600000009', '+96770000009',
            '+9677000000090', '+9677 00000009', " +967700000009", "+967700000009\n", '+967٧٠٠٠٠٠٠٠٩'] as $phone) {
            $this->postJson(self::URL, $this->data($phone))->assertUnprocessable()->assertJsonValidationErrors('phone');
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_character_and_byte_limits(): void
    {
        foreach ([str_repeat('م', 14), str_repeat('م', 36).'a', str_repeat('x', 73), "example\0password"] as $password) {
            $this->postJson(self::URL, $this->data(password: $password))
                ->assertUnprocessable()->assertJsonValidationErrors('password');
        }
        foreach ([str_repeat('م', 15), str_repeat('م', 36), str_repeat('x', 72)] as $i => $password) {
            $this->postJson(self::URL, $this->data('+96770000000'.$i, $password))->assertCreated();
            $this->postJson('/api/v1/auth/login', ['phone' => '+96770000000'.$i, 'password' => $password])->assertOk();
        }
    }

    public function test_blank_passwords_are_not_registerable(): void
    {
        foreach ([' ', "\t", "\u{0085}", "\u{00a0}", "\u{180e}", "\u{2003}", "\u{202f}"] as $index => $space) {
            $this->postJson(self::URL, $this->data('+96770000000'.$index, str_repeat($space, 15)))
                ->assertUnprocessable()->assertJsonValidationErrors('password');
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_preserves_unicode_spaces_around_text(): void
    {
        $password = "\u{00a0}كلمة مرور تجريبية\u{2003}";
        $input = $this->data(password: $password);
        $this->postJson(self::URL, $input)->assertCreated();
        $this->postJson('/api/v1/auth/login', ['phone' => $input['phone'], 'password' => $password])->assertOk();
    }

    public function test_confirmation_must_match_exactly(): void
    {
        $data = $this->data();
        unset($data['password_confirmation']);
        $this->postJson(self::URL, $data)->assertUnprocessable()->assertJsonValidationErrors('password_confirmation');
        $data['password_confirmation'] = trim($data['password']);
        $this->postJson(self::URL, $data)->assertUnprocessable()->assertJsonValidationErrors('password')
            ->assertJsonPath('error_code', 'VALIDATION_FAILED')->assertDontSee($data['password_confirmation']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_conflict_never_replaces_an_existing_identity(): void
    {
        foreach ([['PATIENT', true], ['STAFF', true], ['PATIENT', false]] as $i => [$type, $active]) {
            $data = $this->data('+96770000000'.$i);
            DB::table('users')->insert(['phone' => $data['phone'], 'id' => (string) Str::uuid(),
                'account_type' => $type, 'is_active' => $active, 'password' => Hash::make('synthetic')]);
            $before = DB::table('users')->get();
            $this->postJson(self::URL, $data)->assertConflict()->assertJsonPath('error_code', 'PHONE_ALREADY_REGISTERED')
                ->assertDontSee($data['phone'])->assertDontSee($type);
            $this->assertEquals($before, DB::table('users')->get());
        }
    }

    public function test_phone_window_across_ips_and_invalid_aliases(): void
    {
        $this->freezeTime();
        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.'.$i])
                ->postJson(self::URL, $this->data())->assertStatus($i === 1 ? 201 : 409);
        }
        $this->postJson(self::URL, $this->data('700000009'))->assertUnprocessable();
        $this->travel(899)->seconds();
        $this->postJson(self::URL, $this->data())->assertStatus(429)->assertHeader('Retry-After')
            ->assertJsonPath('error_code', 'TOO_MANY_ATTEMPTS');
        $this->travel(2)->seconds();
        $this->postJson(self::URL, $this->data())->assertConflict();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_ip_window_counts_invalid_requests_independently_of_login(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson(self::URL, [])->assertUnprocessable();
        }
        $this->postJson(self::URL, $this->data())->assertStatus(429)->assertHeader('Retry-After');
        $this->postJson('/api/v1/auth/login', [])->assertUnprocessable();
        $this->travel(61)->seconds();
        $this->postJson(self::URL, $this->data())->assertCreated();
    }

    public function test_unexpected_failure_hides_exception_and_secrets(): void
    {
        config(['app.debug' => true]);
        Log::spy();
        $this->mock(AccountStore::class)->shouldReceive('createPatient')->once()
            ->andThrow(new \RuntimeException('sensitive internal detail'));
        $this->postJson(self::URL, $this->data())->assertStatus(500)->assertExactJson([
            'success' => false, 'message' => 'تعذّر إتمام التسجيل.', 'error_code' => 'SERVER_ERROR', 'errors' => [],
        ]);
        Log::shouldHaveReceived('error')->once()->with('Patient registration failed', ['exception_type' => \RuntimeException::class]);
        $this->assertDatabaseCount('users', 0);
    }
}
