<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar;

use LucNham\LunarCalendar\Calendar\Labels;
use LucNham\LunarCalendar\Enums\Branch;
use LucNham\LunarCalendar\Enums\Stem;

/**
 * Sexagenary (can chi) names of a lunar date's year, month, day and hour.
 *
 * Conventions of LunarDate::sexagenary() (for the solar term calendar see SolarTermDate):
 * the year changes at Tết, the month at the start of the lunar month, the day at
 * midnight. The hour of Tý runs 23:00-00:59; from 23:00 its stem already follows the next day.
 */
final class Sexagenary implements \JsonSerializable
{
    public function __construct(
        public readonly StemBranch $year,
        public readonly StemBranch $month,
        public readonly StemBranch $day,
        public readonly StemBranch $hour,
    ) {
    }

    /**
     * @internal Use LunarDate::sexagenary()
     */
    public static function compute(int $year, int $month, int $jdn, int $hour): self
    {
        $dayStem = $jdn + 9;
        $hourBranch = intdiv($hour + 1, 2) % 12;
        $ziDayStem = $hour >= 23 ? $dayStem + 1 : $dayStem;

        return new self(
            new StemBranch(Stem::at($year + 6), Branch::at($year + 8)),
            new StemBranch(Stem::at($year * 12 + $month + 3), Branch::at($month + 1)),
            new StemBranch(Stem::at($dayStem), Branch::at($jdn + 1)),
            new StemBranch(Stem::at(2 * $ziDayStem + $hourBranch), Branch::at($hourBranch)),
        );
    }

    /**
     * e.g. "Giờ Giáp Tý, ngày Ất Sửu, tháng Bính Dần, năm Giáp Thìn".
     */
    public function describe(string $locale = 'vi'): string
    {
        $base = Labels::baseLocale($locale);
        if ($base === 'zh') {
            return sprintf('%s年 %s月 %s日 %s时', $this->year->label($locale), $this->month->label($locale), $this->day->label($locale), $this->hour->label($locale));
        }
        if ($base === 'en') {
            return sprintf('Hour %s, day %s, month %s, year %s', $this->hour->label($locale), $this->day->label($locale), $this->month->label($locale), $this->year->label($locale));
        }

        return sprintf('Giờ %s, ngày %s, tháng %s, năm %s', $this->hour, $this->day, $this->month, $this->year);
    }

    /**
     * @return array{year: string, month: string, day: string, hour: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'year' => $this->year->label(),
            'month' => $this->month->label(),
            'day' => $this->day->label(),
            'hour' => $this->hour->label(),
        ];
    }
}
