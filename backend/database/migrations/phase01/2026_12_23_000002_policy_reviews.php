<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // طلب المراجعة مستقل عن الإصدار النافذ، ويشير إليه بعد النشر.
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                CREATE TABLE policy_reviews (
                    id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
                    policy_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                    author_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                    scope_type VARCHAR(20) NOT NULL,
                    scope_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
                    amount INT UNSIGNED NOT NULL,
                    is_locked BOOLEAN NOT NULL,
                    effective_from DATETIME NOT NULL,
                    effective_to DATETIME NULL,
                    published_version_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
                    submitted_at DATETIME NOT NULL,
                    INDEX ix_policy_reviews_policy (policy_id),
                    INDEX ix_policy_reviews_author (author_id),
                    UNIQUE KEY uq_policy_reviews_version (published_version_id),
                    CONSTRAINT fk_policy_reviews_policy FOREIGN KEY (policy_id) REFERENCES policies (id),
                    CONSTRAINT fk_policy_reviews_author FOREIGN KEY (author_id) REFERENCES users (id),
                    CONSTRAINT fk_policy_reviews_version FOREIGN KEY (published_version_id) REFERENCES policy_versions (id),
                    CONSTRAINT ck_policy_reviews_period CHECK (effective_to IS NULL OR effective_to > effective_from),
                    CONSTRAINT ck_policy_reviews_scope CHECK (
                        (scope_type = 'SYSTEM' AND scope_id IS NULL) OR
                        (scope_type IN ('CENTER','DEPARTMENT','DOCTOR','SHIFT') AND scope_id IS NOT NULL)
                    )
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                SQL);
            return;
        }

        if (! app()->environment('testing') || DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new LogicException('Unsupported database for policy reviews.');
        }

        Schema::create('policy_reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('policy_id')->constrained('policies');
            $table->foreignUuid('author_id')->constrained('users');
            $table->string('scope_type', 20);
            $table->uuid('scope_id')->nullable();
            $table->unsignedInteger('amount');
            $table->boolean('is_locked');
            $table->dateTime('effective_from');
            $table->dateTime('effective_to')->nullable();
            $table->foreignUuid('published_version_id')->nullable()->unique()->constrained('policy_versions');
            $table->dateTime('submitted_at');
        });
    }

    public function down(): void
    {
        // لا تُسقط سجل المراجعة والموافقات عند التراجع البرمجي.
        if (DB::table('policy_reviews')->exists()) {
            throw new LogicException('Policy review history exists. Roll back the application or restore an approved backup.');
        }

        Schema::drop('policy_reviews');
    }
};
