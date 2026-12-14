<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TABLES = [
        'appointments', 'appointment_changes', 'attendance_records', 'audit_logs', 'call_attempts',
        'capacity_allocations', 'capacity_ownership', 'capacity_pools', 'cash_drawers', 'cash_sessions',
        'collection_accounts', 'credit_allocations', 'daily_capacities', 'departments', 'device_tokens',
        'doctors', 'doctor_services', 'employees', 'financial_entries', 'financial_obligations',
        'financial_review_schedules', 'medical_centers', 'notifications', 'ownership_transfers',
        'patients', 'patient_accounts', 'patient_credits', 'payments', 'payment_methods',
        'payment_receipts', 'permissions', 'policies', 'policy_versions', 'queues', 'queue_entries',
        'reference_values', 'refunds', 'roles', 'rooms', 'schedule_exceptions', 'schedule_templates',
        'services', 'service_prices', 'shifts', 'shift_breaks', 'specialties', 'sync_conflicts',
        'sync_events', 'users', 'visits', 'visit_events',
    ];

    private const CODES = [
        'patients' => ['patient_number', 'P-', 24],
        'appointments' => ['booking_code', 'B-', 24],
        'cash_drawers' => ['drawer_code', 'D-', 18],
    ];

    // Each counter belongs to the same scope as its target unique key.
    private const COUNTERS = [
        'rooms' => ['room_number', 'center_id'],
        'queue_entries' => ['ticket_number', 'queue_id'],
        'call_attempts' => ['attempt_number', 'queue_entry_id'],
        'payment_receipts' => ['attempt_number', 'payment_id'],
        'policy_versions' => ['version_number', 'policy_id'],
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN id SET DEFAULT (UUID())");
        }
        foreach (self::CODES as $table => [$column, $prefix, $length]) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} SET DEFAULT (CONCAT('{$prefix}', LEFT(SHA2(UUID(), 256), {$length})))");
        }
        DB::statement('CREATE TABLE IF NOT EXISTS record_number_counters (
            kind VARCHAR(32) NOT NULL, scope_key VARCHAR(128) NOT NULL, last_value BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (kind, scope_key)
        ) ENGINE=InnoDB');
        foreach (self::COUNTERS as $table => [$column, $scope]) {
            $key = "NEW.{$scope}";
            $where = "{$scope} = NEW.{$scope}";
            if ($table === 'policy_versions') {
                $key = "CONCAT(NEW.policy_id, '/', NEW.scope_type, '/', COALESCE(NEW.scope_id, ''))";
                $where .= ' AND scope_type = NEW.scope_type AND scope_id <=> NEW.scope_id';
            }
            $string = in_array($table, ['rooms', 'queue_entries'], true);
            $empty = $string ? "''" : '0';
            $numeric = $string ? " AND {$column} REGEXP '^[1-9][0-9]{0,8}$'" : '';
            $auto = "NEW.{$column} IS NULL OR NEW.{$column} = {$empty}";
            $existing = $string ? "NEW.{$column} REGEXP '^[1-9][0-9]{0,8}$'" : "NEW.{$column} > 0";
            $trigger = "trg_{$table}_record_number";
            // Omission supplies a sentinel which the BEFORE trigger replaces before constraints are checked.
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} SET DEFAULT {$empty}");
            if (DB::table('information_schema.TRIGGERS')->whereRaw('TRIGGER_SCHEMA = DATABASE()')->where('TRIGGER_NAME', $trigger)->exists()) {
                continue;
            }
            DB::unprepared("CREATE TRIGGER {$trigger} BEFORE INSERT ON {$table} FOR EACH ROW
                BEGIN
                    DECLARE n BIGINT UNSIGNED;
                    IF {$auto} OR {$existing} THEN
                        INSERT INTO record_number_counters(kind, scope_key, last_value)
                        VALUES ('{$table}', {$key}, 0) ON DUPLICATE KEY UPDATE last_value = last_value;
                        SELECT last_value INTO n FROM record_number_counters
                        WHERE kind = '{$table}' AND scope_key = {$key} FOR UPDATE;
                        IF {$auto} THEN
                            IF n = 0 THEN
                                SELECT COALESCE(MAX(CAST({$column} AS UNSIGNED)), 0) INTO n FROM {$table} WHERE {$where}{$numeric};
                            END IF;
                            SET n = n + 1;
                            SET NEW.{$column} = n;
                        ELSE
                            IF n = 0 THEN
                                SELECT COALESCE(MAX(CAST({$column} AS UNSIGNED)), 0) INTO n FROM {$table} WHERE {$where}{$numeric};
                            END IF;
                            SET n = GREATEST(n, CAST(NEW.{$column} AS UNSIGNED));
                        END IF;
                        UPDATE record_number_counters SET last_value = n WHERE kind = '{$table}' AND scope_key = {$key};
                    END IF;
                END");
        }
    }

    public function down(): void
    {
        foreach (self::COUNTERS as $table => [$column]) {
            DB::unprepared("DROP TRIGGER IF EXISTS trg_{$table}_record_number");
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} DROP DEFAULT");
        }
        DB::statement('DROP TABLE IF EXISTS record_number_counters');
        foreach (self::CODES as $table => [$column]) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} DROP DEFAULT");
        }
        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN id DROP DEFAULT");
        }
    }
};
