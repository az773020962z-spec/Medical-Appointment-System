<?php

namespace Tests\Feature;

use App\Modules\Authentication\Infrastructure\AccountStore;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class CreateDevPatientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['server.role' => 'CLOUD', 'server.allow_dev_patient' => true]);
        DB::statement('CREATE TABLE users (id TEXT PRIMARY KEY, full_name TEXT, phone TEXT UNIQUE,
            password TEXT, account_type TEXT, is_active INTEGER)');
    }

    public function test_requires_explicit_opt_in_cloud_interactive_and_isolated_target(): void
    {
        config(['server.allow_dev_patient' => false]);
        $this->artisan('dev:create-patient')->assertFailed();
        config(['server.allow_dev_patient' => true, 'server.role' => 'LOCAL']);
        $this->artisan('dev:create-patient')->assertFailed();
        config(['server.role' => 'CLOUD']);
        $this->artisan('dev:create-patient', ['--no-interaction' => true])->assertFailed();
        $this->app['env'] = 'production';
        $this->artisan('dev:create-patient')->assertFailed();
        $this->app['env'] = 'cloud';
        $this->artisan('dev:create-patient')->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_rejects_unsafe_mysql_targets_before_connecting(): void
    {
        $this->app['env'] = 'cloud';
        $safe = ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => '3306', 'database' => 'medical_cloud'];
        DB::shouldReceive('getDefaultConnection')->andReturn('mysql');
        DB::shouldReceive('connection')->never();
        foreach ([
            ['host' => 'remote.invalid'], ['port' => 34177], ['database' => 'medical_local'],
            ['url' => 'mysql://invalid'], ['unix_socket' => 'socket'], ['write' => []],
            ['read' => []], ['prefix' => 'other_'], ['driver' => 'sqlite'],
        ] as $invalid) {
            config(['database.connections.mysql' => $invalid + $safe]);
            $this->assertFalse(app(AccountStore::class)->allowsDevelopmentFixture());
        }
        $this->app['env'] = 'testing';
        config(['database.connections.mysql' => $safe]);
        $this->assertFalse(app(AccountStore::class)->allowsDevelopmentFixture());
    }

    public function test_checks_live_writer_schema_port_and_role(): void
    {
        $this->app['env'] = 'cloud';
        config(['database.connections.mysql' => [
            'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306, 'database' => 'medical_cloud',
        ]]);
        $writer = \Mockery::mock(Connection::class);
        DB::shouldReceive('getDefaultConnection')->andReturn('mysql');
        DB::shouldReceive('connection')->andReturn($writer);
        $writer->shouldReceive('setReconnector')->times(4);
        foreach ([
            ['medical_local', 3306, 'CLOUD', false], ['medical_cloud', 34177, 'CLOUD', false],
            ['medical_cloud', 3306, 'LOCAL', false], ['medical_cloud', 3306, 'CLOUD', true],
        ] as [$database, $port, $role, $allowed]) {
            $writer->shouldReceive('selectOne')->once()->with(\Mockery::type('string'), [], false)
                ->andReturn((object) ['db_name' => $database, 'db_port' => $port, 'db_role' => $role]);
            $this->assertSame($allowed, app(AccountStore::class)->allowsDevelopmentFixture());
        }
    }

    public function test_does_not_replace_staff_or_reactivate_an_existing_patient(): void
    {
        $secret = Str::random(24);
        foreach ([['STAFF', 1], ['PATIENT', 0]] as [$type, $active]) {
            DB::table('users')->updateOrInsert(['phone' => '+12025550123'], [
                'id' => (string) Str::uuid(), 'account_type' => $type,
                'full_name' => 'Fixture', 'is_active' => $active, 'password' => Hash::make(Str::random(24)),
            ]);
            $before = DB::table('users')->sole();
            $this->artisan('dev:create-patient')
                ->expectsQuestion('Local test password', $secret)
                ->expectsQuestion('Confirm password', $secret)
                ->expectsOutputToContain('Account conflict')->assertFailed();
            $this->assertEquals($before, DB::table('users')->sole());
        }
    }

    public function test_creates_only_one_login_and_never_resets_a_password(): void
    {
        $password = Str::random(24);
        $this->artisan('dev:create-patient')
            ->expectsQuestion('Local test password', $password)
            ->expectsQuestion('Confirm password', $password)
            ->doesntExpectOutputToContain($password)->assertSuccessful();
        $user = DB::table('users')->sole();
        $this->assertTrue(Str::isUuid($user->id));
        $this->assertSame('PATIENT', $user->account_type);
        $this->assertSame(1, $user->is_active);
        $this->assertTrue(Hash::check($password, $user->password));

        $other = Str::random(24);
        $this->artisan('dev:create-patient')
            ->expectsQuestion('Local test password', $other)
            ->expectsQuestion('Confirm password', $other)
            ->expectsOutputToContain('Account conflict')->assertFailed();
        $this->assertEquals($user, DB::table('users')->sole());
    }

    public function test_synthetic_account_works_with_the_existing_session_contract(): void
    {
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        (require database_path('migrations/2026_12_15_000001_create_personal_access_tokens_table.php'))->up();
        $password = Str::random(24);
        $this->artisan('dev:create-patient')
            ->expectsQuestion('Local test password', $password)
            ->expectsQuestion('Confirm password', $password)->assertSuccessful();
        $token = $this->postJson('/api/v1/auth/login', [
            'phone' => '+12025550123', 'password' => $password,
        ])->assertOk()->json('data.access_token');
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()
            ->assertJsonPath('data.user.id', DB::table('users')->value('id'));
        Auth::forgetGuards();
        $this->postJson('/api/v1/auth/logout')->assertOk();
        Auth::forgetGuards();
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_rejects_invalid_or_mismatched_secrets(): void
    {
        foreach ([['short', 'short'], [Str::random(24), Str::random(24)], [str_repeat('س', 37), str_repeat('س', 37)]] as [$a, $b]) {
            $this->artisan('dev:create-patient')
                ->expectsQuestion('Local test password', $a)
                ->expectsQuestion('Confirm password', $b)->assertFailed();
        }
        $this->assertDatabaseCount('users', 0);
    }
}
