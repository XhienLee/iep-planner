<?php

declare(strict_types=1);

namespace IepPlanner;

use IepPlanner\Http\HttpError;
use IepPlanner\Session\SessionStore;
use PDO;

final class Auth
{
    public const MAX_FAILED_ATTEMPTS = 5;
    public const LOCKOUT_SECONDS = 900;

    private $clock;

    public function __construct(
        private readonly PDO $pdo,
        private readonly SessionStore $session,
        ?callable $clock = null,
    ) {
        $this->clock = $clock ?? static fn (): int => time();
    }

    public function csrfToken(): string
    {
        $token = $this->session->get('csrf');
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf', $token);
        }

        return $token;
    }

    public function checkCsrf(?string $sent): void
    {
        $expected = $this->session->get('csrf');
        if (!is_string($expected) || $sent === null || !hash_equals($expected, $sent)) {
            throw new HttpError(419, 'Your session expired. Reload the page and try again.');
        }
    }

    public function teacherId(): ?int
    {
        $id = $this->session->get('teacher_id');

        return is_int($id) ? $id : null;
    }

    public function requireTeacher(): int
    {
        $id = $this->teacherId();
        if ($id === null) {
            throw new HttpError(401, 'Please sign in first.');
        }

        return $id;
    }

    public function currentTeacher(): ?array
    {
        $id = $this->teacherId();
        if ($id === null) {
            return null;
        }
        $stmt = $this->pdo->prepare('SELECT id, name, email, school FROM teachers WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row === false) {
            $this->session->remove('teacher_id');

            return null;
        }
        $row['id'] = (int) $row['id'];

        return $row;
    }

    public function register(array $input): array
    {
        $v = (new Validator($input))
            ->text('name', 120, true, 'Your name')
            ->text('email', 190, true, 'Email')
            ->text('password', 200, true, 'Password')
            ->text('school', 160, false, 'School');
        $data = $v->validated();

        $email = mb_strtolower($data['email']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw HttpError::invalid(['email' => 'Enter an email address like name@school.edu.ph.']);
        }
        if (mb_strlen($data['password']) < 10) {
            throw HttpError::invalid(['password' => 'Use at least 10 characters for your password.']);
        }
        $exists = $this->pdo->prepare('SELECT 1 FROM teachers WHERE email = ?');
        $exists->execute([$email]);
        if ($exists->fetchColumn()) {
            throw HttpError::invalid(['email' => 'An account with this email already exists. Try signing in.']);
        }

        $this->pdo->prepare('INSERT INTO teachers (name, email, password_hash, school, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([$data['name'], $email, password_hash($data['password'], PASSWORD_DEFAULT), $data['school'], gmdate('c')]);

        $this->startSession((int) $this->pdo->lastInsertId());

        return (array) $this->currentTeacher();
    }

    public function login(array $input): array
    {
        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        if ($email === '' || $password === '') {
            throw HttpError::invalid(array_filter([
                'email' => $email === '' ? 'Email is required.' : null,
                'password' => $password === '' ? 'Password is required.' : null,
            ]));
        }

        $now = ($this->clock)();
        $since = $now - self::LOCKOUT_SECONDS;
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND attempted_at > ?');
        $count->execute([$email, $since]);
        if ((int) $count->fetchColumn() >= self::MAX_FAILED_ATTEMPTS) {
            throw new HttpError(429, 'Too many tries for this email. Wait 15 minutes, then try again.');
        }

        $stmt = $this->pdo->prepare('SELECT id, password_hash FROM teachers WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        // Verify against a dummy hash when the email is unknown, so timing doesn't reveal which emails exist.
        $hash = $row !== false ? (string) $row['password_hash'] : '$2y$10$3aO6VOag5fiw32t.z1WAgeL8/fnT9/w6jBiX3r4Jr/lDPMU8VIA1q';
        if (!password_verify($password, $hash) || $row === false) {
            $this->pdo->prepare('DELETE FROM login_attempts WHERE attempted_at <= ?')->execute([$since]);
            $this->pdo->prepare('INSERT INTO login_attempts (email, attempted_at) VALUES (?, ?)')->execute([$email, $now]);
            throw new HttpError(401, 'That email and password don\'t match. Check them and try again.');
        }

        $this->pdo->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
        if (password_needs_rehash((string) $row['password_hash'], PASSWORD_DEFAULT)) {
            $this->pdo->prepare('UPDATE teachers SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
        }
        $this->startSession((int) $row['id']);

        return (array) $this->currentTeacher();
    }

    public function loginAs(string $email): array
    {
        $stmt = $this->pdo->prepare('SELECT id FROM teachers WHERE email = ?');
        $stmt->execute([mb_strtolower($email)]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new HttpError(404, 'The demo account isn\'t set up yet. Run the seed script first.');
        }
        $this->startSession((int) $id);

        return (array) $this->currentTeacher();
    }

    public function logout(): void
    {
        $this->session->destroy();
    }

    private function startSession(int $teacherId): void
    {
        $this->session->regenerate();
        $this->session->set('teacher_id', $teacherId);
        $this->session->set('csrf', bin2hex(random_bytes(32)));
    }
}
