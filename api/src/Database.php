<?php

declare(strict_types=1);

namespace IepPlanner;

use PDO;

final class Database
{
    public static function connect(string $dsn): PDO
    {
        if (str_starts_with($dsn, 'sqlite:')) {
            $file = substr($dsn, 7);
            if ($file !== ':memory:' && $file !== '') {
                $dir = dirname($file);
                if (!is_dir($dir)) {
                    mkdir($dir, 0770, true);
                }
            }
        }

        $pdo = new PDO($dsn, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');

        return $pdo;
    }

    public static function migrate(PDO $pdo): void
    {
        $sql = (string) file_get_contents(__DIR__ . '/../database/schema.sql');
        $pdo->exec($sql);

        $columns = array_column($pdo->query('PRAGMA table_info(learners)')->fetchAll(), 'name');
        if (!in_array('profile_updated_at', $columns, true)) {
            $pdo->exec('ALTER TABLE learners ADD COLUMN profile_updated_at TEXT');
        }
    }
}
