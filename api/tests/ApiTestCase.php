<?php

declare(strict_types=1);

namespace IepPlanner\Tests;

use IepPlanner\App;
use IepPlanner\Config;
use IepPlanner\Database;
use IepPlanner\Http\Request;
use IepPlanner\Http\Response;
use IepPlanner\Session\ArraySession;
use PDO;
use PHPUnit\Framework\TestCase;

abstract class ApiTestCase extends TestCase
{
    protected PDO $pdo;
    protected Config $config;
    protected int $now = 1_800_000_000;

    private array $browsers = [];

    protected function setUp(): void
    {
        $this->pdo = Database::connect('sqlite::memory:');
        Database::migrate($this->pdo);
        $this->config = new Config('sqlite::memory:', false, true, true);
    }

    protected function browser(string $name = 'default'): App
    {
        if (!isset($this->browsers[$name])) {
            $session = new ArraySession();
            $this->browsers[$name] = [
                'session' => $session,
                'app' => new App($this->pdo, $session, $this->config, fn () => $this->now),
            ];
        }

        return $this->browsers[$name]['app'];
    }

    protected function session(string $name = 'default'): ArraySession
    {
        $this->browser($name);

        return $this->browsers[$name]['session'];
    }

    protected function call(string $method, string $path, array $body = [], string $as = 'default', ?string $csrf = null): Response
    {
        $app = $this->browser($as);
        $headers = [];
        if ($method !== 'GET') {
            $token = $csrf ?? $this->session($as)->get('csrf');
            if ($token === null) {
                $app->handle(new Request('GET', '/api/auth/me'));
                $token = $this->session($as)->get('csrf');
            }
            $headers['x-csrf-token'] = (string) $token;
        }

        return $app->handle(new Request($method, $path, [], $body, $headers));
    }

    protected function registerTeacher(string $as, string $email): int
    {
        $res = $this->call('POST', '/api/auth/register', [
            'name' => 'Teacher ' . $as,
            'email' => $email,
            'password' => 'a-long-password',
            'school' => 'Test School',
        ], $as);
        self::assertSame(201, $res->status, $res->body);

        return (int) $res->data()['teacher']['id'];
    }

    protected function learnerInput(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Ana',
            'last_name' => 'Cruz',
            'grade_level' => 'Grade 4',
            'needs' => 'Reads below grade level.',
            'assessment_status' => 'observed',
        ], $overrides);
    }

    protected function createLearner(string $as = 'default', array $overrides = []): array
    {
        $res = $this->call('POST', '/api/learners', $this->learnerInput($overrides), $as);
        self::assertSame(201, $res->status, $res->body);

        return $res->data()['learner'];
    }
}
