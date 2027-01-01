<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // يبقى السعر الخاص ومراجع الحجوزات السابقة دون تغيير.
        DB::statement(<<<'SQL'
CREATE TABLE service_default_prices (
 id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 service_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 price DECIMAL(12,2) NOT NULL CHECK (price >= 0),
 effective_from DATETIME NOT NULL,
 effective_to DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_default_start (service_id,effective_from),
 FOREIGN KEY (service_id) REFERENCES services(id),
 CHECK (effective_to IS NULL OR effective_to > effective_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        foreach (['INSERT', 'UPDATE'] as $operation) {
            $guard = $operation === 'UPDATE' ? "IF NEW.id <> OLD.id OR NEW.service_id <> OLD.service_id OR NEW.price <> OLD.price OR NEW.effective_from <> OLD.effective_from OR OLD.effective_to IS NOT NULL OR NEW.effective_to IS NULL OR NEW.effective_to < UTC_TIMESTAMP() THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Immutable default price'; END IF;" : '';
            $exclude = $operation === 'UPDATE' ? 'AND id <> OLD.id' : '';
            DB::unprepared("CREATE TRIGGER default_price_{$operation} BEFORE {$operation} ON service_default_prices FOR EACH ROW BEGIN
                {$guard}
                IF EXISTS (SELECT 1 FROM service_default_prices WHERE service_id=NEW.service_id {$exclude}
                AND (NEW.effective_to IS NULL OR effective_from < NEW.effective_to)
                AND (effective_to IS NULL OR effective_to > NEW.effective_from))
                THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Overlapping default prices'; END IF;
            END");
        }
    }

    public function down(): void
    {
        if (DB::table('service_default_prices')->exists()) {
            throw new LogicException('Preserve price history.');
        }
        DB::statement('DROP TABLE service_default_prices');
    }
};
