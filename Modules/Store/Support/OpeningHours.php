<?php

declare(strict_types=1);

namespace Modules\Store\Support;

use Carbon\CarbonInterface;

final class OpeningHours
{
    public const DAYS = [1, 2, 3, 4, 5, 6, 7];

    private const TIME = '/^([01]\d|2[0-3]):[0-5]\d$/';

    private function __construct(private readonly array $days) {}

    public static function from(mixed $value): self
    {
        $days = [];

        foreach (self::DAYS as $day) {
            $range = is_array($value) ? ($value[$day] ?? null) : null;
            $from = is_array($range) ? (string) ($range['from'] ?? '') : '';
            $to = is_array($range) ? (string) ($range['to'] ?? '') : '';

            if (preg_match(self::TIME, $from) === 1 && preg_match(self::TIME, $to) === 1) {
                $days[$day] = ['from' => $from, 'to' => $to];
            }
        }

        return new self($days);
    }

    public static function fromForm(array $input): self
    {
        return self::from(array_filter($input, static fn (mixed $range): bool => is_array($range) && filter_var($range['open'] ?? false, FILTER_VALIDATE_BOOL)));
    }

    public static function everyDay(string $from, string $to): self
    {
        return self::from(array_fill_keys(self::DAYS, ['from' => $from, 'to' => $to]));
    }

    public static function openAtSql(CarbonInterface $moment): array
    {
        $today = $moment->isoWeekday();
        $yesterday = $moment->copy()->subDay()->isoWeekday();
        $time = $moment->format('H:i');
        $field = static fn (int $day, string $edge): string => "opening_hours->'{$day}'->>'{$edge}'";

        return [
            sprintf(
                'COALESCE((%1$s <= ? AND (%2$s > ? OR %2$s <= %1$s)) OR (%4$s <= %3$s AND %4$s > ?), false)',
                $field($today, 'from'),
                $field($today, 'to'),
                $field($yesterday, 'from'),
                $field($yesterday, 'to'),
            ),
            [$time, $time, $time],
        ];
    }

    public function toArray(): array
    {
        return $this->days;
    }

    public function forDay(int $day): ?array
    {
        return $this->days[$day] ?? null;
    }

    public function isEmpty(): bool
    {
        return $this->days === [];
    }

    public function isOpenAt(CarbonInterface $moment): bool
    {
        return $this->closesAt($moment) !== null;
    }

    public function closesAt(CarbonInterface $moment): ?string
    {
        $time = $moment->format('H:i');
        $today = $this->forDay($moment->isoWeekday());
        $yesterday = $this->forDay($moment->copy()->subDay()->isoWeekday());

        if ($yesterday !== null && $yesterday['to'] <= $yesterday['from'] && $time < $yesterday['to']) {
            return $yesterday['to'];
        }

        if ($today !== null && $time >= $today['from'] && ($time < $today['to'] || $today['to'] <= $today['from'])) {
            return $today['to'];
        }

        return null;
    }

    public function staysOpenAfterClosing(CarbonInterface $moment): bool
    {
        $closesAt = $this->closesAt($moment);

        if ($closesAt === null) {
            return false;
        }

        $closing = $moment->copy()->setTimeFromTimeString($closesAt);

        return $this->isOpenAt($closing <= $moment ? $closing->addDay() : $closing);
    }

    public function opensAt(CarbonInterface $moment): ?array
    {
        for ($offset = 0; $offset <= 7; $offset++) {
            $day = $moment->copy()->addDays($offset)->isoWeekday();
            $range = $this->forDay($day);

            if ($range !== null && ($offset > 0 || $range['from'] > $moment->format('H:i'))) {
                return ['day' => $day, 'time' => $range['from'], 'is_today' => $offset === 0];
            }
        }

        return null;
    }
}
