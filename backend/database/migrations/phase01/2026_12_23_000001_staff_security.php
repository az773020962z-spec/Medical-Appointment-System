<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection();
        $lab = app()->environment('testing') && (($db->getDriverName() === 'sqlite' && $db->getDatabaseName() === ':memory:')
            || ($db->getDriverName() === 'mysql' && getenv('MEDICAL_V1_LAB') === '1'
            && (int) $db->selectOne('SELECT @@port AS port', [], false)->port === 34177
            && in_array($db->selectOne('SELECT DATABASE() AS db', [], false)->db,
                ['medical_setup_test_cloud', 'medical_setup_test_local'], true)));
        if (! $lab) {
            throw new LogicException('PHASE-01 lab only.');
        }

        Schema::create('staff_factors', function (Blueprint $t) {
            $t->uuid('user_id')->primary();
            $t->text('secret')->nullable();
            $t->bigInteger('last_step')->default(-1);
            $t->unsignedInteger('generation')->default(0);
            $t->uuid('invited_by')->nullable();
            $t->char('invitation_hash', 64)->nullable();
            $t->bigInteger('invite_until')->nullable();
        });
        Schema::create('staff_device_trust', function (Blueprint $t) {
            $t->char('device_hash', 64)->primary();
            $t->uuid('user_id')->index();
            $t->unsignedInteger('generation');
            $t->string('pin_hash');
            $t->unsignedSmallInteger('failures')->default(0);
            $t->bigInteger('verified_at');
            $t->bigInteger('revoked_at')->nullable();
        });
    }

    public function down(): void
    {
        throw new LogicException('Discard the isolated lab instead.');
    }
};
