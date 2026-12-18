<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Enums;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use LucNham\LunarCalendar\Astronomy\JulianDay;
use LucNham\LunarCalendar\Astronomy\Sun;
use LucNham\LunarCalendar\Calendar\Instant;
use LucNham\LunarCalendar\Calendar\Labels;
use LucNham\LunarCalendar\CalendarZone;
use LucNham\LunarCalendar\LunarDate;
use LucNham\LunarCalendar\SolarTermMoment;

/**
 * The 24 solar terms (tiết khí). The value is the solar longitude divided by 15,
 * so XuanPhan (0 degrees) = 0 ... KinhTrap (345 degrees) = 23.
 */
enum SolarTerm: int
{
    case XuanPhan = 0;
    case ThanhMinh = 1;
    case CocVu = 2;
    case LapHa = 3;
    case TieuMan = 4;
    case MangChung = 5;
    case HaChi = 6;
    case TieuThu = 7;
    case DaiThu = 8;
    case LapThu = 9;
    case XuThu = 10;
    case BachLo = 11;
    case ThuPhan = 12;
    case HanLo = 13;
    case SuongGiang = 14;
    case LapDong = 15;
    case TieuTuyet = 16;
    case DaiTuyet = 17;
    case DongChi = 18;
    case TieuHan = 19;
    case DaiHan = 20;
    case LapXuan = 21;
    case VuThuy = 22;
    case KinhTrap = 23;

    /**
     * Apparent solar longitude at the start of the term, in degrees.
     */
    public function longitude(): float
    {
        return $this->value * 15.0;
    }

    /**
     * Principal terms (trung khí) are at multiples of 30 degrees; they decide leap months.
     */
    public function isPrincipal(): bool
    {
        return $this->value % 2 === 0;
    }

    public function label(string $locale = 'vi'): string
    {
        return Labels::get(Labels::SOLAR_TERMS, $this->value, $locale);
    }

    public function next(): self
    {
        return self::from(($this->value + 1) % 24);
    }

    public function previous(): self
    {
        return self::from(($this->value + 23) % 24);
    }

    public static function fromLongitude(float $longitude): self
    {
        return self::from(((int) floor(Sun::normalize($longitude) / 15.0)) % 24);
    }

    /**
     * Moment the term begins in a Gregorian year.
     */
    public function in(int $year, ?DateTimeZone $timezone = null): DateTimeImmutable
    {
        return self::toDateTime(Sun::timeOfLongitudeInYear($this->longitude(), $year), $timezone);
    }

    /**
     * The term in effect at a moment ('now' by default).
     */
    public static function at(
        DateTimeInterface|LunarDate|string|int $when = 'now',
        ?DateTimeZone $timezone = null,
    ): SolarTermMoment {
        $instant = Instant::from($when, $timezone);
        $timezone = $instant->getTimezone();

        $ts = $instant->getTimestamp();
        $jd = JulianDay::fromUnix($ts);
        $longitude = Sun::apparentLongitudeUt($jd);
        $term = self::fromLongitude($longitude);
        $behind = Sun::normalize($longitude - $term->longitude());
        $start = Sun::timeOfLongitude($term->longitude(), $jd - $behind / 0.9856);
        $startTs = JulianDay::toUnix($start);

        if ($startTs > $ts) {
            $term = $term->previous();
            $startTs = JulianDay::toUnix(Sun::timeOfLongitude($term->longitude(), $jd - 15.0));
        } else {
            $next = $term->next();
            $ahead = Sun::normalize($next->longitude() - $longitude);
            if ($ahead < 0.01) {
                $nextStartTs = JulianDay::toUnix(Sun::timeOfLongitude($next->longitude(), $jd + $ahead / 0.9856));
                if ($nextStartTs <= $ts) {
                    $term = $next;
                    $startTs = $nextStartTs;
                }
            }
        }

        return new SolarTermMoment($term, (new DateTimeImmutable('@' . $startTs))->setTimezone($timezone));
    }

    /**
     * Apparent geocentric longitude of the Sun, in degrees [0, 360), at a moment ('now' by default).
     * Accepts the same inputs as at(); fractions of a second in a DateTimeInterface are kept.
     *
     *     SolarTerm::longitudeAt('2026-02-04 03:01:43');   // ~315.0 (Lập xuân)
     */
    public static function longitudeAt(
        DateTimeInterface|LunarDate|string|int $when = 'now',
        ?DateTimeZone $timezone = null,
    ): float {
        return Sun::apparentLongitudeUt(JulianDay::fromUnix(Instant::unix(Instant::from($when, $timezone))));
    }

    /**
     * All 24 terms that begin in a Gregorian year, in chronological order (TieuHan first).
     *
     * @return list<SolarTermMoment>
     */
    public static function forYear(int $year, ?DateTimeZone $timezone = null): array
    {
        $timezone ??= CalendarZone::default()->timezone();
        $list = [];
        foreach (self::cases() as $term) {
            $list[] = new SolarTermMoment($term, $term->in($year, $timezone));
        }
        usort($list, static fn (SolarTermMoment $a, SolarTermMoment $b) => $a->start <=> $b->start);

        return $list;
    }

    private static function toDateTime(float $jd, ?DateTimeZone $timezone): DateTimeImmutable
    {
        return (new DateTimeImmutable('@' . JulianDay::toUnix($jd)))
            ->setTimezone($timezone ?? CalendarZone::default()->timezone());
    }
}
