<?php

declare(strict_types=1);

use App\Core\Config;

require dirname(__DIR__) . '/vendor/autoload.php';

date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');

$rootDir = dirname(__DIR__);
if (is_file($rootDir . '/.env')) {
    Dotenv\Dotenv::createImmutable($rootDir)->load();
}

return Config::fromEnvironment();
