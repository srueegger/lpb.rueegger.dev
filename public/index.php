<?php

declare(strict_types=1);

use App\App;
use App\Core\Request;

$rootDir = dirname(__DIR__);
$config = require $rootDir . '/src/bootstrap.php';

(new App($config, $rootDir))->handle(Request::fromGlobals())->send();
