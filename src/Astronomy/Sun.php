<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Astronomy;

/**
 * Apparent geocentric longitude of the Sun.
 *
 * J. Meeus, "Astronomical Algorithms" (2nd ed.):
 * - ch. 32: Earth heliocentric position from VSOP87D (Appendix III truncation),
 * - ch. 25: conversion to FK5 (-0.09033"), aberration (-20.4898" / R),
 * - ch. 22: nutation in longitude (IAU 1980, 63 terms).
 * Accuracy is about 1" against the full theory, i.e. solar terms to within ~30 seconds of time.
 */
final class Sun
{
    /**
     * Apparent longitude of the Sun in degrees [0, 360) at a Julian Ephemeris Day (TT).
     */
    public static function apparentLongitude(float $jde): float
    {
        $tau = ($jde - 2451545.0) / 365250.0;
        $l = self::series(Vsop87Earth::L, $tau);
        $r = self::series(Vsop87Earth::R, $tau);

        $lambda = rad2deg($l) + 180.0;
        $lambda += -0.09033 / 3600.0;
        $lambda += Nutation::longitude($jde);
        $lambda += -20.4898 / 3600.0 / $r;

        return self::normalize($lambda);
    }

    /**
     * Apparent longitude of the Sun at a Julian Date in UT.
     */
    public static function apparentLongitudeUt(float $jd): float
    {
        return self::apparentLongitude($jd + DeltaT::days($jd));
    }

    /**
     * Instant (Julian Date, UT) when the Sun reaches the given apparent longitude, searching near
     * the given UT estimate (must be within about +-15 days of the solution).
     */
    public static function timeOfLongitude(float $longitude, float $estimateUt): float
    {
        $jde = $estimateUt + DeltaT::days($estimateUt);
        for ($i = 0; $i < 20; $i++) {
            $diff = self::normalize($longitude - self::apparentLongitude($jde) + 180.0) - 180.0;
            // Meeus ch. 27: the Sun moves about 360 / 365.2422 degrees per day.
            $step = $diff * 365.2422 / 360.0;
            $jde += $step;
            if (abs($step) < 1e-9) {
                break;
            }
        }

        return $jde - DeltaT::days($jde);
    }

    /**
     * Instant (JD, UT) the Sun reaches $longitude in the given Gregorian year.
     */
    public static function timeOfLongitudeInYear(float $longitude, int $year): float
    {
        // Rough date: March equinox is around day 80; the Sun moves ~0.9856 deg/day.
        $days = 79.0 + self::normalize($longitude) / 0.9856;
        if ($days > 365.0) {
            $days -= 365.2422;
        }
        $yearStart = JulianDay::fromDate($year, 1, 1) - 0.5;
        $nextYearStart = JulianDay::fromDate($year + 1, 1, 1) - 0.5;
        $jd = self::timeOfLongitude($longitude, $yearStart + $days);

        if ($jd < $yearStart) {
            $jd = self::timeOfLongitude($longitude, $jd + 365.2422);
        } elseif ($jd >= $nextYearStart) {
            $jd = self::timeOfLongitude($longitude, $jd - 365.2422);
        }

        return $jd;
    }

    /**
     * @param list<list<array{float, float, float}>> $series
     */
    private static function series(array $series, float $tau): float
    {
        $sum = 0.0;
        $power = 1.0;
        foreach ($series as $terms) {
            $s = 0.0;
            foreach ($terms as [$a, $b, $c]) {
                $s += $a * cos($b + $c * $tau);
            }
            $sum += $s * $power;
            $power *= $tau;
        }

        return $sum / 1e8;
    }

    public static function normalize(float $deg): float
    {
        $deg = fmod($deg, 360.0);

        return $deg < 0 ? $deg + 360.0 : $deg;
    }
}
