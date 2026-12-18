<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Tests;

use DateTimeImmutable;
use DateTimeZone;
use LucNham\LunarCalendar\CalendarZone;
use LucNham\LunarCalendar\Exceptions\InvalidFormatException;
use LucNham\LunarCalendar\Exceptions\InvalidLunarDateException;
use LucNham\LunarCalendar\Exceptions\LunarCalendarException;
use LucNham\LunarCalendar\Exceptions\OutOfRangeException;
use LucNham\LunarCalendar\LunarDate;
use LucNham\LunarCalendar\LunarYear;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LunarDateTest extends TestCase
{
    /**
     * @return iterable<array{string, string}>
     */
    public static function conversions(): iterable
    {
        yield 'Tết Ất Tị' => ['2025-01-29', '2025-01-01'];
        yield 'last day of Giáp Thìn' => ['2025-01-28', '2024-12-29'];
        yield 'leap month 6' => ['2025-07-25', '2025-06+-01'];
        yield 'regular month 6' => ['2025-06-25', '2025-06-01'];
        yield 'Trung thu 2025' => ['2025-10-06', '2025-08-15'];
        yield 'leap 4 2020' => ['2020-05-23', '2020-04+-01'];
        yield 'leap 11 2033' => ['2033-12-22', '2033-11+-01'];
        yield 'Tết 1900' => ['1900-01-31', '1900-01-01'];
        yield 'Tết 2100' => ['2100-02-09', '2100-01-01'];
    }

    #[DataProvider('conversions')]
    public function testGregorianToLunarAndBack(string $gregorian, string $lunar): void
    {
        $date = LunarDate::fromGregorian($gregorian);
        $this->assertSame($lunar, (string) $date);
        $this->assertSame($gregorian, LunarDate::parse($lunar)->toDateTime()->format('Y-m-d'));
    }

    public function testRoundTripOverTwoCenturies(): void
    {
        $date = new DateTimeImmutable('1900-02-01');
        for ($i = 0; $i < 2000; $i++) {
            $date = $date->modify('+37 days');
            $lunar = LunarDate::fromGregorian($date);
            $back = LunarDate::of($lunar->year, $lunar->month, $lunar->day, $lunar->isLeapMonth);
            $this->assertSame($date->format('Y-m-d'), $back->toDateTime()->format('Y-m-d'));
        }
    }

    public function testTimeZoneOnlyAffectsDisplay(): void
    {
        $la = LunarDate::fromGregorian('2025-01-29 08:00', new DateTimeZone('America/Los_Angeles'));
        $vn = LunarDate::fromGregorian('2025-01-29 08:00', new DateTimeZone('Asia/Ho_Chi_Minh'));
        $utc = LunarDate::fromGregorian(new DateTimeImmutable('2025-01-29 23:30', new DateTimeZone('UTC')));

        $this->assertSame('2025-01-01', (string) $la);
        $this->assertSame('2025-01-01', (string) $vn);
        $this->assertSame('2025-01-01', (string) $utc);
        $this->assertSame('America/Los_Angeles', $la->toDateTime()->getTimezone()->getName());
    }

    public function testDefaultTimeZoneIsTheCalendarZone(): void
    {
        $previous = date_default_timezone_get();
        date_default_timezone_set('UTC');
        try {
            $date = LunarDate::fromGregorian('2025-01-29 08:00');
            $this->assertSame('+07:00', $date->toDateTime()->getTimezone()->getName());
            $this->assertSame(1738112400, $date->getTimestamp());
        } finally {
            date_default_timezone_set($previous);
        }
    }

    public function testExplicitTimezoneConvertsInstant(): void
    {
        $utc = new DateTimeImmutable('2025-01-28 20:00:00', new DateTimeZone('UTC'));
        $vn = new DateTimeZone('+07:00');

        $fromDt = LunarDate::fromGregorian($utc, $vn);
        $this->assertSame('2025-01-01', (string) $fromDt);
        $this->assertSame('2025-01-29 03:00:00 +07:00', $fromDt->toDateTime()->format('Y-m-d H:i:s P'));

        $fromIso = LunarDate::fromGregorian('2025-01-28T20:00:00Z', $vn);
        $this->assertSame('2025-01-01', (string) $fromIso);
        $this->assertSame('2025-01-29 03:00:00 +07:00', $fromIso->toDateTime()->format('Y-m-d H:i:s P'));

        // Without explicit $timezone, embedded offset is preserved.
        $keptUtc = LunarDate::fromGregorian('2025-01-28T20:00:00Z');
        $this->assertSame('2024-12-29', (string) $keptUtc);
        $this->assertSame('Z', $keptUtc->toDateTime()->getTimezone()->getName());
    }

    public function testFixedOffsetsAvoidHistoricalTzdataShifts(): void
    {
        $this->assertSame('+07:00', LunarDate::of(1900, 1, 1)->format('P'));
        $this->assertSame('+07:00', LunarDate::of(1965, 1, 1)->format('P'));
        // 1947-04-01 had a midnight clock jump in Asia/Ho_Chi_Minh tzdata; fixed +07:00 keeps 00:00.
        $april1947 = LunarDate::of(1947, 2, 11, leap: true);
        $this->assertSame('1947-04-01 00:00:00 +07:00', $april1947->toDateTime()->format('Y-m-d H:i:s P'));
        // Summer 1988 had DST (+09:00) in Asia/Shanghai tzdata; China zone stays +08:00.
        $this->assertSame('+08:00', LunarDate::of(1988, 6, 1, zone: CalendarZone::china())->format('P'));

        // vietnamHistorical() matches the meridian offset in force on each date.
        $vh = CalendarZone::vietnamHistorical();
        $this->assertSame('+08:00', LunarDate::of(1965, 1, 1, zone: $vh)->format('P'));
        $this->assertSame('+07:00', LunarDate::of(1968, 1, 1, zone: $vh)->format('P'));
        $fromStr = LunarDate::fromGregorian('1965-02-02 10:00', zone: $vh);
        $this->assertSame('1965-01-01', (string) $fromStr);
        $this->assertSame('+08:00', $fromStr->format('P'));
        $fromTs = LunarDate::fromGregorian((int) gmmktime(16, 30, 0, 2, 1, 1965), zone: $vh);
        $this->assertSame('1965-01-01', (string) $fromTs);
        $this->assertSame('1965-02-02 00:30:00 +08:00', $fromTs->toDateTime()->format('Y-m-d H:i:s P'));
    }

    public function testTimestampsAreExact(): void
    {
        for ($t = 0; $t < 2000000000; $t += 9876543) {
            $this->assertSame($t, LunarDate::fromGregorian($t)->getTimestamp());
        }
    }

    public function testProperties(): void
    {
        $date = LunarDate::of(2025, 6, 15, leap: true, hour: 22, minute: 5, second: 9);

        $this->assertSame(2025, $date->year);
        $this->assertSame(6, $date->month);
        $this->assertSame(15, $date->day);
        $this->assertTrue($date->isLeapMonth);
        $this->assertSame([22, 5, 9], [$date->hour, $date->minute, $date->second]);
        $this->assertSame(29, $date->daysInMonth());
        $this->assertSame(6, $date->lunarYear()->leapMonth());
        $this->assertSame('2025-08-08 22:05:09', $date->toDateTime()->format('Y-m-d H:i:s'));
    }

    /**
     * @return iterable<array{string, string}>
     */
    public static function parsable(): iterable
    {
        yield ['2025-06-01', '2025-06-01'];
        yield ['2025-6-1', '2025-06-01'];
        yield ['2025-06+-01', '2025-06+-01'];
        yield ['01/06/2025', '2025-06-01'];
        yield ['01/06+/2025', '2025-06+-01'];
        yield ['2025-06-01 (+)', '2025-06+-01'];
        yield ['01/06/2025 nhuận', '2025-06+-01'];
        yield ['01/06/2025 NHUẬN', '2025-06+-01'];
        yield ['01/06/2025 (nhuận)', '2025-06+-01'];
        yield ['01/06/2025 (NHUẬN)', '2025-06+-01'];
        yield ['01/06/2025 (+) 09:00', '2025-06+-01'];
        yield ['2025-06-01 nhuận 09:00', '2025-06+-01'];
        yield ['01/06 nhuận/2025', '2025-06+-01'];
        yield ['01/06(+)/2025', '2025-06+-01'];
        yield ['2025-06-01T10:30:15 (+)', '2025-06+-01'];
        yield ['2025-06-01 10:30', '2025-06-01'];
        yield ['01/06/2025 10:30:15', '2025-06-01'];
    }

    #[DataProvider('parsable')]
    public function testParse(string $input, string $expected): void
    {
        $this->assertSame($expected, (string) LunarDate::parse($input));
    }

    public function testParseTime(): void
    {
        $date = LunarDate::parse('01/06/2025 10:30:15');
        $this->assertSame('10:30:15', $date->format('H:i:s'));

        $leapWithTime = LunarDate::parse('01/06/2025 (+) 09:05:30');
        $this->assertSame('2025-06+-01', (string) $leapWithTime);
        $this->assertSame('09:05:30', $leapWithTime->format('H:i:s'));
    }

    /**
     * @return iterable<array{callable(): mixed, class-string}>
     */
    public static function invalid(): iterable
    {
        yield 'day 30 of a 29-day month' => [fn () => LunarDate::of(2025, 2, 30), InvalidLunarDateException::class];
        yield 'day 0' => [fn () => LunarDate::of(2025, 1, 0), InvalidLunarDateException::class];
        yield 'month 13' => [fn () => LunarDate::of(2025, 13, 1), InvalidLunarDateException::class];
        yield 'leap month that does not exist' => [fn () => LunarDate::of(2025, 5, 1, leap: true), InvalidLunarDateException::class];
        yield 'bad time' => [fn () => LunarDate::of(2025, 1, 1, hour: 24), InvalidLunarDateException::class];
        yield 'garbage' => [fn () => LunarDate::parse('hello'), InvalidFormatException::class];
        yield 'empty parens' => [fn () => LunarDate::parse('01/06/2025 ()'), InvalidFormatException::class];
        yield 'word containing nhuan' => [fn () => LunarDate::parse('01/06/2025 khôngnhuận'), InvalidFormatException::class];
        yield 'bad gregorian' => [fn () => LunarDate::fromGregorian('2025-99-99 xx'), InvalidFormatException::class];
        yield 'offset too high' => [fn () => CalendarZone::fixed(50401), OutOfRangeException::class];
        yield 'offset too low' => [fn () => CalendarZone::fixed(-43201), OutOfRangeException::class];
        yield 'offset PHP_INT_MIN' => [fn () => CalendarZone::fixed(PHP_INT_MIN), OutOfRangeException::class];
    }

    /**
     * @param class-string $exception
     */
    #[DataProvider('invalid')]
    public function testInvalidInput(callable $create, string $exception): void
    {
        try {
            $create();
            $this->fail('No exception thrown');
        } catch (LunarCalendarException $e) {
            $this->assertInstanceOf($exception, $e);
        }
    }

    public function testFormat(): void
    {
        $date = LunarDate::of(2025, 6, 1, leap: true, hour: 0, minute: 15);

        $this->assertSame('01/06+/2025', $date->format('d/mL/Y'));
        $this->assertSame('1/6/25', $date->format('j/n/y'));
        $this->assertSame('29', $date->format('t'));
        $this->assertSame('12:15 am', $date->format('g:i a'));
        $this->assertSame('Ngày 1 tháng 6 nhuận', $date->format('\N\g\à\y j \t\h\á\n\g n \n\h\u\ậ\n'));
        $this->assertSame('+07:00 +07:00', $date->format('e P'));
    }

    public function testArithmetic(): void
    {
        $this->assertSame('2025-02-29', (string) LunarDate::of(2025, 1, 30)->addMonths(1));
        $this->assertSame('2025-06+-10', (string) LunarDate::of(2025, 6, 10)->addMonths(1));
        $this->assertSame('2025-07-10', (string) LunarDate::of(2025, 6, 10, leap: true)->addMonths(1));
        $this->assertSame('2026-02-10', (string) LunarDate::of(2025, 11, 10)->addMonths(3));
        $this->assertSame('2024-10-10', (string) LunarDate::of(2025, 2, 10)->subMonths(4));
        $this->assertSame('2026-06-10', (string) LunarDate::of(2025, 6, 10, leap: true)->addYears(1));
        $this->assertSame('2026-01-01', (string) LunarDate::of(2025, 12, 29)->addDays(1));
        $this->assertSame('2025-12-29', (string) LunarDate::of(2026, 1, 1)->subDays(1));
        $this->assertSame(384, LunarDate::of(2025, 1, 1)->diffInDays(LunarDate::of(2026, 1, 1)));
    }

    public function testArithmeticPreservesMicroseconds(): void
    {
        $dt = new DateTimeImmutable('2025-01-29 08:30:45.123456', new DateTimeZone('+07:00'));
        $date = LunarDate::fromGregorian($dt);

        $this->assertSame('123456', $date->addDays(0)->format('u'));
        $this->assertSame('123456', $date->addMonths(0)->format('u'));
        $this->assertSame('123456', $date->addYears(0)->format('u'));
        $this->assertSame(0, $date->compare($date->addMonths(0)));
        $this->assertSame(0, $date->compare($date->addYears(0)));
    }

    public function testRangeBoundariesRoundTrip(): void
    {
        $minStart = LunarDate::of(LunarYear::MIN, 1, 1);
        $this->assertSame('1000-01-01', (string) LunarDate::fromGregorian($minStart->toDateTime()));

        // Month 12 of lunar year 2999 extends into January 3000 Gregorian.
        $late2999 = LunarDate::of(LunarYear::MAX, 12, 15);
        $this->assertSame('3000-01-12', $late2999->toDateTime()->format('Y-m-d'));
        $this->assertSame('2999-12-15', (string) LunarDate::fromGregorian($late2999->toDateTime()));
        $this->assertSame('2999-12-04', (string) LunarDate::of(LunarYear::MAX, 12, 3)->addDays(1));

        $lastDay = LunarYear::of(LunarYear::MAX)->month(12)->lastDay();
        $this->assertSame('2999-12-29', (string) LunarDate::fromGregorian($lastDay->toDateTime()));

        $this->expectException(OutOfRangeException::class);
        $lastDay->addDays(1);
    }

    public function testFixedZoneSupportsSecondsOffset(): void
    {
        $zone = CalendarZone::fixed(25590);
        $this->assertSame('+07:06:30', $zone->timezone()->getName());
        $this->assertSame(25590, LunarDate::of(2025, 1, 1, zone: $zone)->toDateTime()->getOffset());
    }

    public function testComparison(): void
    {
        $a = LunarDate::of(2025, 6, 1);
        $b = LunarDate::of(2025, 6, 1, leap: true);

        $this->assertTrue($a->isBefore($b));
        $this->assertTrue($b->isAfter($a));
        $this->assertFalse($a->isSameDay($b));
        $this->assertTrue($a->isSameDay(LunarDate::fromGregorian('2025-06-25 18:00')));
    }

    public function testChineseCalendar(): void
    {
        $date = LunarDate::fromGregorian('1985-01-21', zone: CalendarZone::china());
        $this->assertSame('1984-12-01', (string) $date);
        $this->assertSame('+08:00', $date->toDateTime()->getTimezone()->getName());
    }

    public function testDefaultZoneCanBeChanged(): void
    {
        CalendarZone::setDefault(CalendarZone::china());
        try {
            $this->assertSame('1984-12-01', (string) LunarDate::fromGregorian('1985-01-21'));
            $this->assertSame(10, LunarYear::of(1984)->leapMonth());
        } finally {
            CalendarZone::setDefault(null);
        }
        $this->assertSame('1985-01-01', (string) LunarDate::fromGregorian('1985-01-21'));
    }

    public function testJson(): void
    {
        $this->assertSame(
            '{"year":2025,"month":1,"day":1,"leap":false,"gregorian":"2025-01-29T00:00:00+07:00"}',
            json_encode(LunarDate::of(2025, 1, 1)),
        );
    }
}
