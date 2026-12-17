<?php

declare(strict_types=1);

use IepPlanner\Config;
use IepPlanner\Database;

require __DIR__ . '/../vendor/autoload.php';

$config = Config::fromEnvironment(dirname(__DIR__));
Database::migrate(Database::connect($config->databaseDsn));
echo "Database is ready.\n";
