<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Astronomy;

/**
 * Delta T = TT - UT, in seconds.
 *
 * Polynomial expressions by F. Espenak & J. Meeus, "Five Millennium Canon of Solar Eclipses"
 * (NASA/TP-2006-214141), valid from -1999 to +3000.
 */
final class DeltaT
{
    public static function seconds(float $year): float
    {
        if ($year < -500 || $year >= 2150) {
            $u = ($year - 1820) / 100;

            return -20 + 32 * $u * $u;
        }

        if ($year < 500) {
            $u = $year / 100;

            return self::poly($u, [10583.6, -1014.41, 33.78311, -5.952053, -0.1798452, 0.022174192, 0.0090316521]);
        }

        if ($year < 1600) {
            $u = ($year - 1000) / 100;

            return self::poly($u, [1574.2, -556.01, 71.23472, 0.319781, -0.8503463, -0.005050998, 0.0083572073]);
        }

        if ($year < 1700) {
            $t = $year - 1600;

            return 120 - 0.9808 * $t - 0.01532 * $t ** 2 + $t ** 3 / 7129;
        }

        if ($year < 1800) {
            $t = $year - 1700;

            return 8.83 + 0.1603 * $t - 0.0059285 * $t ** 2 + 0.00013336 * $t ** 3 - $t ** 4 / 1174000;
        }

        if ($year < 1860) {
            $t = $year - 1800;

            return self::poly($t, [13.72, -0.332447, 0.0068612, 0.0041116, -0.00037436, 0.0000121272, -0.0000001699, 0.000000000875]);
        }

        if ($year < 1900) {
            $t = $year - 1860;

            return 7.62 + 0.5737 * $t - 0.251754 * $t ** 2 + 0.01680668 * $t ** 3
                - 0.0004473624 * $t ** 4 + $t ** 5 / 233174;
        }

        if ($year < 1920) {
            $t = $year - 1900;

            return self::poly($t, [-2.79, 1.494119, -0.0598939, 0.0061966, -0.000197]);
        }

        if ($year < 1941) {
            $t = $year - 1920;

            return self::poly($t, [21.20, 0.84493, -0.076100, 0.0020936]);
        }

        if ($year < 1961) {
            $t = $year - 1950;

            return 29.07 + 0.407 * $t - $t ** 2 / 233 + $t ** 3 / 2547;
        }

        if ($year < 1986) {
            $t = $year - 1975;

            return 45.45 + 1.067 * $t - $t ** 2 / 260 - $t ** 3 / 718;
        }

        if ($year < 2005) {
            $t = $year - 2000;

            return self::poly($t, [63.86, 0.3345, -0.060374, 0.0017275, 0.000651814, 0.00002373599]);
        }

        if ($year < 2050) {
            $t = $year - 2000;

            return 62.92 + 0.32217 * $t + 0.005589 * $t ** 2;
        }

        $u = ($year - 1820) / 100;

        return -20 + 32 * $u * $u - 0.5628 * (2150 - $year);
    }

    /**
     * Delta T in days for a Julian Date.
     */
    public static function days(float $jd): float
    {
        return self::seconds(JulianDay::decimalYear($jd)) / 86400.0;
    }

    /**
     * @param list<float> $c
     */
    private static function poly(float $x, array $c): float
    {
        $r = 0.0;
        for ($i = count($c) - 1; $i >= 0; $i--) {
            $r = $r * $x + $c[$i];
        }

        return $r;
    }
}
