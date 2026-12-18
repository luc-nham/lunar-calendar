<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use LucNham\LunarCalendar\Astronomy\JulianDay;
use LucNham\LunarCalendar\Calendar\Engine;
use LucNham\LunarCalendar\Calendar\Formatter;
use LucNham\LunarCalendar\Enums\SolarTerm;
use LucNham\LunarCalendar\Exceptions\InvalidFormatException;
use LucNham\LunarCalendar\Exceptions\InvalidLunarDateException;

/**
 * An immutable lunar (âm lịch) date with a time of day.
 *
 * A lunar date is the calendar's name for a civil day: 2025-01-29 (Gregorian) IS 01/01/2025
 * (lunar) wherever you are. The time zone only says how "now" and the time of day are read and
 * shown; the calendar itself is computed for its CalendarZone (Vietnam, UTC+7, by default).
 *
 *     LunarDate::fromGregorian('2025-01-29')->format('d/m/Y');   // "01/01/2025"
 *     LunarDate::of(2025, 6, 1, leap: true)->toDateTime();       // 2025-07-25 00:00
 *     LunarDate::parse('15/08/2025')->sexagenary()->year;        // Ất Tị
 */
final class LunarDate implements \Stringable, \JsonSerializable
{
    public readonly int $year;
    public readonly int $month;
    public readonly bool $isLeapMonth;
    public readonly int $hour;
    public readonly int $minute;
    public readonly int $second;

    private function __construct(
        private readonly LunarMonth $lunarMonth,
        public readonly int $day,
        private readonly DateTimeImmutable $dateTime,
    ) {
        $this->year = $lunarMonth->year;
        $this->month = $lunarMonth->number;
        $this->isLeapMonth = $lunarMonth->isLeap;
        $this->hour = (int) $dateTime->format('G');
        $this->minute = (int) $dateTime->format('i');
        $this->second = (int) $dateTime->format('s');
    }

    // ---------------------------------------------------------------- creation

    /**
     * From a Gregorian date: a DateTimeInterface, a string understood by DateTime, or a Unix
     * timestamp. When $timezone is given, the instant is converted to (or interpreted in) $timezone
     * before reading its civil date. When omitted, DateTimeInterface and strings with an explicit
     * offset keep their own time zone, and bare strings/timestamps default to the calendar zone's
     * offset (+07:00 for Vietnam).
     */
    public static function fromGregorian(
        DateTimeInterface|string|int $date = 'now',
        ?DateTimeZone $timezone = null,
        ?CalendarZone $zone = null,
    ): self {
        $zone ??= CalendarZone::default();

        try {
            $dt = match (true) {
                $date instanceof DateTimeInterface => $timezone !== null
                    ? DateTimeImmutable::createFromInterface($date)->setTimezone($timezone)
                    : DateTimeImmutable::createFromInterface($date),
                is_int($date) => self::dateTimeFromTimestamp($date, $timezone, $zone),
                default => self::dateTimeFromString($date, $timezone, $zone),
            };
        } catch (\Exception $e) {
            $repr = $date instanceof DateTimeInterface ? $date->format(DATE_ATOM) : (string) $date;
            throw new InvalidFormatException("Invalid Gregorian date: \"{$repr}\".", 0, $e);
        }

        $jdn = JulianDay::fromDate((int) $dt->format('Y'), (int) $dt->format('n'), (int) $dt->format('j'));
        [, $month] = Engine::for($zone)->locate($jdn);

        return new self($month, $jdn - $month->firstJdn + 1, $dt);
    }

    public static function now(?DateTimeZone $timezone = null, ?CalendarZone $zone = null): self
    {
        return self::fromGregorian('now', $timezone, $zone);
    }

    /**
     * From lunar components. Throws InvalidLunarDateException when the date does not exist.
     */
    public static function of(
        int $year,
        int $month,
        int $day,
        bool $leap = false,
        int $hour = 0,
        int $minute = 0,
        int $second = 0,
        ?DateTimeZone $timezone = null,
        ?CalendarZone $zone = null,
    ): self {
        $zone ??= CalendarZone::default();
        $lunarMonth = LunarYear::of($year, $zone)->month($month, $leap);

        if ($day < 1 || $day > $lunarMonth->days) {
            throw new InvalidLunarDateException(sprintf(
                'Lunar month %d%s/%d has %d days, day %d given.',
                $month,
                $leap ? '+' : '',
                $year,
                $lunarMonth->days,
                $day,
            ));
        }
        if ($hour < 0 || $hour > 23 || $minute < 0 || $minute > 59 || $second < 0 || $second > 59) {
            throw new InvalidLunarDateException(sprintf('Invalid time %02d:%02d:%02d.', $hour, $minute, $second));
        }

        $jdn = $lunarMonth->firstJdn + $day - 1;
        [$y, $m, $d] = JulianDay::toDate($jdn);
        $dt = (new DateTimeImmutable('now', $timezone ?? $zone->timezone($jdn)))
            ->setDate($y, $m, $d)
            ->setTime($hour, $minute, $second);

        return new self($lunarMonth, $day, $dt);
    }

