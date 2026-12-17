<?php

declare(strict_types=1);

use IepPlanner\Config;
use IepPlanner\Database;
use IepPlanner\SampleData;

require __DIR__ . '/../vendor/autoload.php';

$config = Config::fromEnvironment(dirname(__DIR__));
$pdo = Database::connect($config->databaseDsn);
Database::migrate($pdo);
SampleData::seed($pdo, $config->demoEmail);
echo 'Demo account ready (' . $config->demoEmail . ') with ' . count(SampleData::learners()) . " sample learners.\n";
