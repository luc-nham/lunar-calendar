<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Tests;

use LucNham\LunarCalendar\CalendarZone;
use LucNham\LunarCalendar\Exceptions\InvalidLunarDateException;
use LucNham\LunarCalendar\Exceptions\OutOfRangeException;
use LucNham\LunarCalendar\LunarYear;
use LucNham\LunarCalendar\Tests\Fixtures\Reference;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LunarYearTest extends TestCase
{
    /**
     * @return iterable<array{int, string, ?int}>
     */
    public static function years(): iterable
    {
        foreach (Reference::NEW_YEAR as $year => [$newYear, $leap]) {
            yield (string) $year => [$year, $newYear, $leap];
        }
    }

    #[DataProvider('years')]
    public function testVietnameseNewYearAndLeapMonth(int $year, string $newYear, ?int $leap): void
    {
        $lunar = LunarYear::of($year, CalendarZone::vietnam());

        $this->assertSame($newYear, $lunar->months[0]->firstGregorianDate());
        $this->assertSame($leap, $lunar->leapMonth());
        $this->assertCount($leap === null ? 12 : 13, $lunar->months);

        $days = $lunar->days();
        $this->assertContains($days, $leap === null ? [353, 354, 355] : [383, 384, 385]);
        foreach ($lunar->months as $month) {
            $this->assertContains($month->days, [29, 30]);
        }
    }

    public function testMonthElevenContainsWinterSolsticeIn2033(): void
    {
        // The "2033 problem": leap month 11, not 7.
        $this->assertSame(11, LunarYear::of(2033)->leapMonth());
    }

    public function test1938DependsOnTheMeridian(): void
    {
        // The September equinox of 1938 is at 23:59 UTC+7 (00:59 UTC+8). With UTC+7 the month
        // starting 1938-08-25 holds it and leap month is 8; with the UTC+8 meridian in use at
        // the time (and in Hồ Ngọc Đức's tables, from a less precise Sun) it is 7.
        $this->assertSame(8, LunarYear::of(1938, CalendarZone::vietnam())->leapMonth());
        $this->assertSame(7, LunarYear::of(1938, CalendarZone::vietnamHistorical())->leapMonth());
        $this->assertSame(7, LunarYear::of(1938, CalendarZone::china())->leapMonth());
    }

    public function testVietnamAndChinaDiffer(): void
    {
        // Tết 1985: 21 January in Vietnam, 20 February in China.
        $this->assertSame('1985-01-21', LunarYear::of(1985, CalendarZone::vietnam())->months[0]->firstGregorianDate());
        $this->assertSame('1985-02-20', LunarYear::of(1985, CalendarZone::china())->months[0]->firstGregorianDate());
        $this->assertSame(10, LunarYear::of(1984, CalendarZone::china())->leapMonth());
        $this->assertNull(LunarYear::of(1984, CalendarZone::vietnam())->leapMonth());
        // Tết Mậu Thân 1968: 29 January (UTC+7, North) vs 30 January (UTC+8, South).
        $this->assertSame('1968-01-29', LunarYear::of(1968, CalendarZone::vietnamHistorical())->months[0]->firstGregorianDate());
        $this->assertSame('1968-01-30', LunarYear::of(1968, CalendarZone::china())->months[0]->firstGregorianDate());
    }

    public function testMonthLookup(): void
    {
        $year = LunarYear::of(2025);
        $this->assertSame(6, $year->month(6, true)->number);
        $this->assertTrue($year->month(6, true)->isLeap);
        $this->assertSame('2025-07-25', $year->month(6, true)->firstGregorianDate());

        $this->expectException(InvalidLunarDateException::class);
        $year->month(5, true);
    }

    public function testRange(): void
    {
        $this->assertSame(LunarYear::MAX, LunarYear::of(LunarYear::MAX)->year);
        $this->expectException(OutOfRangeException::class);
        LunarYear::of(LunarYear::MAX + 1);
    }
}
