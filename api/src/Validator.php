<?php

declare(strict_types=1);

namespace IepPlanner;

use DateTimeImmutable;
use IepPlanner\Http\HttpError;

final class Validator
{
    private array $errors = [];

    private array $clean = [];

    public function __construct(private readonly array $input)
    {
    }

    public function text(string $field, int $max, bool $required = false, string $label = 'This field'): self
    {
        $value = $this->input[$field] ?? '';
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            $this->errors[$field] = $label . ' must be text.';

            return $this;
        }
        $value = trim(str_replace("\r\n", "\n", (string) $value));
        $value = (string) preg_replace('/[^\P{C}\n\t]/u', '', $value);
        if ($required && $value === '') {
            $this->errors[$field] = $label . ' is required.';
        } elseif (mb_strlen($value) > $max) {
            $this->errors[$field] = $label . ' must be ' . $max . ' characters or fewer.';
        }
        $this->clean[$field] = $value;

        return $this;
    }

    public function date(string $field, bool $required = false, string $label = 'Date', bool $notFuture = false): self
    {
        $value = $this->input[$field] ?? null;
        if ($value === null || $value === '') {
            if ($required) {
                $this->errors[$field] = $label . ' is required.';
            }
            $this->clean[$field] = null;

            return $this;
        }
        $parsed = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        if ($parsed === false || $parsed->format('Y-m-d') !== $value) {
            $this->errors[$field] = $label . ' must be a date like 2026-06-15.';
            $this->clean[$field] = null;

            return $this;
        }
        // shortcut: the server clock may run in UTC, so up to one day ahead is allowed and a teacher in Manila isn't refused today's date; set a school time zone if this must be exact.
        if ($notFuture && $parsed > new DateTimeImmutable('tomorrow')) {
            $this->errors[$field] = $label . ' can\'t be in the future.';
        }
        $this->clean[$field] = $value;

        return $this;
    }

    public function choice(string $field, array $allowed, ?string $default = null, string $label = 'This field'): self
    {
        $value = $this->input[$field] ?? $default;
        $options = array_is_list($allowed) ? $allowed : array_keys($allowed);
        if (!is_string($value) || !in_array($value, $options, true)) {
            $this->errors[$field] = $label . ' must be one of the listed choices.';
        }
        $this->clean[$field] = $value;

        return $this;
    }

    public function integer(string $field, int $min, int $max, string $label = 'This field'): self
    {
        $value = $this->input[$field] ?? null;
        if (!is_int($value) && !(is_string($value) && preg_match('/^-?\d+$/', $value))) {
            $this->errors[$field] = $label . ' must be a whole number.';
            $this->clean[$field] = null;

            return $this;
        }
        $value = (int) $value;
        if ($value < $min || $value > $max) {
            $this->errors[$field] = $label . ' must be from ' . $min . ' to ' . $max . '.';
        }
        $this->clean[$field] = $value;

        return $this;
    }

    public function boolean(string $field): self
    {
        $this->clean[$field] = (bool) ($this->input[$field] ?? false);

        return $this;
    }

    public function noBlanks(string ...$fields): self
    {
        foreach ($fields as $field) {
            if (!isset($this->errors[$field]) && str_contains((string) ($this->clean[$field] ?? ''), '___')) {
                $this->errors[$field] = 'Fill in each ___ first.';
            }
        }

        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function validated(): array
    {
        if ($this->errors !== []) {
            throw HttpError::invalid($this->errors);
        }

        return $this->clean;
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
