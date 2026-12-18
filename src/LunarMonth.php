<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar;

use LucNham\LunarCalendar\Astronomy\JulianDay;

/**
 * One month of a lunar year.
 */
final class LunarMonth
{
    /**
     * @internal Use LunarYear::of(...)->month(...)
     */
    public function __construct(
        public readonly int $year,
        public readonly int $number,
        public readonly bool $isLeap,
        public readonly int $days,
        public readonly int $firstJdn,
        public readonly CalendarZone $zone,
    ) {
    }

    /**
     * Whether the month has 30 days (tháng đủ) rather than 29 (tháng thiếu).
     */
    public function isLong(): bool
    {
        return $this->days === 30;
    }

    public function firstDay(): LunarDate
    {
        return LunarDate::of($this->year, $this->number, 1, $this->isLeap, zone: $this->zone);
    }

    public function lastDay(): LunarDate
    {
        return LunarDate::of($this->year, $this->number, $this->days, $this->isLeap, zone: $this->zone);
    }

    /**
     * Gregorian date of the first day, as 'Y-m-d'.
     */
    public function firstGregorianDate(): string
    {
        [$y, $m, $d] = JulianDay::toDate($this->firstJdn);

        return sprintf('%04d-%02d-%02d', $y, $m, $d);
    }
}
