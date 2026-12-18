<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

// Read metadata only. Usage: php deployment/scripts/inspect-schema.php --env=local
$role = null;
foreach ($argv as $arg) {
    if (in_array($arg, ['--env=local', '--env=cloud'], true)) {
        $role = substr($arg, 6);
    }
}
if ($role === null) {
    fwrite(STDERR, "Choose --env=local or --env=cloud.\n");
    exit(1);
}
require __DIR__.'/../../backend/vendor/autoload.php';
try {
    $app = require __DIR__.'/../../backend/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    $db = DB::connection();
    if ($db->getDriverName() !== 'mysql' || $db->getDatabaseName() !== 'medical_'.$role) {
        throw new RuntimeException('Unexpected connection.');
    }
    $schema = $db->getDatabaseName();
    $queries = [
        'objects' => 'SELECT TABLE_NAME, TABLE_TYPE, ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA=? ORDER BY TABLE_NAME',
        'columns' => 'SELECT TABLE_NAME, COLUMN_NAME, ORDINAL_POSITION, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, COLLATION_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? ORDER BY TABLE_NAME, ORDINAL_POSITION',
        'foreign_keys' => 'SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, ORDINAL_POSITION, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=? AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION',
        'constraints' => 'SELECT TABLE_NAME, CONSTRAINT_NAME, CONSTRAINT_TYPE FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=? ORDER BY TABLE_NAME, CONSTRAINT_NAME',
        'indexes' => 'SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART, INDEX_TYPE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=? ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX',
        'triggers' => 'SELECT TRIGGER_NAME, EVENT_MANIPULATION, EVENT_OBJECT_TABLE, ACTION_TIMING, ACTION_STATEMENT FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=? ORDER BY TRIGGER_NAME',
        'views' => 'SELECT TABLE_NAME, VIEW_DEFINITION, CHECK_OPTION, IS_UPDATABLE FROM information_schema.VIEWS WHERE TABLE_SCHEMA=? ORDER BY TABLE_NAME',
    ];
    $result = ['profile' => $role, 'version' => $db->selectOne('SELECT VERSION() AS version')->version];
    foreach ($queries as $key => $sql) {
        $result[$key] = $db->select($sql, [$schema]);
    }
    $visiblePrivileges = [];
    foreach ($db->select('SHOW GRANTS') as $grantRow) {
        foreach ((array) $grantRow as $grant) {
            if (preg_match('/^GRANT (.+?) ON (.+?) TO /', $grant, $match)
                && in_array(str_replace([chr(96), chr(92)], '', $match[2]), ['*.*', $schema.'.*'], true)) {
                $visiblePrivileges[] = $match[1];
            }
        }
    }
    // Only privilege names are returned, never accounts or credential hashes.
    $result['schema_privileges'] = $visiblePrivileges;
    $result['migrations'] = $db->table('migrations')->orderBy('migration')->pluck('migration')->all();
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    // Do not print connection settings, SQL bindings or exception messages.
    fwrite(STDERR, 'Metadata inspection failed ('.get_class($error).").\n");
    exit(1);
}
