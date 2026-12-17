<?php

declare(strict_types=1);

namespace IepPlanner;

use DateTimeImmutable;

final class Quarters
{
    public static function forLearner(array $learner, ?DateTimeImmutable $today = null): array
    {
        [$start, $end] = self::range($learner, $today ?? new DateTimeImmutable('today'));
        $days = (int) $start->diff($end)->days + 1;
        $quarters = [];
        $from = $start;
        for ($q = 1; $q <= 4; $q++) {
            $to = $q === 4 ? $end : $start->modify('+' . (intdiv($days * $q, 4) - 1) . ' days');
            $quarters[] = ['quarter' => $q, 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')];
            $from = $to->modify('+1 day');
        }

        return $quarters;
    }

    private static function range(array $learner, DateTimeImmutable $today): array
    {
        $start = self::parse($learner['iep_start'] ?? null);
        $end = self::parse($learner['iep_end'] ?? null);
        if ($start !== null && $end !== null && $end > $start) {
            return [$start, $end];
        }
        if (preg_match('/^(\d{4})\s*-\s*(\d{4})$/', (string) ($learner['school_year'] ?? ''), $m) && (int) $m[2] === (int) $m[1] + 1) {
            $year = (int) $m[1];
        } else {
            $year = (int) $today->format('n') >= 6 ? (int) $today->format('Y') : (int) $today->format('Y') - 1;
        }

        return [new DateTimeImmutable("$year-06-01"), new DateTimeImmutable(($year + 1) . '-03-31')];
    }

    private static function parse(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value) || $value === '') {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date === false ? null : $date;
    }
}
