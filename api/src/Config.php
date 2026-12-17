<?php

declare(strict_types=1);

namespace IepPlanner;

final class Config
{
    public function __construct(
        public readonly string $databaseDsn,
        public readonly bool $secureCookie,
        public readonly bool $allowRegistration,
        public readonly bool $demoLogin,
        public readonly string $demoEmail = 'demo@iep-planner.test',
    ) {
    }

    public static function fromEnvironment(string $apiRoot): self
    {
        self::loadDotEnv($apiRoot . '/.env');

        $dsn = self::env('IEP_DB_DSN', 'sqlite:storage/iep-planner.sqlite');
        if (str_starts_with($dsn, 'sqlite:')) {
            $file = substr($dsn, 7);
            if ($file !== ':memory:' && $file !== '' && $file[0] !== '/' && !preg_match('#^[A-Za-z]:[\\\\/]#', $file)) {
                $dsn = 'sqlite:' . $apiRoot . '/' . $file;
            }
        }

        return new self(
            databaseDsn: $dsn,
            secureCookie: self::flag('IEP_SECURE_COOKIE', false),
            allowRegistration: self::flag('IEP_ALLOW_REGISTRATION', true),
            demoLogin: self::flag('IEP_DEMO_LOGIN', true),
        );
    }

    private static function env(string $key, string $default): string
    {
        $value = getenv($key);

        return $value === false || $value === '' ? $default : $value;
    }

    private static function flag(string $key, bool $default): bool
    {
        $value = getenv($key);
        if ($value === false || $value === '') {
            return $default;
        }

        return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
    }

    private static function loadDotEnv(string $file): void
    {
        if (!is_file($file)) {
            return;
        }
        foreach ((array) file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim((string) $line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if (getenv($key) === false) {
                putenv($key . '=' . trim($value, "\"'"));
            }
        }
    }
}
