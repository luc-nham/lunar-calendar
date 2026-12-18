<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Calendar;

use LucNham\LunarCalendar\Astronomy\JulianDay;
use LucNham\LunarCalendar\Astronomy\Moon;
use LucNham\LunarCalendar\Astronomy\Sun;
use LucNham\LunarCalendar\CalendarZone;
use LucNham\LunarCalendar\Exceptions\OutOfRangeException;
use LucNham\LunarCalendar\LunarMonth;
use LucNham\LunarCalendar\LunarYear;

/**
 * Lunisolar calendar rules (the rules shared by the Vietnamese and Chinese calendars since 1645):
 *
 *  1. A day runs from midnight to midnight at the calendar zone's meridian.
 *  2. A month begins on the day that contains a New Moon.
 *  3. The month containing the December solstice is month 11.
 *  4. If 13 months lie between two consecutive months 11 (a "sui"), the first of them that
 *     contains no principal solar term (trung khí, solar longitude a multiple of 30 degrees) is a
 *     leap month and takes the number of the month before it.
 *
 * Results are cached per zone and year.
 *
 * @internal
 */
final class Engine
{
    /** @var array<string, self> */
    private static array $instances = [];

    /** @var array<int, list<array{int, int, bool}>> sui => list of [first JDN, number, leap] */
    private array $suis = [];

    /** @var array<int, LunarYear> */
    private array $years = [];

    private function __construct(private readonly CalendarZone $zone)
    {
    }

    public static function for(CalendarZone $zone): self
    {
        $id = $zone->id();
        if (isset(self::$instances[$id])) {
            return self::$instances[$id];
        }
        if (count(self::$instances) >= 32) {
            unset(self::$instances[array_key_first(self::$instances)]);
        }

        return self::$instances[$id] = new self($zone);
    }

    public function year(int $year): LunarYear
    {
        if ($year < LunarYear::MIN || $year > LunarYear::MAX) {
            throw new OutOfRangeException(sprintf(
                'Lunar year must be between %d and %d, %d given.',
                LunarYear::MIN,
                LunarYear::MAX,
                $year,
            ));
        }

        if (isset($this->years[$year])) {
            return $this->years[$year];
        }

        // Months 1..10 come from the sui ending at the solstice of $year, months 11 and 12
        // (and a leap 11 or 12) from the next one.
        $months = [...array_slice($this->sui($year), 0, -1), ...$this->sui($year + 1)];
        $start = $end = null;
        foreach ($months as $i => [, $number, $leap]) {
            if ($number === 1 && !$leap) {
                if ($start === null) {
                    $start = $i;
                } else {
                    $end = $i;
                    break;
                }
            }
        }

        if ($start === null || $end === null) {
            throw new \LogicException("Unable to find New Year of {$year}."); // unreachable
        }

        $list = [];
        for ($i = $start; $i < $end; $i++) {
            [$first, $number, $leap] = $months[$i];
            $list[] = new LunarMonth($year, $number, $leap, $months[$i + 1][0] - $first, $first, $this->zone);
        }

        if (count($this->years) >= 256) {
            unset($this->years[array_key_first($this->years)]);
        }

        return $this->years[$year] = new LunarYear($year, $list, $this->zone);
    }

    /**
     * Lunar year and month containing a civil date.
     *
     * @return array{LunarYear, LunarMonth}
     */
    public function locate(int $jdn): array
    {
        [$gregorianYear] = JulianDay::toDate($jdn);
        if ($gregorianYear === LunarYear::MAX + 1) {
            $year = $this->year(LunarYear::MAX);
            $last = $year->months[count($year->months) - 1];
            if ($jdn >= $last->firstJdn + $last->days) {
                throw new OutOfRangeException(sprintf(
                    'Lunar year must be between %d and %d, %d given.',
                    LunarYear::MIN,
                    LunarYear::MAX,
                    LunarYear::MAX + 1,
                ));
            }
        } else {
            $year = $this->year($gregorianYear);
            if ($jdn < $year->months[0]->firstJdn) {
                $year = $this->year($gregorianYear - 1);
            }
        }

        foreach ($year->months as $month) {
            if ($jdn < $month->firstJdn + $month->days) {
                return [$year, $month];
            }
        }

        throw new \LogicException("Unable to locate JDN {$jdn}."); // unreachable
    }

    /**
     * Months from month 11 of ($year - 1) up to and including month 11 of $year (the latter is
     * an end marker, also the first entry of the next sui).
     *
     * @return list<array{int, int, bool}>
     */
    private function sui(int $year): array
    {
        if (isset($this->suis[$year])) {
            return $this->suis[$year];
        }

        $k0 = $this->month11($year - 1);
        $k1 = $this->month11($year);
        $starts = [];
        for ($k = $k0; $k <= $k1 + 1; $k++) {
            $starts[] = $this->localJdn(Moon::newMoon($k));
        }

        $count = $k1 - $k0;
        $leapIndex = null;
        if ($count === 13) {
            for ($i = 1; $i < 13; $i++) {
                if (!$this->hasPrincipalTerm($starts[$i], $starts[$i + 1])) {
                    $leapIndex = $i;
                    break;
                }
            }
        }

        $months = [];
        $number = 11;
        for ($i = 0; $i < $count; $i++) {
            $leap = $i === $leapIndex;
            if ($i > 0 && !$leap) {
                $number = $number % 12 + 1;
            }
            $months[] = [$starts[$i], $number, $leap];
        }
        // End marker: month 11 of $year, which is also the first month of the next sui.
        $months[] = [$starts[$count], 11, false];

        if (count($this->suis) >= 256) {
            unset($this->suis[array_key_first($this->suis)]);
        }

        return $this->suis[$year] = $months;
    }

    /**
     * Lunation number of month 11 (the month containing the December solstice) of a year.
     */
    private function month11(int $year): int
    {
        $solstice = $this->localJdn(Sun::timeOfLongitudeInYear(270.0, $year));
        $k = Moon::lunationAtOrBefore($this->midnightUt($solstice + 1));
        while ($this->localJdn(Moon::newMoon($k)) > $solstice) {
            $k--;
        }
        while ($this->localJdn(Moon::newMoon($k + 1)) <= $solstice) {
            $k++;
        }

        return $k;
    }

    /**
     * Whether a principal term (solar longitude multiple of 30 degrees) falls on a civil date in
     * [$first, $next).
     */
    private function hasPrincipalTerm(int $first, int $next): bool
    {
        $a = (int) floor(Sun::apparentLongitudeUt($this->midnightUt($first)) / 30.0);
        $b = (int) floor(Sun::apparentLongitudeUt($this->midnightUt($next)) / 30.0);

        return $a !== $b;
    }

    /**
     * Civil date (JDN) at the calendar meridian of an instant (JD, UT).
     */
    public function localJdn(float $jd): int
    {
        $offset = $this->zone->offsetAt((int) floor($jd + 0.5));
        $jdn = (int) floor($jd + 0.5 + $offset / 86400.0);

        while ($jd < $this->midnightUt($jdn)) {
            $jdn--;
        }
        while ($jd >= $this->midnightUt($jdn + 1)) {
            $jdn++;
        }

        return $jdn;
    }

    /**
     * Instant (JD, UT) of the midnight starting a civil date at the calendar meridian.
     */
    public function midnightUt(int $jdn): float
    {
        return $jdn - 0.5 - $this->zone->offsetAt($jdn) / 86400.0;
    }
}