    /**
     * From a lunar date string:
     *
     *   "2025-06-01", "2025-06+-01" (leap month 6), "01/06/2025", "01/06+/2025",
     *   optionally followed by a time "10:30" or "10:30:15".
     *   "(+)", "[+]", "(nhuận)" or "nhuận" anywhere also marks the month as leap.
     */
    public static function parse(string $value, ?DateTimeZone $timezone = null, ?CalendarZone $zone = null): self
    {
        $text = trim($value);
        $count = 0;
        $cleaned = preg_replace(
            '/\(\+\)|\[\+\]|\(\s*(?:nhuận|nhuan)\s*\)|(?<!\p{L})(?:nhuận|nhuan)(?!\p{L})/ui',
            ' ',
            $text,
            -1,
            $count,
        );
        $leap = $count > 0;
        if ($leap) {
            $text = trim((string) preg_replace('/\s+/', ' ', (string) $cleaned));
            $text = (string) preg_replace('/\s*([\/-])\s*/', '$1', $text);
        }

        $time = '(?:(?:\s+|T)(\d{1,2}):(\d{2})(?::(\d{2}))?)?';
        if (preg_match('/^(-?\d{1,4})-(\d{1,2})(\+?)-(\d{1,2})' . $time . '$/', $text, $m)) {
            [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[4]];
            $leap = $leap || $m[3] === '+';
        } elseif (preg_match('#^(\d{1,2})/(\d{1,2})(\+?)/(-?\d{1,4})' . $time . '$#', $text, $m)) {
            [$d, $mo, $y] = [(int) $m[1], (int) $m[2], (int) $m[4]];
            $leap = $leap || $m[3] === '+';
        } else {
            throw new InvalidFormatException(
                "Invalid lunar date \"{$value}\", expected Y-m-d or d/m/Y (\"+\" after the month for a leap month)."
            );
        }

        return self::of(
            $y,
            $mo,
            $d,
            $leap,
            (int) ($m[5] ?? 0),
            (int) ($m[6] ?? 0),
            (int) ($m[7] ?? 0),
            $timezone,
            $zone,
        );
    }

    // ---------------------------------------------------------------- conversion

    /**
     * The Gregorian date and time, in the time zone the date was created with.
     */
    public function toDateTime(?DateTimeZone $timezone = null): DateTimeImmutable
    {
        return $timezone ? $this->dateTime->setTimezone($timezone) : $this->dateTime;
    }

    public function getTimestamp(): int
    {
        return $this->dateTime->getTimestamp();
    }

    /**
     * Tokens: d j m n Y y L t (lunar) + PHP time tokens; see Calendar\Formatter. "d/mL/Y" gives "01/06+/2025".
     */
    public function format(string $format = 'd/m/Y'): string
    {
        return Formatter::format($this, $format);
    }

    /**
     * ISO-like form "Y-mL-d", e.g. "2025-06+-01" for day 1 of leap month 6.
     */
    public function __toString(): string
    {
        return $this->format('Y-mL-d');
    }

    /**
     * @return array{year: int, month: int, day: int, leap: bool, gregorian: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'year' => $this->year,
            'month' => $this->month,
            'day' => $this->day,
            'leap' => $this->isLeapMonth,
            'gregorian' => $this->dateTime->format(DATE_ATOM),
        ];
    }

    // ---------------------------------------------------------------- calendar info

    public function sexagenary(): Sexagenary
    {
        return Sexagenary::compute($this->year, $this->month, $this->jdn(), $this->hour);
    }

    public function solarTerm(): SolarTermMoment
    {
        return SolarTerm::at($this->dateTime);
    }

    public function lunarMonth(): LunarMonth
    {
        return $this->lunarMonth;
    }

    public function lunarYear(): LunarYear
    {
        return LunarYear::of($this->year, $this->lunarMonth->zone);
    }

    public function daysInMonth(): int
    {
        return $this->lunarMonth->days;
    }

    public function zone(): CalendarZone
    {
        return $this->lunarMonth->zone;
    }

    /**
     * Julian Day Number of the civil day.
     */
    public function jdn(): int
    {
        return $this->lunarMonth->firstJdn + $this->day - 1;
    }

