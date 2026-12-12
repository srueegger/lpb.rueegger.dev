<?php

declare(strict_types=1);

/**
 * Cron job: re-checks the Discord role of all users whose last check is older than 24 hours
 * and removes old rate limit entries. Users who lost the role are logged out on their next request.
 * Usage: php bin/check-roles.php
 */

use App\Auth\DiscordClient;
use App\Auth\MembershipChecker;
use App\Auth\TokenCipher;
use App\Core\Database;
use App\Repository\AuditLog;
use App\Repository\RateLimiter;
use App\Repository\UserRepository;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$config = require dirname(__DIR__) . '/src/bootstrap.php';
$db = Database::fromConfig($config);
$users = new UserRepository($db);
$audit = new AuditLog($db);
$checker = new MembershipChecker($config, new DiscordClient($config), $users, new TokenCipher($config->require('APP_KEY')));

$counts = [MembershipChecker::OK => 0, MembershipChecker::DENIED => 0, MembershipChecker::ERROR => 0];
foreach ($users->dueForRoleCheck(MembershipChecker::lastCheckBefore(24)) as $user) {
    $result = $checker->check($user);
    $counts[$result]++;
    if ($result === MembershipChecker::DENIED) {
        $audit->record(null, 'role_lost', 'user', (int) $user['id'], ['discord_id' => $user['discord_id']]);
    }
    usleep(500_000); // stay well below Discord rate limits
}

$purged = (new RateLimiter($db))->purgeOlderThan(86400);

printf(
    "Rollen geprüft: %d ok, %d ohne Rolle, %d Fehler. %d alte Rate-Limit-Einträge gelöscht.\n",
    $counts[MembershipChecker::OK],
    $counts[MembershipChecker::DENIED],
    $counts[MembershipChecker::ERROR],
    $purged
);
