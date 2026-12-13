<?php

declare(strict_types=1);

/**
 * Cron job: removes old system views that are no longer the newest of their system.
 * Only the newest view per system is shown anywhere; contributions per member are counted separately.
 * Usage: php bin/prune.php [days], default 30.
 */

use App\Core\Database;
use App\Repository\SystemScanRepository;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$config = require dirname(__DIR__) . '/src/bootstrap.php';
$db = Database::fromConfig($config);
$days = max(1, (int) ($argv[1] ?? 30));
$before = gmdate('Y-m-d H:i:s', time() - $days * 86400);

$start = microtime(true);
$deleted = (new SystemScanRepository($db))->pruneHistory($before);
printf("%d alte Systemansichten (älter als %d Tage) gelöscht in %.1f s\n", $deleted, $days, microtime(true) - $start);
