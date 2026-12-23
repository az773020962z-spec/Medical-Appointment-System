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

        Schema::create('policy_reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('policy_id')->index();
            $table->uuid('author_id');
            $table->string('scope_type', 20);
            $table->uuid('scope_id')->nullable();
            $table->unsignedInteger('amount');
            $table->boolean('is_locked');
            $table->dateTime('effective_from');
            $table->dateTime('effective_to')->nullable();
            $table->uuid('published_version_id')->nullable()->unique();
            $table->dateTime('submitted_at');
        });
    }

    public function down(): void
    {
        throw new LogicException('Discard the isolated lab instead.');
    }
};
