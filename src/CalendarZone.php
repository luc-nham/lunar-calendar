<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar;

use DateTimeZone;
use LucNham\LunarCalendar\Astronomy\JulianDay;
use LucNham\LunarCalendar\Exceptions\OutOfRangeException;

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
    public const MIN_OFFSET = -43200; // -12:00
    public const MAX_OFFSET = 50400;  // +14:00

    private static ?self $default = null;

    /**
     * @param non-empty-list<array{int, int}> $periods [first JDN, UTC offset in seconds], ascending
     */
    private function __construct(
        public readonly string $name,
        private readonly array $periods,
    ) {
    }

    /**
     * Vietnamese calendar, UTC+7 for every year (the convention of current Vietnamese almanacs).
     */
    public static function vietnam(): self
    {
        return new self('vietnam', [[PHP_INT_MIN, 25200]]);
    }

    /**
     * Vietnamese calendar with the historical State / North Vietnam meridian: UTC+8 until
     * 1967-12-31, UTC+7 from 1968-01-01 (effective date of Decision 121-CP, signed 1967-08-08).
     * It differs from vietnam() in a few years before 1968.
     */
    public static function vietnamHistorical(): self
    {
        return new self(
            'vietnam-historical',
            [[PHP_INT_MIN, 28800], [JulianDay::fromDate(1968, 1, 1), 25200]],
        );
    }

    /**
     * Chinese calendar, UTC+8.
     */
    public static function china(): self
    {
        return new self('china', [[PHP_INT_MIN, 28800]]);
    }

    /**
     * A calendar computed for an arbitrary fixed UTC offset (from -43200 / -12:00 to 50400 / +14:00).
     */
    public static function fixed(int $offsetSeconds, ?string $name = null): self
    {
        if ($offsetSeconds < self::MIN_OFFSET || $offsetSeconds > self::MAX_OFFSET) {
            throw new OutOfRangeException(sprintf(
                'UTC offset must be between %d (-12:00) and %d (+14:00) seconds, %d given.',
                self::MIN_OFFSET,
                self::MAX_OFFSET,
                $offsetSeconds,
            ));
        }

        $tz = self::formatOffset($offsetSeconds);

        return new self($name ?? 'utc' . $tz, [[PHP_INT_MIN, $offsetSeconds]]);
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
     * Whether this zone's UTC offset changes across historical periods.
     */
    public function hasVariableOffset(): bool
    {
        return count($this->periods) > 1;
    }

    /**
     * The fixed-offset time zone dates are shown in when the caller gives none.
     * When $jdn is given, uses the meridian offset in force on that civil date.
     */
    public function timezone(?int $jdn = null): DateTimeZone
    {
        $offset = $jdn !== null
            ? $this->offsetAt($jdn)
            : $this->periods[array_key_last($this->periods)][1];

        return new DateTimeZone(self::formatOffset($offset));
    }

    /**
     * Stable identifier of the rules, used as a cache key.
     */
    public function id(): string
    {
        return $this->name . ':' . json_encode($this->periods);
    }

    private static function formatOffset(int $offsetSeconds): string
    {
        $sign = $offsetSeconds < 0 ? '-' : '+';
        $abs = abs($offsetSeconds);
        $hours = intdiv($abs, 3600);
        $minutes = intdiv($abs % 3600, 60);
        $seconds = $abs % 60;

        return $seconds === 0
            ? sprintf('%s%02d:%02d', $sign, $hours, $minutes)
            : sprintf('%s%02d:%02d:%02d', $sign, $hours, $minutes, $seconds);
    }
}
