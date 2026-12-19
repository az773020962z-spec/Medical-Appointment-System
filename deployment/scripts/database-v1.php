<?php

// CLI only. The default path never imports SQL or invokes migrations.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
function checkV1(bool $ok, string $message): void
{
    if (!$ok) {
        throw new DomainException($message);
    }
}

function definitionsV1(PDO $pdo, string $schema): array
{
    $result = [];
    foreach (['TABLE', 'VIEW', 'TRIGGER'] as $kind) {
        $prefix = $kind === 'TRIGGER' ? 'TRIGGER' : 'TABLE';
        $filter = $kind === 'TABLE' ? " AND TABLE_TYPE='BASE TABLE'" : '';
        $names = $pdo->query("SELECT {$prefix}_NAME FROM information_schema.{$kind}S WHERE {$prefix}_SCHEMA=DATABASE()".$filter)->fetchAll(PDO::FETCH_COLUMN);
        foreach ($names as $name) {
            checkV1((bool)preg_match('/^\w+$/D', $name), 'Unexpected identifier');
            $row = $pdo->query("SHOW CREATE $kind `$name`")->fetch(PDO::FETCH_NUM);
            $ddl = $row[$kind === 'TRIGGER' ? 2 : 1];
            checkV1(is_string($ddl) && $ddl !== '', 'Definition unavailable');
            $ddl = str_replace(["\r\n", "`$schema`."], ["\n", ''], $ddl);
            $ddl = preg_replace('/^CREATE (ALGORITHM=\w+ )?DEFINER=`[^`]+`@`[^`]+` /', 'CREATE $1', $ddl);
            $ddl = preg_replace('/ ENGINE=InnoDB AUTO_INCREMENT=\d+ /', ' ENGINE=InnoDB ', $ddl);
            $result["$kind.$name"] = hash('sha256', $ddl);
        }
    }
    ksort($result);
    return $result;
}

