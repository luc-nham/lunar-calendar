<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use LucNham\LunarCalendar\Astronomy\JulianDay;
use LucNham\LunarCalendar\Calendar\Instant;
use LucNham\LunarCalendar\Enums\Branch;
use LucNham\LunarCalendar\Enums\DayStart;
use LucNham\LunarCalendar\Enums\SolarTerm;
use LucNham\LunarCalendar\Enums\Stem;
use LucNham\LunarCalendar\Enums\TermBoundary;

/**
 * A moment in the solar term calendar (lịch tiết khí), the calendar of Tứ trụ, Lục Nhâm, Kỳ môn:
 *
 * - the year begins at Lập xuân (not at Tết),
 * - the month begins at each sectional term (tiết: Lập xuân, Kinh trập, Thanh minh, ...),
 *   month 1 is Dần (Lập xuân to Kinh trập) ... month 11 is Tý (Đại tuyết), month 12 is Sửu (Tiểu hàn),
 * - the day begins at 00:00 or 23:00 (DayStart),
 * - the month and year change at the exact instant of the term, or from the start of that day
 *   (TermBoundary).
 *
 * The lunar calendar's can chi (LunarDate::sexagenary()) is unchanged and follows other rules.
 *
 *     $d = SolarTermDate::fromGregorian('2026-02-04 03:30');   // after Lập xuân 2026 (03:01 +07:00)
 *     $d->year; $d->month;                                     // 2026, 1
 *     echo $d->sexagenary()->year;                             // Bính Ngọ
 *     echo $d->sexagenary()->month;                            // Canh Dần
 *
 * Day and hour are read on the wall clock of the moment's time zone; year and month depend only on
 * the instant (with TermBoundary::Exact).
 */
final class SolarTermDate implements \JsonSerializable
{
    /**
     * Year of the solar term calendar: the Gregorian year of the Lập xuân that began it.
     */
    public readonly int $year;

    /**
     * Month number 1 (Dần, from Lập xuân) .. 12 (Sửu, from Tiểu hàn).
     */
    public readonly int $month;

    private function __construct(
        private readonly DateTimeImmutable $dateTime,
        private readonly SolarTermMoment $sectional,
        private readonly SolarTermMoment $current,
        public readonly TermBoundary $termBoundary,
        public readonly DayStart $dayStart,
    ) {
        $this->month = intdiv(($sectional->term->value + 3) % 24, 2) + 1;
        $this->year = (int) $sectional->start->format('Y') - ($this->month === 12 ? 1 : 0);
    }

    // ---------------------------------------------------------------- creation

    /**
     * From a moment: a DateTimeInterface, a LunarDate, a Unix timestamp or a date string ('now'
     * by default). When $timezone is given the moment is converted to it (and strings without an
     * offset are read in it); otherwise DateTimeInterface and strings with an offset keep their own
     * time zone, and timestamps and bare strings use the default CalendarZone offset (+07:00).
     */
    public static function fromGregorian(
        DateTimeInterface|LunarDate|string|int $when = 'now',
        ?DateTimeZone $timezone = null,
        TermBoundary $termBoundary = TermBoundary::Exact,
        DayStart $dayStart = DayStart::Midnight,
    ): self {
        $dt = Instant::from($when, $timezone);
        $current = SolarTerm::at($dt);
        $sectional = $current->term->isPrincipal() ? $current->previous() : $current;

        if ($termBoundary === TermBoundary::StartOfDay) {
            $next = $sectional->next()->next();
            if ($dt >= self::startOfDay($next->start, $dayStart)) {
                $sectional = $next;
            }
        }

        return new self($dt, $sectional, $current, $termBoundary, $dayStart);
    }

    public static function now(
        ?DateTimeZone $timezone = null,
        TermBoundary $termBoundary = TermBoundary::Exact,
        DayStart $dayStart = DayStart::Midnight,
    ): self {
        return self::fromGregorian('now', $timezone, $termBoundary, $dayStart);
    }

    // ---------------------------------------------------------------- calendar info

    /**
     * Can chi of the year (from Lập xuân), month (from each tiết), day and hour.
     * With DayStart::Hour23, from 23:00 the day pillar is the next day's. The hour of Tý
     * (23:00-00:59) always takes the next day's stem from 23:00.
     */
    public function sexagenary(): Sexagenary
    {
        $hour = (int) $this->dateTime->format('G');
        $civilJdn = $this->civilJdn();
        $dayJdn = $this->jdn();
        $hourBranch = intdiv($hour + 1, 2) % 12;
        $ziDayStem = $civilJdn + 9 + ($hour >= 23 ? 1 : 0);

        return new Sexagenary(
            new StemBranch(Stem::at($this->year + 6), Branch::at($this->year + 8)),
            new StemBranch(Stem::at($this->year * 12 + $this->month + 3), Branch::at($this->month + 1)),
            new StemBranch(Stem::at($dayJdn + 9), Branch::at($dayJdn + 1)),
            new StemBranch(Stem::at(2 * $ziDayStem + $hourBranch), Branch::at($hourBranch)),
        );
    }

