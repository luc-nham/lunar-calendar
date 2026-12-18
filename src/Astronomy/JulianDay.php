<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Astronomy;

/**
 * Julian Day conversions on the proleptic Gregorian calendar (the calendar PHP's DateTime uses).
 *
 * - A Julian Day Number (JDN, int) identifies a civil date; JDN 2451545 is 2000-01-01.
 * - A Julian Date (JD, float) is an instant; JD 2451545.0 is 2000-01-01 12:00 UT.
 *
 * Algorithms: Fliegel & Van Flandern (1968), equivalent to J. Meeus, "Astronomical Algorithms", ch. 7.
 */
final class JulianDay
{
    public const UNIX_EPOCH = 2440587.5;

    /**
     * Civil date to Julian Day Number.
     */
    public static function fromDate(int $year, int $month, int $day): int
    {
        $a = intdiv(14 - $month, 12);
        $y = $year + 4800 - $a;
        $m = $month + 12 * $a - 3;

        return $day + intdiv(153 * $m + 2, 5) + 365 * $y
            + self::floorDiv($y, 4) - self::floorDiv($y, 100) + self::floorDiv($y, 400) - 32045;
    }

    /**
     * Julian Day Number to civil date.
     *
     * @return array{int, int, int} [year, month, day]
     */
    public static function toDate(int $jdn): array
    {
        $a = $jdn + 32044;
        $b = self::floorDiv(4 * $a + 3, 146097);
        $c = $a - self::floorDiv(146097 * $b, 4);
        $d = self::floorDiv(4 * $c + 3, 1461);
        $e = $c - self::floorDiv(1461 * $d, 4);
        $m = self::floorDiv(5 * $e + 2, 153);

        return [
            100 * $b + $d - 4800 + self::floorDiv($m, 10),
            $m + 3 - 12 * self::floorDiv($m, 10),
            $e - self::floorDiv(153 * $m + 2, 5) + 1,
        ];
    }

    /**
     * Julian Date (UT) of an instant given as Unix seconds.
     */
    public static function fromUnix(int|float $seconds): float
    {
        return $seconds / 86400.0 + self::UNIX_EPOCH;
    }

    /**
     * Unix seconds (rounded to the nearest second) of a Julian Date (UT).
     */
    public static function toUnix(float $jd): int
    {
        return (int) round(($jd - self::UNIX_EPOCH) * 86400.0);
    }

    /**
     * Decimal year of a Julian Date, used by the Delta T model.
     */
    public static function decimalYear(float $jd): float
    {
        return 2000.0 + ($jd - 2451545.0) / 365.2425;
    }

    private static function floorDiv(int $a, int $b): int
    {
        return intdiv($a, $b) - (($a % $b !== 0 && ($a < 0) !== ($b < 0)) ? 1 : 0);
    }
}