    // ---------------------------------------------------------------- arithmetic

    public function addDays(int $days): self
    {
        return self::fromGregorian($this->dateTime->modify(sprintf('%+d days', $days)), zone: $this->zone());
    }

    public function subDays(int $days): self
    {
        return $this->addDays(-$days);
    }

    /**
     * Moves by lunar months (a leap month counts as a month). The day is clamped to the length of
     * the target month, e.g. 30/1 + 1 month = 29/2 when month 2 has 29 days.
     */
    public function addMonths(int $months): self
    {
        $year = $this->lunarYear();
        $index = $months;
        foreach ($year->months as $i => $month) {
            if ($month->firstJdn === $this->lunarMonth->firstJdn) {
                $index += $i;
                break;
            }
        }

        while ($index < 0) {
            $year = LunarYear::of($year->year - 1, $this->zone());
            $index += count($year->months);
        }
        while ($index >= count($year->months)) {
            $index -= count($year->months);
            $year = LunarYear::of($year->year + 1, $this->zone());
        }

        return $this->withMonth($year->months[$index]);
    }

    public function subMonths(int $months): self
    {
        return $this->addMonths(-$months);
    }

    /**
     * Same month in another year; a leap month becomes the regular month of the same number when
     * the target year has no such leap month. The day is clamped to the month length.
     */
    public function addYears(int $years): self
    {
        $target = LunarYear::of($this->year + $years, $this->zone());
        $leap = $this->isLeapMonth && $target->leapMonth() === $this->month;

        return $this->withMonth($target->month($this->month, $leap));
    }

    public function subYears(int $years): self
    {
        return $this->addYears(-$years);
    }

    /**
     * Signed number of days from this date to $other.
     */
    public function diffInDays(self $other): int
    {
        return $other->jdn() - $this->jdn();
    }

    // ---------------------------------------------------------------- comparison

    public function isSameDay(self $other): bool
    {
        return $this->jdn() === $other->jdn();
    }

    public function compare(self $other): int
    {
        return $this->dateTime <=> $other->dateTime;
    }

    public function isBefore(self $other): bool
    {
        return $this->compare($other) < 0;
    }

    public function isAfter(self $other): bool
    {
        return $this->compare($other) > 0;
    }

    private function withMonth(LunarMonth $month): self
    {
        $day = min($this->day, $month->days);
        [$y, $m, $d] = JulianDay::toDate($month->firstJdn + $day - 1);

        return new self($month, $day, $this->dateTime->setDate($y, $m, $d));
    }

    private static function dateTimeFromTimestamp(
        int $timestamp,
        ?DateTimeZone $timezone,
        CalendarZone $zone,
    ): DateTimeImmutable {
        $tz = $timezone ?? $zone->timezone(Engine::for($zone)->localJdn(JulianDay::fromUnix($timestamp)));

        return (new DateTimeImmutable('@' . $timestamp))->setTimezone($tz);
    }

    private static function dateTimeFromString(
        string $date,
        ?DateTimeZone $timezone,
        CalendarZone $zone,
    ): DateTimeImmutable {
        if ($timezone !== null) {
            return (new DateTimeImmutable($date, $timezone))->setTimezone($timezone);
        }

        $fallbackTz = $zone->timezone();
        $dt = new DateTimeImmutable($date, $fallbackTz);
        if ($zone->hasVariableOffset() && $dt->getTimezone()->getName() === $fallbackTz->getName()) {
            $jdn = JulianDay::fromDate((int) $dt->format('Y'), (int) $dt->format('n'), (int) $dt->format('j'));
            $dateTz = $zone->timezone($jdn);
            if ($dateTz->getName() !== $fallbackTz->getName()) {
                $probe = new DateTimeImmutable($date, new DateTimeZone('UTC'));
                if ($probe->getTimezone()->getName() === 'UTC') {
                    return new DateTimeImmutable($date, $dateTz);
                }
            }
        }

        return $dt;
    }
}