    /**
     * The sectional term (tiết) that began the current month, with its exact start.
     */
    public function sectionalTerm(): SolarTermMoment
    {
        return $this->sectional;
    }

    /**
     * The latest principal term (trung khí) that has begun, with its exact start. Independent of
     * TermBoundary.
     */
    public function principalTerm(): SolarTermMoment
    {
        return $this->current->term->isPrincipal() ? $this->current : $this->current->previous();
    }

    /**
     * The term (any of the 24) in effect at this exact instant.
     */
    public function solarTerm(): SolarTermMoment
    {
        return $this->current;
    }

    /**
     * Moment the current month (and, for month 1, the year) began, after TermBoundary is applied.
     */
    public function monthStart(): DateTimeImmutable
    {
        return $this->termBoundary === TermBoundary::Exact
            ? $this->sectional->start
            : self::startOfDay($this->sectional->start, $this->dayStart);
    }

    /**
     * Moment the next month begins, after TermBoundary is applied.
     */
    public function monthEnd(): DateTimeImmutable
    {
        $next = $this->sectional->next()->next();

        return $this->termBoundary === TermBoundary::Exact
            ? $next->start
            : self::startOfDay($next->start, $this->dayStart);
    }

    /**
     * Day of the month, 1 on the day (per DayStart) the sectional term begins.
     */
    public function dayOfMonth(): int
    {
        return $this->jdn() - self::dayJdn($this->sectional->start, $this->dayStart) + 1;
    }

    /**
     * Apparent geocentric longitude of the Sun at this moment, degrees [0, 360).
     */
    public function solarLongitude(): float
    {
        return SolarTerm::longitudeAt($this->dateTime);
    }

    /**
     * Julian Day Number of the day of this calendar (with DayStart::Hour23, from 23:00 the next
     * civil day's number).
     */
    public function jdn(): int
    {
        return self::dayJdn($this->dateTime, $this->dayStart);
    }

    public function toDateTime(?DateTimeZone $timezone = null): DateTimeImmutable
    {
        return $timezone ? $this->dateTime->setTimezone($timezone) : $this->dateTime;
    }

    public function getTimestamp(): int
    {
        return $this->dateTime->getTimestamp();
    }

    /**
     * @return array{year: int, month: int, sexagenary: array{year: string, month: string, day: string, hour: string}, term: array{term: string, name: string, start: string}, sectional_term: array{term: string, name: string, start: string}, principal_term: array{term: string, name: string, start: string}, month_start: string, day_of_month: int, gregorian: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'year' => $this->year,
            'month' => $this->month,
            'sexagenary' => $this->sexagenary()->jsonSerialize(),
            'term' => $this->current->jsonSerialize(),
            'sectional_term' => $this->sectional->jsonSerialize(),
            'principal_term' => $this->principalTerm()->jsonSerialize(),
            'month_start' => $this->monthStart()->format(DATE_ATOM),
            'day_of_month' => $this->dayOfMonth(),
            'gregorian' => $this->dateTime->format(DATE_ATOM),
        ];
    }

    // ---------------------------------------------------------------- internals

    private function civilJdn(): int
    {
        return JulianDay::fromDate(
            (int) $this->dateTime->format('Y'),
            (int) $this->dateTime->format('n'),
            (int) $this->dateTime->format('j'),
        );
    }

    private static function dayJdn(DateTimeImmutable $dt, DayStart $dayStart): int
    {
        $jdn = JulianDay::fromDate((int) $dt->format('Y'), (int) $dt->format('n'), (int) $dt->format('j'));

        return $dayStart === DayStart::Hour23 && (int) $dt->format('G') >= 23 ? $jdn + 1 : $jdn;
    }

    /**
     * Start (00:00 or 23:00 on the wall clock of $dt's time zone) of the day containing $dt.
     */
    private static function startOfDay(DateTimeImmutable $dt, DayStart $dayStart): DateTimeImmutable
    {
        if ($dayStart === DayStart::Midnight) {
            return $dt->setTime(0, 0);
        }

        return (int) $dt->format('G') >= 23 ? $dt->setTime(23, 0) : $dt->modify('-1 day')->setTime(23, 0);
    }
}
