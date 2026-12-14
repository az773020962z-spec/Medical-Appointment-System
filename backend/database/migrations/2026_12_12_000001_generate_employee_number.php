<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE employees ALTER COLUMN employee_number SET DEFAULT (CONCAT('EMP-', UPPER(LEFT(SHA2(UUID(), 256), 20))))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE employees ALTER COLUMN employee_number DROP DEFAULT');
    }
};
