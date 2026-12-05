<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Internal;

use DateTimeImmutable;
use DateTimeZone;

/** @internal */
final class PromotionPeriod
{
    public static function moscowDate(?DateTimeImmutable $time): ?string
    {
        return $time?->setTimezone(new DateTimeZone('Europe/Moscow'))->format('Y-m-d');
    }

    public static function isValid(string $start, string $end): bool
    {
        return self::isCalendarDate($start) && self::isCalendarDate($end) && $start <= $end;
    }

    public static function includes(string $start, string $end, string $date): bool
    {
        return strlen($date) === 10 && $start <= $date && $date <= $end;
    }

    private static function isCalendarDate(string $date): bool
    {
        return preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $date, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
