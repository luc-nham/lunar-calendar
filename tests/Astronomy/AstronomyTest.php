<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Tests\Astronomy;

use DateTimeImmutable;
use DateTimeZone;
use LucNham\LunarCalendar\Astronomy\DeltaT;
use LucNham\LunarCalendar\Astronomy\JulianDay;
use LucNham\LunarCalendar\Astronomy\Moon;
use LucNham\LunarCalendar\Astronomy\Sun;
use LucNham\LunarCalendar\Tests\Fixtures\Reference;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AstronomyTest extends TestCase
{
    /** Agreement required with the JPL DE421 ephemeris, in seconds. */
    private const TOLERANCE = 60;

    public function testJulianDayNumbers(): void
    {
        $this->assertSame(2451545, JulianDay::fromDate(2000, 1, 1));
        $this->assertSame(2440588, JulianDay::fromDate(1970, 1, 1));
        $this->assertSame(2299161, JulianDay::fromDate(1582, 10, 15));
        $this->assertSame([2000, 1, 1], JulianDay::toDate(2451545));
        $this->assertSame([-1, 12, 31], JulianDay::toDate(JulianDay::fromDate(0, 1, 1) - 1));

        for ($jdn = 2000000; $jdn < 2600000; $jdn += 997) {
            $this->assertSame($jdn, JulianDay::fromDate(...JulianDay::toDate($jdn)));
        }
    }

    public function testUnixRoundTripIsExact(): void
    {
        for ($t = -2208988800; $t < 4102444800; $t += 86413 * 37 + 1) {
            $this->assertSame($t, JulianDay::toUnix(JulianDay::fromUnix($t)));
        }
    }

    public function testDeltaT(): void
    {
        // Espenak & Meeus (2006): 1900 -2.8 s, 1950 29.1 s, 2000 63.9 s.
        $this->assertEqualsWithDelta(-2.79, DeltaT::seconds(1900.0), 0.01);
        $this->assertEqualsWithDelta(29.07, DeltaT::seconds(1950.0), 0.01);
        $this->assertEqualsWithDelta(63.86, DeltaT::seconds(2000.0), 0.01);
    }

    public function testMeeusExamples(): void
    {
        // Meeus, Astronomical Algorithms, example 25.b: 1992 Oct 13.0 TD, lambda = 199°54'21.818".
        $this->assertEqualsWithDelta(199.906061, Sun::apparentLongitude(2448908.5), 0.000003);
        // Example 49.a: New Moon of 1977 February, JDE 2443192.65118.
        $this->assertEqualsWithDelta(2443192.65118, Moon::newMoonTt(-283), 0.00001);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function newMoons(): iterable
    {
        foreach (Reference::NEW_MOONS as $instant) {
            yield $instant => [$instant];
        }
    }

    #[DataProvider('newMoons')]
    public function testNewMoonsAgreeWithJplEphemeris(string $instant): void
    {
        $expected = (new DateTimeImmutable($instant, new DateTimeZone('UTC')))->getTimestamp();
        $k = Moon::lunationAtOrBefore(JulianDay::fromUnix($expected + 3600));
        $actual = JulianDay::toUnix(Moon::newMoon($k));

        $this->assertEqualsWithDelta($expected, $actual, self::TOLERANCE);
    }

    /**
     * @return iterable<array{string, int}>
     */
    public static function solarTerms(): iterable
    {
        foreach (Reference::SOLAR_TERMS as [$instant, $term]) {
            yield $instant => [$instant, $term];
        }
    }

    #[DataProvider('solarTerms')]
    public function testSolarTermsAgreeWithJplEphemeris(string $instant, int $term): void
    {
        $expected = new DateTimeImmutable($instant, new DateTimeZone('UTC'));
        $jd = Sun::timeOfLongitudeInYear($term * 15.0, (int) $expected->format('Y'));

        $this->assertEqualsWithDelta($expected->getTimestamp(), JulianDay::toUnix($jd), self::TOLERANCE);
    }

    public function testTimeOfLongitudeInYearNearYearBoundary(): void
    {
        foreach ([2024, 2025] as $year) {
            foreach ([279.0, 280.0, 281.0, 281.5, 282.0, 285.0] as $longitude) {
                $jd = Sun::timeOfLongitudeInYear($longitude, $year);
                $dt = new DateTimeImmutable('@' . JulianDay::toUnix($jd));
                $this->assertSame((string) $year, $dt->format('Y'), "Longitude {$longitude} in {$year}");
            }
        }
    }
}
