<?php

declare(strict_types=1);

use IepPlanner\App;
use IepPlanner\Config;
use IepPlanner\Database;
use IepPlanner\Http\Request;
use IepPlanner\Session\NativeSession;

require __DIR__ . '/../vendor/autoload.php';

$config = Config::fromEnvironment(dirname(__DIR__));
$pdo = Database::connect($config->databaseDsn);
Database::migrate($pdo);

$request = Request::fromGlobals();
$app = new App($pdo, new NativeSession($config->secureCookie), $config);
$app->handle($request)->send();
