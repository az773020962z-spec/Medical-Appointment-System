<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // لا تستنتج ملكية الصفوف السابقة من قاعدة البيانات التي تحتوي عليها.
        DB::statement("ALTER TABLE patients ADD owner_role VARCHAR(5) CHARACTER SET ascii COLLATE ascii_bin NULL,
            ADD CONSTRAINT ck_patients_owner_role CHECK (owner_role IN ('LOCAL','CLOUD'))");
        DB::statement(<<<'SQL'
            CREATE TABLE beneficiary_link_requests (
                id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
                user_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                center_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                patient_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
                relationship VARCHAR(30) NOT NULL,
                status VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'PENDING',
                review_reference VARCHAR(100) NULL,
                reviewed_by CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
                reviewed_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX ix_beneficiary_requests_queue (center_id,status,created_at),
                FOREIGN KEY (user_id) REFERENCES users(id),
                FOREIGN KEY (center_id) REFERENCES medical_centers(id),
                FOREIGN KEY (patient_id) REFERENCES patients(id),
                FOREIGN KEY (reviewed_by) REFERENCES users(id),
                CONSTRAINT ck_beneficiary_request_review CHECK (
                    (status = 'PENDING' AND reviewed_by IS NULL AND reviewed_at IS NULL AND review_reference IS NULL)
                    OR (status IN ('ACTIVE','REJECTED') AND reviewed_by IS NOT NULL AND reviewed_by <> user_id
                        AND reviewed_at IS NOT NULL AND review_reference IS NOT NULL
                        AND (status = 'REJECTED' OR patient_id IS NOT NULL))
                )
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        if (DB::table('beneficiary_link_requests')->exists() || DB::table('patients')->whereNotNull('owner_role')->exists()) {
            throw new LogicException('Preserve beneficiary review history and established ownership.');
        }

        DB::statement('DROP TABLE beneficiary_link_requests');
        DB::statement('ALTER TABLE patients DROP CONSTRAINT ck_patients_owner_role, DROP COLUMN owner_role');
    }
};
