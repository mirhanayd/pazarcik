<?php

declare(strict_types=1);

namespace Modules\Store\Support;

final class Money
{
    private const SYMBOLS = ['TRY' => '₺', 'GBP' => '£', 'EUR' => '€', 'USD' => '$'];

    public static function minor(mixed $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    public static function decimal(int $minor): string
    {
        return number_format($minor / 100, 2, '.', '');
    }

    public static function label(mixed $amount, string $currency = 'TRY'): string
    {
        return self::minorLabel(self::minor($amount), $currency);
    }

    public static function minorLabel(int $minor, string $currency = 'TRY'): string
    {
        $isTurkish = app()->getLocale() === 'tr';
        $number = number_format($minor / 100, $minor % 100 === 0 ? 0 : 2, $isTurkish ? ',' : '.', $isTurkish ? '.' : ',');

        return $number.' '.(self::SYMBOLS[$currency] ?? $currency);
    }
}