function verifyV1(PDO $pdo, string $schema, array $manifest): void
{
    $actual = definitionsV1($pdo, $schema);
    $expected = $manifest['definitions'];
    $diff = array_keys(array_diff_assoc($actual, $expected) + array_diff_assoc($expected, $actual));
    checkV1(!$diff, 'Schema mismatch or invisible objects: '.implode(', ', $diff));
    $rows = $pdo->query('SELECT migration FROM migrations ORDER BY migration')->fetchAll(PDO::FETCH_COLUMN);
    $wanted = array_map(fn ($f) => basename($f, '.php'), array_keys($manifest['migrations']));
    checkV1($wanted === $rows, 'Ledger mismatch. Review missing: '.implode(', ', array_diff($wanted, $rows)).'. Check duplicates or extra entries. No adoption.');
    echo "V1 verified: ".count($actual)." definitions, ".count($rows)." migrations.\n";
}
// CLI entry
try {
    $root = dirname(__DIR__, 2);
    $role = $argv[1] ?? '';
    $action = $argv[2] ?? 'audit';
    checkV1(in_array($role, ['local', 'cloud'], true) && in_array($action, ['audit', 'setup'], true) && $argc <= 3, 'Usage: php database-v1.php local|cloud [audit|setup]');
    $manifest = json_decode(file_get_contents("$root/database/schema/baseline-v1.json"), true, flags: JSON_THROW_ON_ERROR);
    $read = fn ($file) => str_replace("\r\n", "\n", file_get_contents($file));
    $sql = $read("$root/database/medical_appointment_system_v1_corrected.sql");
    checkV1(hash('sha256', $sql) === $manifest['sha256_lf'], 'Baseline changed');
    foreach (['Local', 'Cloud'] as $dir) {
        $name = 'medical_'.strtolower($dir);
        $copy = $read("$root/database/schema/$dir/{$name}_schema_v1.sql");
        checkV1(str_replace("`$name`", '`medical_appointment_system`', $copy) === $sql, 'SQL copy changed');
    }
    $files = [];
    foreach (glob("$root/backend/database/migrations/*.php") as $file) {
        $files[basename($file)] = hash('sha256', $read($file));
    }
    checkV1($files === $manifest['migrations'], 'Unreviewed migration set');
    require "$root/backend/vendor/autoload.php";
    $app = require "$root/backend/bootstrap/app.php";
    $lab = getenv('MEDICAL_V1_LAB') === '1';
    checkV1($lab || is_file("$root/backend/.env.$role"), 'Missing role environment');
    $app->loadEnvironmentFrom($lab ? '.env.testing' : ".env.$role");
    checkV1(!$app->configurationIsCached(), 'Cached configuration refused');
    $kernel = $app->make(Kernel::class);
    $kernel->bootstrap();
    $schema = ($lab ? 'medical_setup_test_' : 'medical_').$role;
    $port = $lab ? 34177 : 3306;
    $cfg = config('database.connections.mysql');
    checkV1(config('server.role') === strtoupper($role) && config('database.default') === 'mysql'
        && $cfg['database'] === $schema && (int)$cfg['port'] === $port && empty($cfg['url'])
        && empty($cfg['unix_socket']) && $cfg['host'] === '127.0.0.1'
        && config('cache.default') === 'file' && config('session.driver') === 'file'
        && config('queue.default') === 'database' && in_array(config('queue.connections.database.connection'), [null, 'mysql'], true),
        'Role, endpoint or storage mismatch');
    $db = DB::connection();
    $pdo = $db->getPdo();
    $db->setReconnector(function () { throw new DomainException('Lost connection'); });
    [$actual, $actualPort, $serverRole, $user] = $pdo->query('SELECT DATABASE(), @@port, @app_server, CURRENT_USER()')->fetch(PDO::FETCH_NUM);
    checkV1($actual === $schema && (int)$actualPort === $port && $serverRole === strtoupper($role), 'Wrong server');
    if ($action === 'setup') {
        checkV1(!str_starts_with($user, 'root@'), 'Use a dedicated schema account');
        $grants = $pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN);
        $scoped = false;
        foreach ($grants as $grant) {
            if (str_starts_with($grant, 'GRANT USAGE ON *.* ')) {
                continue;
            }
            $target = ' ON `'.str_replace('_', '\\_', $schema).'`.* TO ';
            checkV1(str_contains($grant, $target) && !str_contains($grant, 'WITH GRANT OPTION'), 'Require grants scoped only to the exact escaped schema');
            $scoped = $scoped || str_starts_with($grant, 'GRANT ALL PRIVILEGES ON ');
        }
        checkV1($scoped, 'Dedicated setup account needs full privileges on this schema only');
        checkV1($pdo->query('SELECT @@version')->fetchColumn() === '10.4.32-MariaDB', 'Unverified MariaDB version');
        checkV1($pdo->query('SELECT DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=DATABASE()')->fetchColumn() === 'utf8mb4_unicode_ci', 'Wrong schema collation');
        checkV1((int)$pdo->query("SELECT GET_LOCK('v1_$schema', 0)")->fetchColumn() === 1, 'Setup busy');
    }
    $count = (int)$pdo->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchColumn();
    if ($count || $action === 'audit') {
        checkV1($count > 0, 'Empty or invisible database');
        verifyV1($pdo, $schema, $manifest);
        exit(0);
    }
    foreach (['ROUTINES', 'EVENTS'] as $group) {
        $key = rtrim($group, 'S').'_SCHEMA';
        checkV1(!(int)$pdo->query("SELECT COUNT(*) FROM information_schema.$group WHERE $key=DATABASE()")->fetchColumn(), 'Nonempty schema');
    }
    // Only the reviewed, pinned body after CREATE DATABASE and USE is executable.
    $body = explode('-- Post-import checks', substr($sql, strpos($sql, 'SET NAMES utf8mb4;')))[0];
    $body = preg_replace('/^--.*$/m', '', $body);
    checkV1(!preg_match('/^\s*(?:USE|(?:CREATE|DROP|ALTER)\s+DATABASE)\b|\bmedical_(?:local|cloud|appointment_system)\b/im', $body), 'Schema directive refused');
    $pdo->exec("SET SESSION sql_mode='NO_AUTO_VALUE_ON_ZERO'");
    $buffer = '';
    $delimiter = ';';
    foreach (explode("\n", $body) as $line) {
        if (str_starts_with($line, 'DELIMITER ')) {
            checkV1(trim($buffer) === '', 'Invalid delimiter boundary');
            $delimiter = trim(substr($line, 10));
            continue;
        }
        $buffer .= rtrim($line)."\n";
        if (str_ends_with(rtrim($buffer), $delimiter)) {
            $statement = substr(rtrim($buffer), 0, -strlen($delimiter));
            $pdo->exec(trim($statement));
            $buffer = '';
        }
    }
    checkV1(trim($buffer) === '', 'Unfinished SQL');
    $pdo->exec("SET SESSION sql_mode='ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
    checkV1((int)$pdo->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchColumn() === 62, 'Incomplete baseline');
    checkV1($kernel->call('migrate', ['--force' => true, '--path' => array_map(fn ($name) => 'database/migrations/'.$name, array_keys($files))]) === 0, 'Migration failed');
    verifyV1($pdo, $schema, $manifest);
} catch (Throwable $error) {
    fwrite(STDERR, ($error instanceof DomainException ? $error->getMessage() : get_class($error).' at '.basename($error->getFile()).':'.$error->getLine().' code '.$error->getCode())."\n");
    exit(1);
}
