<?php

namespace Tests\Feature;

use App\Application\StaffSecurity;
use App\Models\MedicalAccount;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class StaffSecurityTest extends TestCase
{
    private StaffSecurity $security;
    private string $secret;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32)), 'server.role' => 'CLOUD']);
        $this->freezeTime();
        foreach ([
            'users (id TEXT PRIMARY KEY, password TEXT, account_type TEXT, is_active INTEGER)',
            'employees (id TEXT PRIMARY KEY, user_id TEXT, center_id TEXT, employment_status TEXT)',
            'medical_centers (id TEXT PRIMARY KEY, is_active INTEGER)',
            'user_roles (user_id TEXT, role_id TEXT)', 'roles (id TEXT, name TEXT)',
            'permissions (id TEXT, name TEXT)', 'role_permissions (role_id TEXT, permission_id TEXT)',
            'audit_logs (id TEXT, action TEXT, entity_type TEXT, entity_id TEXT, source_server TEXT, user_id TEXT, new_values TEXT)',
        ] as $table) {
            DB::statement('CREATE TABLE '.$table);
        }
        (require database_path('migrations/phase01/2026_12_23_000001_staff_security.php'))->up();
        DB::table('medical_centers')->insert(['id' => 'center', 'is_active' => 1]);
        foreach (['actor', 'target'] as $id) {
            DB::table('users')->insert(['id' => $id, 'account_type' => 'STAFF', 'is_active' => 1,
                'password' => Hash::make('Demo-password-only')]);
            DB::table('employees')->insert(['id' => $id, 'user_id' => $id, 'center_id' => 'center', 'employment_status' => 'ACTIVE']);
        }
        DB::table('roles')->insert(['id' => 'a', 'name' => 'manager']);
        foreach (['actor', 'target'] as $id) {
            DB::table('user_roles')->insert(['user_id' => $id, 'role_id' => 'a']);
        }
        foreach (['staff.factors.invite', 'staff.manage', 'roles.manage'] as $name) {
            DB::table('permissions')->insert(['id' => $name, 'name' => $name]);
            DB::table('role_permissions')->insert(['role_id' => 'a', 'permission_id' => $name]);
        }
        $this->security = app(StaffSecurity::class);
        $invite = $this->security->invite('actor', 'target');
        $pending = $this->security->begin('target', 'Demo-password-only', $invite, '');
        $this->secret = Crypt::decryptString($pending['secret']);
        $this->security->confirm('target', $pending, $this->code());
        $this->travel(31)->seconds();
    }

    public function test_bootstrap_requires_existing_central_authority_and_audits_only_once(): void
    {
        DB::table('staff_factors')->delete();
        try {
            $this->security->prepareFirstFactor('actor', 'Demo-password-only');
            $this->fail('Bootstrap must be disabled by default.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        config(['server.allow_first_staff_factor' => true]);
        try {
            $this->security->prepareFirstFactor('actor', 'Demo-password-only');
            $this->fail('Existing invite permission alone must not qualify.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        DB::table('roles')->where('id', 'a')->update(['name' => 'central_admin']);
        config(['server.role' => 'LOCAL']);
        try {
            $this->security->prepareFirstFactor('actor', 'Demo-password-only');
            $this->fail('LOCAL must not enroll a factor.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        config(['server.role' => 'CLOUD']);
        $this->travel(61)->seconds();
        $encrypted = $this->security->prepareFirstFactor('actor', 'Demo-password-only');
        $secret = Crypt::decryptString($encrypted);
        $code = app(Google2FA::class)->oathTotp($secret, intdiv(now()->timestamp, 30));
        try {
            $this->security->bootstrapFirstFactor('actor', 'Demo-password-only', $encrypted, 'invalid');
            $this->fail('Invalid OTP must not enroll a factor.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
            $this->assertDatabaseCount('staff_factors', 0);
        }
        $this->security->bootstrapFirstFactor('actor', 'Demo-password-only', $encrypted, $code);
        $this->assertDatabaseHas('staff_factors', ['user_id' => 'actor', 'secret' => $encrypted]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.factor.bootstrapped',
            'user_id' => 'actor', 'new_values' => '[]']);
        $this->assertDatabaseCount('users', 2);
        DB::table('staff_factors')->delete();
        $this->expectException(HttpException::class);
        $this->security->prepareFirstFactor('target', 'Demo-password-only');
    }

    public function test_bootstrap_command_refuses_noninteractive_use(): void
    {
        $this->artisan('staff:bootstrap-first-factor', [
            'account' => '00000000-0000-4000-8000-000000000001', '--no-interaction' => true,
        ])->assertExitCode(1);
    }

    private function code(): string
    {
        return app(Google2FA::class)->oathTotp($this->secret, intdiv(now()->timestamp, 30));
    }

    private function trust(): string
    {
        return $this->security->verify('target', $this->code(), '012345', 'Demo-password-only');
    }

    public function test_totp_is_required_once_per_sensitive_request(): void
    {
        $this->actingAs(MedicalAccount::findOrFail('target'), 'staff');
        $this->get('/staff/security')->assertOk();
        $this->post('/staff/employees')->assertForbidden();
        $this->patch('/staff/employees/actor/role', ['role' => 'staff'])->assertForbidden();
        $code = $this->code();
        $this->post('/staff/employees', ['otp' => $code])->assertSessionHasErrors('username');
        $this->post('/staff/employees', ['otp' => $code])->assertForbidden();
        $this->assertDatabaseCount('staff_factors', 1);
        $this->assertNotSame($this->secret, DB::table('staff_factors')->value('secret'));
        $this->assertSame(['[]'], DB::table('audit_logs')->distinct()->pluck('new_values')->all());
    }

    public function test_unknown_device_and_five_failures_revoke_trust(): void
    {
        $key = $this->trust();
        $this->assertNull($this->security->unlock(str_repeat('a', 64), '012345'));
        $this->assertNull($this->security->unlock($key, '111111'));
        $this->assertSame('target', $this->security->unlock($key, '012345')->id);
        for ($i = 1; $i <= 5; $i++) {
            $this->assertNull($this->security->unlock($key, '111111'));
            $this->assertSame($i < 5, $this->security->valid($key, 'target'));
        }
        $this->assertNull($this->security->unlock($key, '012345'));
    }

    public function test_local_snapshot_cannot_extend_grant_or_authorize_administration(): void
    {
        $key = $this->trust();
        config(['server.role' => 'LOCAL']);
        $this->get('/staff/login')->assertOk()->assertDontSee('id="loginForm"', false)
            ->assertDontSee('staff-login.js')->assertSee('جهاز موثوق');
        $this->post('/staff/login', [])->assertForbidden();
        $this->withCookie('staff_device', $key)->post('/staff/pin', ['pin' => '012345'])->assertRedirect(route('staff.home'));
        $this->get('/staff/home')->assertOk()->assertSee('جلسة موظف مقيدة');
        $this->get('/staff/employees')->assertForbidden();
        $this->post('/staff/employees')->assertForbidden();
        $this->post('/staff/security/trust')->assertForbidden();
        $this->get('/staff/technical/errors')->assertForbidden();
        $this->travel(86399)->seconds();
        $this->assertNotNull($this->security->unlock($key, '012345'));
        $this->travel(1)->seconds();
        $this->get('/staff/home')->assertForbidden();
        $this->assertNull($this->security->unlock($key, '012345'));
    }

    public function test_local_trust_rechecks_owner_active_account_and_factor_generation(): void
    {
        $key = $this->trust();
        config(['server.role' => 'LOCAL']);
        $this->assertTrue($this->security->valid($key, 'target'));
        $this->assertFalse($this->security->valid($key, 'actor'));

        DB::table('users')->where('id', 'target')->update(['is_active' => false]);
        $this->assertFalse($this->security->valid($key, 'target'));
        $this->assertNull($this->security->unlock($key, '012345'));

        DB::table('users')->where('id', 'target')->update(['is_active' => true]);
        DB::table('staff_factors')->where('user_id', 'target')->increment('generation');
        $this->assertFalse($this->security->valid($key, 'target'));
        $this->assertNull($this->security->unlock($key, '012345'));
        $this->assertSame(0, (int) DB::table('staff_device_trust')->value('failures'));
    }

    public function test_independent_recovery_invalidates_trust_and_old_invitations(): void
    {
        $key = $this->trust();
        $first = $this->security->invite('actor', 'target');
        $this->security->invite('actor', 'target');
        $this->assertFalse($this->security->valid($key, 'target'));
        $this->expectException(HttpException::class);
        $this->security->begin('target', 'Demo-password-only', $first, '');
    }

    public function test_request_limit_and_direct_pin_bypass_are_denied(): void
    {
        $this->post('/staff/pin', ['pin' => '012345'])->assertSessionHasErrors('username');
        $this->actingAs(MedicalAccount::findOrFail('target'), 'staff');
        $wrong = str_pad((string) (((int) $this->code() + 1) % 1000000), 6, '0', STR_PAD_LEFT);
        for ($i = 0; $i < 3; $i++) {
            $this->post('/staff/employees', ['otp' => $wrong])->assertForbidden();
        }
        $this->post('/staff/employees', ['otp' => $this->code()])->assertStatus(429);
        $this->assertDatabaseCount('staff_device_trust', 0);
    }

    public function test_invitation_is_spent_when_setup_begins_and_is_scoped_to_center(): void
    {
        DB::table('medical_centers')->insert(['id' => 'second', 'is_active' => 1]);
        DB::table('employees')->where('user_id', 'actor')->update(['center_id' => 'second']);
        try {
            $this->security->invite('actor', 'target');
            $this->fail('Cross-center recovery allowed');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        DB::table('employees')->where('user_id', 'actor')->update(['center_id' => 'center']);
        $invite = $this->security->invite('actor', 'target');
        $this->security->begin('target', 'Demo-password-only', $invite, '');
        $this->assertNull(DB::table('staff_factors')->value('invitation_hash'));
        $this->expectException(HttpException::class);
        $this->security->begin('target', 'Demo-password-only', $invite, '');
    }

    public function test_self_invitation_is_denied(): void
    {
        $this->expectException(HttpException::class);
        $this->security->invite('target', 'target');
    }
}
