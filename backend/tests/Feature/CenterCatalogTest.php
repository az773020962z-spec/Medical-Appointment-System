<?php

namespace Tests\Feature;

use App\Models\MedicalAccount;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CenterCatalogTest extends TestCase
{
    public function test_manager_manages_two_independent_lists_in_their_active_center(): void
    {
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32)), 'server.role' => 'LOCAL']);
        foreach ([
            'users (id TEXT PRIMARY KEY, is_active INTEGER)',
            'medical_centers (id TEXT PRIMARY KEY, is_active INTEGER)',
            'employees (user_id TEXT, employment_status TEXT, center_id TEXT)',
            'roles (id TEXT PRIMARY KEY, name TEXT)',
            'user_roles (role_id TEXT, user_id TEXT)',
            'departments (id TEXT PRIMARY KEY, center_id TEXT, name TEXT, is_active INTEGER DEFAULT 1, UNIQUE(center_id,name))',
            'rooms (id TEXT PRIMARY KEY, center_id TEXT, room_number TEXT DEFAULT (hex(randomblob(8))), name TEXT, is_active INTEGER DEFAULT 1, UNIQUE(center_id,room_number))',
            'audit_logs (id TEXT PRIMARY KEY, user_id TEXT, source_server TEXT, action TEXT, entity_type TEXT, entity_id TEXT, new_values TEXT)',
        ] as $definition) {
            DB::statement('CREATE TABLE '.$definition);
        }
        DB::table('users')->insert(['id' => 'u', 'is_active' => true]);
        DB::table('medical_centers')->insert(['id' => 'one', 'is_active' => true]);
        DB::table('employees')->insert(['user_id' => 'u', 'employment_status' => 'ACTIVE', 'center_id' => 'one']);
        DB::table('rooms')->insert(['id' => 'external', 'center_id' => 'two', 'room_number' => '101', 'name' => 'External room']);
        $url = '/staff/center-catalog';
        $this->get($url)->assertForbidden();
        $this->actingAs(MedicalAccount::findOrFail('u'), 'staff');
        $this->post($url.'/rooms', ['room_number' => '101'])->assertForbidden();
        DB::table('roles')->insert(['id' => 'manager', 'name' => 'center_admin']);
        DB::table('user_roles')->insert(['role_id' => 'manager', 'user_id' => 'u']);
        $this->get($url)->assertOk()->assertSee('لا توجد أقسام مسجلة.')->assertDontSee('External room');
        $this->get($url)->assertDontSee('name="room_number"', false);
        $this->post($url.'/rooms', ['room_number' => '101', 'center_id' => 'two'])->assertRedirect($url);
        $this->post($url.'/departments', ['name' => 'Outpatient', 'center_id' => 'two'])->assertRedirect($url);
        $allocated = DB::table('rooms')->where('center_id', 'one')->value('room_number');
        $this->assertNotEmpty($allocated);
        $this->assertNotSame('101', $allocated);
        $this->assertDatabaseHas('departments', ['center_id' => 'one', 'name' => 'Outpatient']);
        $this->get($url)->assertOk()->assertSee('Outpatient')->assertSee($allocated)->assertDontSee('External room');
        $this->post($url.'/rooms', ['room_name' => str_repeat('a', 101)])->assertSessionHasErrors('room_name');
        $this->post($url.'/departments', ['name' => 'Outpatient'])->assertSessionHasErrors('name');
        $this->assertDatabaseCount('audit_logs', 2);
        DB::table('medical_centers')->update(['is_active' => false]);
        $this->post($url.'/departments', ['name' => 'Closed'])->assertForbidden();
    }
}
