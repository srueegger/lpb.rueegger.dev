<?php

declare(strict_types=1);

/**
 * Applies all pending SQL migrations from /migrations in filename order.
 * Usage: php bin/migrate.php [--status]
 */

use App\Core\Database;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$config = require dirname(__DIR__) . '/src/bootstrap.php';
$db = Database::fromConfig($config);

$db->pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        name VARCHAR(190) NOT NULL PRIMARY KEY,
        applied_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

$applied = array_column($db->all('SELECT name FROM schema_migrations'), 'name');
$files = glob(dirname(__DIR__) . '/migrations/*.sql') ?: [];
sort($files, SORT_STRING);

$statusOnly = in_array('--status', $argv, true);
$pending = 0;

foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $applied, true)) {
        if ($statusOnly) {
            echo "[x] {$name}\n";
        }
        continue;
    }
    $pending++;
    if ($statusOnly) {
        echo "[ ] {$name}\n";
        continue;
    }

    echo "Wende {$name} an ... ";
    $sql = (string) file_get_contents($file);
    // Strip line comments, then split on semicolons at the end of a line.
    $sql = (string) preg_replace('/^\s*--.*$/m', '', $sql);
    $statements = array_filter(array_map('trim', preg_split('/;\s*$/m', $sql) ?: []));

    // DDL statements commit implicitly in MariaDB, so each statement runs on its own.
    foreach ($statements as $statement) {
        $db->pdo->exec($statement);
    }
    $db->run('INSERT INTO schema_migrations (name, applied_at) VALUES (?, ?)', [$name, Database::now()]);
    echo "ok\n";
}

if ($pending === 0) {
    echo "Keine offenen Migrationen.\n";
}
