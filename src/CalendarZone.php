<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar;

use DateTimeZone;
use LucNham\LunarCalendar\Astronomy\JulianDay;

/**
 * The meridian a lunisolar calendar is computed for.
 *
 * The rules of the calendar (which day a month starts, which month is leap) depend on the civil
 * date of astronomical events at one fixed time zone, NOT on the time zone of the user. The
 * Vietnamese calendar uses UTC+7, the Chinese calendar UTC+8. A different time zone for input or
 * display never changes the calendar.
 */
final class CalendarZone
{
    private static ?self $default = null;

    /**
     * @param list<array{int, int}> $periods [first JDN, UTC offset in seconds], ascending
     */
    private function __construct(
        public readonly string $name,
        private readonly array $periods,
        private readonly string $timezone,
    ) {
    }

    /**
     * Vietnamese calendar, UTC+7 for every year (the convention of current Vietnamese almanacs).
     */
    public static function vietnam(): self
    {
        return new self('vietnam', [[PHP_INT_MIN, 25200]], 'Asia/Ho_Chi_Minh');
    }

    /**
     * Vietnamese calendar with the historical meridian: UTC+8 until 1967-08-07, UTC+7 from
     * 1967-08-08 (Decision 121-CP). It differs from vietnam() in a few years before 1968.
     */
    public static function vietnamHistorical(): self
    {
        return new self(
            'vietnam-historical',
            [[PHP_INT_MIN, 28800], [JulianDay::fromDate(1967, 8, 8), 25200]],
            'Asia/Ho_Chi_Minh',
        );
    }

    /**
     * Chinese calendar, UTC+8.
     */
    public static function china(): self
    {
        return new self('china', [[PHP_INT_MIN, 28800]], 'Asia/Shanghai');
    }

    /**
     * A calendar computed for an arbitrary fixed UTC offset.
     */
    public static function fixed(int $offsetSeconds, ?string $name = null): self
    {
        $sign = $offsetSeconds < 0 ? '-' : '+';
        $abs = abs($offsetSeconds);
        $tz = sprintf('%s%02d:%02d', $sign, intdiv($abs, 3600), intdiv($abs % 3600, 60));

        return new self($name ?? 'utc' . $tz, [[PHP_INT_MIN, $offsetSeconds]], $tz);
    }

    /**
     * The zone used when none is given. Vietnam unless changed with setDefault().
     */
    public static function default(): self
    {
        return self::$default ??= self::vietnam();
    }

    public static function setDefault(?self $zone): void
    {
        self::$default = $zone;
    }

    /**
     * UTC offset in seconds in force on the given civil date (Julian Day Number).
     */
    public function offsetAt(int $jdn): int
    {
        $offset = $this->periods[0][1];
        foreach ($this->periods as [$from, $value]) {
            if ($jdn >= $from) {
                $offset = $value;
            }
        }

        return $offset;
    }

    /**
     * The time zone dates are shown in when the caller gives none.
     */
    public function timezone(): DateTimeZone
    {
        return new DateTimeZone($this->timezone);
    }

    /**
     * Stable identifier of the rules, used as a cache key.
     */
    public function id(): string
    {
        return $this->name . ':' . json_encode($this->periods);
    }
}
