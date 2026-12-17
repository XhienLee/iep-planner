<?php

declare(strict_types=1);

namespace IepPlanner\Tests;

use IepPlanner\Auth;
use IepPlanner\SampleData;

final class AuthTest extends ApiTestCase
{
    public function testMeReturnsNoTeacherAndACsrfToken(): void
    {
        $data = $this->call('GET', '/api/auth/me')->data();

        self::assertNull($data['teacher']);
        self::assertSame(64, strlen($data['csrf']));
    }

    public function testRegisterSignsInAndStoresAHashedPassword(): void
    {
        $id = $this->registerTeacher('a', 'Ana@School.edu.ph');

        $me = $this->call('GET', '/api/auth/me', [], 'a')->data();
        self::assertSame($id, $me['teacher']['id']);
        self::assertSame('ana@school.edu.ph', $me['teacher']['email']);
        self::assertArrayNotHasKey('password_hash', $me['teacher']);

        $hash = $this->pdo->query('SELECT password_hash FROM teachers')->fetchColumn();
        self::assertNotSame('a-long-password', $hash);
        self::assertTrue(password_verify('a-long-password', (string) $hash));
        self::assertSame(1, $this->session('a')->regenerations);
    }

    public function testRegisterRejectsShortPasswordsAndDuplicateEmails(): void
    {
        $res = $this->call('POST', '/api/auth/register', ['name' => 'X', 'email' => 'x@y.ph', 'password' => 'short']);
        self::assertSame(422, $res->status);
        self::assertArrayHasKey('password', $res->data()['fields']);

        $this->registerTeacher('a', 'same@school.ph');
        $res = $this->call('POST', '/api/auth/register', ['name' => 'B', 'email' => 'SAME@school.ph', 'password' => 'another-long-one'], 'b');
        self::assertSame(422, $res->status);
        self::assertArrayHasKey('email', $res->data()['fields']);
    }

    public function testRegistrationCanBeTurnedOff(): void
    {
        $this->config = new \IepPlanner\Config('sqlite::memory:', false, false, true);
        $res = $this->call('POST', '/api/auth/register', ['name' => 'X', 'email' => 'x@y.ph', 'password' => 'a-long-password']);

        self::assertSame(403, $res->status);
    }

    public function testLoginAndLogout(): void
    {
        $this->registerTeacher('a', 'ana@school.ph');
        $this->call('POST', '/api/auth/logout', [], 'a');
        self::assertNull($this->call('GET', '/api/auth/me', [], 'a')->data()['teacher']);

        $wrong = $this->call('POST', '/api/auth/login', ['email' => 'ana@school.ph', 'password' => 'not-it'], 'b');
        self::assertSame(401, $wrong->status);

        $ok = $this->call('POST', '/api/auth/login', ['email' => 'ANA@school.ph', 'password' => 'a-long-password'], 'b');
        self::assertSame(200, $ok->status);
        self::assertSame('ana@school.ph', $ok->data()['teacher']['email']);
    }

    public function testLoginLocksAfterTooManyFailures(): void
    {
        $this->registerTeacher('a', 'ana@school.ph');
        for ($i = 0; $i < Auth::MAX_FAILED_ATTEMPTS; $i++) {
            self::assertSame(401, $this->call('POST', '/api/auth/login', ['email' => 'ana@school.ph', 'password' => 'wrong'], 'b')->status);
        }

        $locked = $this->call('POST', '/api/auth/login', ['email' => 'ana@school.ph', 'password' => 'a-long-password'], 'b');
        self::assertSame(429, $locked->status);

        $this->now += Auth::LOCKOUT_SECONDS + 1;
        self::assertSame(200, $this->call('POST', '/api/auth/login', ['email' => 'ana@school.ph', 'password' => 'a-long-password'], 'b')->status);
    }

    public function testOldFailedAttemptsAreCleared(): void
    {
        $this->registerTeacher('a', 'ana@school.ph');
        $this->call('POST', '/api/auth/login', ['email' => 'someone@else.ph', 'password' => 'wrong'], 'b');
        $this->now += Auth::LOCKOUT_SECONDS + 1;
        $this->call('POST', '/api/auth/login', ['email' => 'ana@school.ph', 'password' => 'wrong'], 'b');

        $left = $this->pdo->query('SELECT email FROM login_attempts')->fetchAll(\PDO::FETCH_COLUMN);
        self::assertSame(['ana@school.ph'], $left);
    }

    public function testChangesNeedTheCsrfToken(): void
    {
        $this->registerTeacher('a', 'ana@school.ph');

        $missing = $this->call('POST', '/api/learners', $this->learnerInput(), 'a', 'wrong-token');
        self::assertSame(419, $missing->status);
        self::assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM learners')->fetchColumn());
    }

    public function testLearnersNeedSignIn(): void
    {
        self::assertSame(401, $this->call('GET', '/api/learners')->status);
        self::assertSame(401, $this->call('POST', '/api/learners', $this->learnerInput())->status);
    }

    public function testDemoLoginUsesTheSampleAccount(): void
    {
        self::assertSame(404, $this->call('POST', '/api/auth/demo')->status);

        SampleData::seed($this->pdo, $this->config->demoEmail, '2026-12-01');
        $res = $this->call('POST', '/api/auth/demo');
        self::assertSame(200, $res->status);
        self::assertSame(SampleData::DEMO_NAME, $res->data()['teacher']['name']);

        $learners = $this->call('GET', '/api/learners')->data()['learners'];
        self::assertCount(3, $learners);
        self::assertTrue($learners[0]['is_sample']);
    }

    public function testDemoLoginCanBeTurnedOff(): void
    {
        $this->config = new \IepPlanner\Config('sqlite::memory:', false, true, false);
        SampleData::seed($this->pdo, $this->config->demoEmail);

        self::assertSame(403, $this->call('POST', '/api/auth/demo')->status);
    }
}
