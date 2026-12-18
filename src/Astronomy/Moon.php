<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Astronomy;

/**
 * Times of the New Moon.
 *
 * J. Meeus, "Astronomical Algorithms" (2nd ed.), ch. 49, with all periodic terms and the 14
 * planetary arguments. Accuracy is better than a minute for the years 1800-2200 compared with
 * the full ELP-2000/82 theory; times are converted to UT with Espenak-Meeus Delta T.
 */
final class Moon
{
    /** Mean synodic month in days. */
    public const SYNODIC_MONTH = 29.530588861;

    /** Mean New Moon of 2000-01-06 (k = 0), JDE. */
    private const EPOCH = 2451550.09766;

    /**
     * Instant (Julian Ephemeris Day, TT) of the true New Moon number $k (k = 0 is 2000-01-06).
     */
    public static function newMoonTt(int $k): float
    {
        $t = $k / 1236.85;
        $t2 = $t * $t;

        $jde = self::EPOCH + self::SYNODIC_MONTH * $k
            + $t2 * (0.00015437 + $t * (-0.000000150 + 0.00000000073 * $t));

        $e = 1.0 + $t * (-0.002516 - 0.0000074 * $t);
        $m = deg2rad(2.5534 + 29.10535670 * $k + $t2 * (-0.0000014 - 0.00000011 * $t));
        $mp = deg2rad(201.5643 + 385.81693528 * $k + $t2 * (0.0107582 + $t * (0.00001238 - 0.000000058 * $t)));
        $f = deg2rad(160.7108 + 390.67050284 * $k + $t2 * (-0.0016118 + $t * (-0.00000227 + 0.000000011 * $t)));
        $om = deg2rad(124.7746 - 1.56375588 * $k + $t2 * (0.0020672 + 0.00000215 * $t));

        $jde += -0.40720 * sin($mp)
            + 0.17241 * $e * sin($m)
            + 0.01608 * sin(2 * $mp)
            + 0.01039 * sin(2 * $f)
            + 0.00739 * $e * sin($mp - $m)
            - 0.00514 * $e * sin($mp + $m)
            + 0.00208 * $e * $e * sin(2 * $m)
            - 0.00111 * sin($mp - 2 * $f)
            - 0.00057 * sin($mp + 2 * $f)
            + 0.00056 * $e * sin(2 * $mp + $m)
            - 0.00042 * sin(3 * $mp)
            + 0.00042 * $e * sin($m + 2 * $f)
            + 0.00038 * $e * sin($m - 2 * $f)
            - 0.00024 * $e * sin(2 * $mp - $m)
            - 0.00017 * sin($om)
            - 0.00007 * sin($mp + 2 * $m)
            + 0.00004 * sin(2 * $mp - 2 * $f)
            + 0.00004 * sin(3 * $m)
            + 0.00003 * sin($mp + $m - 2 * $f)
            + 0.00003 * sin(2 * $mp + 2 * $f)
            - 0.00003 * sin($mp + $m + 2 * $f)
            + 0.00003 * sin($mp - $m + 2 * $f)
            - 0.00002 * sin($mp - $m - 2 * $f)
            - 0.00002 * sin(3 * $mp + $m)
            + 0.00002 * sin(4 * $mp);

        // Planetary arguments A1..A14: [constant, k coefficient, amplitude].
        static $planetary = [
            [299.77, 0.107408, 0.000325], [251.88, 0.016321, 0.000165], [251.83, 26.651886, 0.000164],
            [349.42, 36.412478, 0.000126], [84.66, 18.206239, 0.000110], [141.74, 53.303771, 0.000062],
            [207.14, 2.453732, 0.000060], [154.84, 7.306860, 0.000056], [34.52, 27.261239, 0.000047],
            [207.19, 0.121824, 0.000042], [291.34, 1.844379, 0.000040], [161.72, 24.198154, 0.000037],
            [239.56, 25.513099, 0.000035], [331.55, 3.592518, 0.000023],
        ];
        foreach ($planetary as $i => [$c, $kc, $amp]) {
            $arg = $c + $kc * $k + ($i === 0 ? -0.009173 * $t2 : 0.0);
            $jde += $amp * sin(deg2rad($arg));
        }

        return $jde;
    }

    /**
     * Instant (Julian Date, UT) of the true New Moon number $k.
     */
    public static function newMoon(int $k): float
    {
        $jde = self::newMoonTt($k);

        return $jde - DeltaT::days($jde);
    }

    /**
     * Number k of the last New Moon at or before the given instant (JD, UT).
     */
    public static function lunationAtOrBefore(float $jd): int
    {
        $k = (int) floor(($jd - self::EPOCH) / self::SYNODIC_MONTH);
        while (self::newMoon($k) > $jd) {
            $k--;
        }
        while (self::newMoon($k + 1) <= $jd) {
            $k++;
        }

        return $k;
    }
}
