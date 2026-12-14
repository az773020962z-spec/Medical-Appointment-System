<?php

namespace Tests\Feature;

use App\Foundation\ServerHealth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SyncTransactionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->detectEnvironment(fn () => 'local');
        config(['app.debug' => true, 'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null, 'session.driver' => 'array']);
        DB::statement('CREATE TABLE audit_logs (id TEXT PRIMARY KEY, action TEXT, entity_type TEXT,
            entity_id TEXT, source_server TEXT, new_values TEXT)');
        DB::statement('CREATE TABLE sync_events (id TEXT PRIMARY KEY, source_server TEXT, entity_type TEXT,
            entity_id TEXT, entity_version INTEGER, event_type TEXT, payload TEXT, sync_status TEXT)');
        $this->mock(ServerHealth::class)->shouldReceive('inspect')->once()
            ->andReturn(['status' => 'ok', 'server' => ['role' => 'LOCAL']]);
    }

    public function test_staff_check_records_its_event_with_the_same_request_id(): void
    {
        $response = $this->withSession(['_token' => 'synthetic-token'])->post('/staff/connection', ['_token' => 'synthetic-token'])->assertRedirect(route('foundation'));
        $id = $response->headers->get('X-Request-ID');
        $response->assertSessionHas('checked', $id);
        $this->assertDatabaseHas('audit_logs', ['entity_id' => $id, 'source_server' => 'LOCAL']);
        $this->assertDatabaseHas('sync_events', ['entity_id' => $id, 'sync_status' => 'PENDING']);
    }

    public function test_rejected_event_also_rolls_back_the_audit_record(): void
    {
        DB::statement("CREATE TRIGGER reject_probe BEFORE INSERT ON sync_events
            BEGIN SELECT RAISE(ABORT, 'synthetic event failure'); END");
        $this->withSession(['_token' => 'synthetic-token'])->post('/staff/connection', ['_token' => 'synthetic-token'])->assertSessionHasErrors('connection');
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('sync_events', 0);
    }
}
