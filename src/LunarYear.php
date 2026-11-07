<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar;

use LucNham\LunarCalendar\Calendar\Engine;
use LucNham\LunarCalendar\Exceptions\InvalidLunarDateException;

/**
 * A lunar year from its New Year's day (Tết) to the day before the next one.
 */
final class LunarYear
{
    public const MIN = 1000;
    public const MAX = 2999;

    /**
     * @internal Use LunarYear::of()
     *
     * @param list<LunarMonth> $months
     */
    public function __construct(
        public readonly int $year,
        public readonly array $months,
        public readonly CalendarZone $zone,
    ) {
    }

    public static function of(int $year, ?CalendarZone $zone = null): self
    {
        return Engine::for($zone ?? CalendarZone::default())->year($year);
    }

    /**
     * Number of the leap month (tháng nhuận), or null when the year has 12 months.
     */
    public function leapMonth(): ?int
    {
        foreach ($this->months as $month) {
            if ($month->isLeap) {
                return $month->number;
            }
        }

        return null;
    }

    public function isLeap(): bool
    {
        return count($this->months) === 13;
    }

    public function days(): int
    {
        return array_sum(array_map(static fn (LunarMonth $m) => $m->days, $this->months));
    }

    public function month(int $number, bool $leap = false): LunarMonth
    {
        foreach ($this->months as $month) {
            if ($month->number === $number && $month->isLeap === $leap) {
                return $month;
            }
        }

        throw new InvalidLunarDateException($leap
            ? "Lunar year {$this->year} has no leap month {$number}."
            : "Lunar month must be between 1 and 12, {$number} given.");
    }

    /**
     * New Year's day (mùng 1 Tết).
     */
    public function newYear(): LunarDate
    {
        return $this->months[0]->firstDay();
    }
}
