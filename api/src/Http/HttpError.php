<?php

declare(strict_types=1);

namespace IepPlanner\Http;

use RuntimeException;

final class HttpError extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        string $message,
        public readonly array $fields = [],
    ) {
        parent::__construct($message, $status);
    }

    public static function notFound(string $what = 'Record'): self
    {
        return new self(404, $what . ' not found.');
    }

    public static function invalid(array $fields): self
    {
        return new self(422, 'Some fields need fixing.', $fields);
    }
}
