<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Tests;

use DateTimeImmutable;
use DateTimeZone;
use LucNham\LunarCalendar\Enums\Branch;
use LucNham\LunarCalendar\Enums\DayStart;
use LucNham\LunarCalendar\Enums\SolarTerm;
use LucNham\LunarCalendar\Enums\Stem;
use LucNham\LunarCalendar\Enums\TermBoundary;
use LucNham\LunarCalendar\Exceptions\InvalidFormatException;
use LucNham\LunarCalendar\LunarDate;
use LucNham\LunarCalendar\SolarTermDate;
use LucNham\LunarCalendar\Tests\Fixtures\Reference;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SolarTermDateTest extends TestCase
{
    /** Sectional terms (tiết) in month order: month 1 (Dần) .. month 12 (Sửu). */
    private const SECTIONAL = [
        SolarTerm::LapXuan, SolarTerm::KinhTrap, SolarTerm::ThanhMinh, SolarTerm::LapHa,
        SolarTerm::MangChung, SolarTerm::TieuThu, SolarTerm::LapThu, SolarTerm::BachLo,
        SolarTerm::HanLo, SolarTerm::LapDong, SolarTerm::DaiTuyet, SolarTerm::TieuHan,
    ];

    /** Stem of month 1 (Dần) by stem of the year (ngũ hổ độn). */
    private const FIRST_MONTH_STEM = [
        'Giáp' => 'Bính', 'Kỷ' => 'Bính',
        'Ất' => 'Mậu', 'Canh' => 'Mậu',
        'Bính' => 'Canh', 'Tân' => 'Canh',
        'Đinh' => 'Nhâm', 'Nhâm' => 'Nhâm',
        'Mậu' => 'Giáp', 'Quý' => 'Giáp',
    ];

    public function testExample(): void
    {
        $d = SolarTermDate::fromGregorian('2026-02-04 03:30');

        $this->assertSame(2026, $d->year);
        $this->assertSame(1, $d->month);
        $this->assertSame('Giờ Bính Dần, ngày Kỷ Dậu, tháng Canh Dần, năm Bính Ngọ', $d->sexagenary()->describe());
        $this->assertSame(SolarTerm::LapXuan, $d->sectionalTerm()->term);
        $this->assertSame('2026-02-04T03:01:58+07:00', $d->sectionalTerm()->start->format(DATE_ATOM));
        $this->assertSame(SolarTerm::DaiHan, $d->principalTerm()->term);
        $this->assertSame(SolarTerm::LapXuan, $d->solarTerm()->term);
        $this->assertSame(1, $d->dayOfMonth());
        $this->assertSame(TermBoundary::Exact, $d->termBoundary);
        $this->assertSame(DayStart::Midnight, $d->dayStart);
    }

    public function testKnownYearPillars(): void
    {
        $expected = [1984 => 'Giáp Tý', 2000 => 'Canh Thìn', 2024 => 'Giáp Thìn', 2025 => 'Ất Tị', 2026 => 'Bính Ngọ', 2044 => 'Giáp Tý'];
        foreach ($expected as $year => $label) {
            $d = SolarTermDate::fromGregorian(sprintf('%d-06-01 12:00', $year));
            $this->assertSame($year, $d->year);
            $this->assertSame($label, $d->sexagenary()->year->label(), (string) $year);
        }
    }

    /**
     * L22 of the old app: 1-5 January (after Đông chí, before Tiểu hàn) still belongs to month Tý
     * of the previous year; Tiểu hàn starts month Sửu, still of the previous year.
     */
    public function testFirstDaysOfJanuaryBelongToThePreviousYear(): void
    {
        for ($year = 1950; $year <= 2050; $year++) {
            $tieuHan = SolarTerm::TieuHan->in($year);
            for ($day = 1; $day <= 5; $day++) {
                $at = new DateTimeImmutable(sprintf('%d-01-%02d 12:00', $year, $day), new DateTimeZone('+07:00'));
                $d = SolarTermDate::fromGregorian($at);
                $s = $d->sexagenary();

                $this->assertSame($year - 1, $d->year, $at->format(DATE_ATOM));
                $this->assertSame($at < $tieuHan ? 11 : 12, $d->month, $at->format(DATE_ATOM));
                $this->assertSame($at < $tieuHan ? Branch::Ty : Branch::Suu, $s->month->branch);
                $this->assertSame(Stem::at($year - 1 + 6), $s->year->stem);
            }
        }
    }

    public function testYearChangesAtTheExactSecondOfLapXuan(): void
    {
        for ($year = 1950; $year <= 2050; $year++) {
            $start = SolarTerm::LapXuan->in($year);
            $before = SolarTermDate::fromGregorian($start->modify('-1 second'));
            $at = SolarTermDate::fromGregorian($start);

            $this->assertSame([$year - 1, 12], [$before->year, $before->month], (string) $year);
            $this->assertSame([$year, 1], [$at->year, $at->month], (string) $year);
            $this->assertSame(Stem::at($year + 6), $at->sexagenary()->year->stem);
            $this->assertSame(Branch::at($year + 8), $at->sexagenary()->year->branch);
            $this->assertEquals($start, $at->monthStart());
        }
    }

    public function testMonthChangesAtEachSectionalTerm(): void
    {
        foreach ([1990, 2025, 2026, 2031] as $year) {
            foreach (self::SECTIONAL as $i => $term) {
                $month = $i + 1;
                $start = $term->in($month === 12 ? $year + 1 : $year);
                $at = SolarTermDate::fromGregorian($start);
                $before = SolarTermDate::fromGregorian($start->modify('-1 second'));

                $this->assertSame([$year, $month], [$at->year, $at->month], $term->name . ' ' . $year);
                $this->assertSame($term, $at->sectionalTerm()->term);
                $this->assertSame(Branch::at($month + 1), $at->sexagenary()->month->branch);
                $this->assertSame($month === 1 ? 12 : $month - 1, $before->month);
                $this->assertEquals($start, $before->monthEnd());
            }
        }
    }

    public function testMonthStemsFollowTheYearStem(): void
    {
        for ($year = 1950; $year <= 2050; $year++) {
            $first = SolarTermDate::fromGregorian(SolarTerm::LapXuan->in($year)->modify('+1 day'));
            $yearStem = $first->sexagenary()->year->stem->label();
            $this->assertSame(self::FIRST_MONTH_STEM[$yearStem], $first->sexagenary()->month->stem->label(), (string) $year);

            // Month 12 (Sửu) of the same year: 11 stems later.
            $last = SolarTermDate::fromGregorian(SolarTerm::TieuHan->in($year + 1)->modify('+1 day'));
            $this->assertSame($year, $last->year);
            $this->assertSame(Stem::at($first->sexagenary()->month->stem->value + 11), $last->sexagenary()->month->stem);
        }
    }

    /**
     * Instants from the JPL DE421 ephemeris (2020-2030): one minute after each sectional term the
     * month is that term's.
     */
    public function testAgreesWithJplSectionalTerms(): void
    {
        $count = 0;
        foreach (Reference::SOLAR_TERMS as [$instant, $value]) {
            $term = SolarTerm::from($value);
            if ($term->isPrincipal()) {
                continue;
            }
            $utc = new DateTimeImmutable($instant, new DateTimeZone('UTC'));
            $this->assertSame($term, SolarTermDate::fromGregorian($utc->modify('+60 seconds'))->sectionalTerm()->term, $instant);
            $this->assertNotSame($term, SolarTermDate::fromGregorian($utc->modify('-60 seconds'))->sectionalTerm()->term, $instant);
            $count++;
        }
        $this->assertGreaterThan(100, $count);
    }

    public function testStartOfDayBoundaryMidnight(): void
    {
        for ($year = 2000; $year <= 2040; $year++) {
            $start = SolarTerm::LapXuan->in($year);
            $midnight = $start->setTime(0, 0);

            $d = SolarTermDate::fromGregorian($midnight, termBoundary: TermBoundary::StartOfDay);
            $before = SolarTermDate::fromGregorian($midnight->modify('-1 second'), termBoundary: TermBoundary::StartOfDay);
            $exact = SolarTermDate::fromGregorian($midnight, termBoundary: TermBoundary::Exact);

            $this->assertSame([$year, 1], [$d->year, $d->month], (string) $year);
            $this->assertSame([$year - 1, 12], [$before->year, $before->month]);
            $this->assertEquals($midnight, $d->monthStart());
            $this->assertEquals($midnight, $before->monthEnd());
            $this->assertEquals($start, $d->sectionalTerm()->start);
            $this->assertSame(1, $d->dayOfMonth());
            if ($midnight < $start) {
                $this->assertSame($year - 1, $exact->year);
            }
        }
    }

    public function testStartOfDayBoundaryWithDayAt23(): void
    {
        $seen23 = false;
        for ($year = 1950; $year <= 2050; $year++) {
            $start = SolarTerm::LapXuan->in($year);
            $boundary = (int) $start->format('G') >= 23
                ? $start->setTime(23, 0)
                : $start->modify('-1 day')->setTime(23, 0);
            $seen23 = $seen23 || (int) $start->format('G') >= 23;

            $d = SolarTermDate::fromGregorian($boundary, termBoundary: TermBoundary::StartOfDay, dayStart: DayStart::Hour23);
            $before = SolarTermDate::fromGregorian($boundary->modify('-1 second'), termBoundary: TermBoundary::StartOfDay, dayStart: DayStart::Hour23);

            $this->assertSame([$year, 1], [$d->year, $d->month], (string) $year);
            $this->assertSame([$year - 1, 12], [$before->year, $before->month], (string) $year);
            $this->assertEquals($boundary, $d->monthStart());
            $this->assertSame(1, $d->dayOfMonth());
        }
        $this->assertTrue($seen23, 'at least one Lập xuân 1950-2050 falls after 23:00');
    }

    public function testDayAt23(): void
    {
        $at23 = SolarTermDate::fromGregorian('2025-01-29 23:00', dayStart: DayStart::Hour23);
        $before = SolarTermDate::fromGregorian('2025-01-29 22:59:59', dayStart: DayStart::Hour23);
        $midnight = SolarTermDate::fromGregorian('2025-01-29 23:00');

        $this->assertSame('Kỷ Hợi', $at23->sexagenary()->day->label());
        $this->assertSame('Giáp Tý', $at23->sexagenary()->hour->label());
        $this->assertSame('Mậu Tuất', $before->sexagenary()->day->label());
        $this->assertSame('Quý Hợi', $before->sexagenary()->hour->label());
        $this->assertSame('Mậu Tuất', $midnight->sexagenary()->day->label());
        $this->assertSame('Giáp Tý', $midnight->sexagenary()->hour->label());
        $this->assertSame($midnight->jdn() + 1, $at23->jdn());
    }

    public function testDayAndHourMatchTheLunarCalendarAtMidnightStart(): void
    {
        $t = new DateTimeImmutable('2024-12-30 00:17', new DateTimeZone('+07:00'));
        for ($i = 0; $i < 200; $i++) {
            $t = $t->modify('+3 hours +41 minutes');
            $lunar = LunarDate::fromGregorian($t)->sexagenary();
            $solar = SolarTermDate::fromGregorian($t)->sexagenary();
            $zi = SolarTermDate::fromGregorian($t, dayStart: DayStart::Hour23)->sexagenary();

            $this->assertEquals($lunar->day, $solar->day, $t->format(DATE_ATOM));
            $this->assertEquals($lunar->hour, $solar->hour);
            $this->assertEquals($lunar->hour, $zi->hour);
        }
    }

    public function testTimeZones(): void
    {
        $instant = SolarTerm::LapXuan->in(2026); // 03:01:58 +07:00
        foreach (['UTC', '+09:00', 'America/New_York', 'Asia/Kolkata', '-03:30'] as $name) {
            $tz = new DateTimeZone($name);
            $at = SolarTermDate::fromGregorian($instant->setTimezone($tz));
            $before = SolarTermDate::fromGregorian($instant->modify('-1 second'), $tz);

            $this->assertSame([2026, 1], [$at->year, $at->month], $name);
            $this->assertSame([2025, 12], [$before->year, $before->month], $name);
            $this->assertSame($instant->getTimestamp(), $at->sectionalTerm()->start->getTimestamp());
            $this->assertSame($tz->getName(), $at->sectionalTerm()->start->getTimezone()->getName());
            $this->assertSame($tz->getName(), $at->toDateTime()->getTimezone()->getName());
        }

        // A wall-clock time is read in the given time zone: 04:30 in Tokyo is 02:30 +07:00,
        // before Lập xuân; 04:30 in Hà Nội is after it.
        $tokyo = SolarTermDate::fromGregorian('2026-02-04 04:30', new DateTimeZone('Asia/Tokyo'));
        $hanoi = SolarTermDate::fromGregorian('2026-02-04 04:30');
        $this->assertSame([2025, 12], [$tokyo->year, $tokyo->month]);
        $this->assertSame([2026, 1], [$hanoi->year, $hanoi->month]);
        $this->assertSame('+07:00', $hanoi->toDateTime()->getTimezone()->getName());

        // Day and hour follow the local wall clock.
        $ny = SolarTermDate::fromGregorian('2025-01-29T08:30:00+07:00', new DateTimeZone('America/New_York'));
        $this->assertSame('2025-01-28 20:30', $ny->toDateTime()->format('Y-m-d H:i'));
        $this->assertSame('Đinh Dậu', $ny->sexagenary()->day->label());

        // The same instant as a timestamp.
        $this->assertSame(2026, SolarTermDate::fromGregorian($instant->getTimestamp())->year);
        $this->assertSame(2025, SolarTermDate::fromGregorian($instant->getTimestamp() - 1)->year);
    }

    public function testStartOfDayUsesTheLocalDay(): void
    {
        // Lập xuân 2026 is 03:01:58 +07:00 = 2026-02-03 15:01:58 in New York: the boundary is
        // New York's midnight of 3 February.
        $tz = new DateTimeZone('America/New_York');
        $d = SolarTermDate::fromGregorian('2026-02-03 00:00', $tz, TermBoundary::StartOfDay);
        $before = SolarTermDate::fromGregorian('2026-02-02 23:59:59', $tz, TermBoundary::StartOfDay);

        $this->assertSame([2026, 1], [$d->year, $d->month]);
        $this->assertSame([2025, 12], [$before->year, $before->month]);
        $this->assertSame('2026-02-03T00:00:00-05:00', $d->monthStart()->format(DATE_ATOM));
    }

    public function testDayOfMonthAndTerms(): void
    {
        $d = SolarTermDate::fromGregorian('2026-02-20 10:00'); // after Vũ thủy (2026-02-18)
        $this->assertSame(SolarTerm::LapXuan, $d->sectionalTerm()->term);
        $this->assertSame(SolarTerm::VuThuy, $d->principalTerm()->term);
        $this->assertSame(SolarTerm::VuThuy, $d->solarTerm()->term);
        $this->assertSame(17, $d->dayOfMonth());
        $this->assertSame(SolarTerm::KinhTrap, SolarTermDate::fromGregorian($d->monthEnd())->sectionalTerm()->term);

        $json = json_decode((string) json_encode($d), true);
        $this->assertSame(2026, $json['year']);
        $this->assertSame('Canh Dần', $json['sexagenary']['month']);
        $this->assertSame('LapXuan', $json['sectional_term']['term']);
        $this->assertSame('VuThuy', $json['principal_term']['term']);
        $this->assertSame(17, $json['day_of_month']);
    }

    public function testSolarLongitude(): void
    {
        foreach (SolarTerm::cases() as $term) {
            $start = $term->in(2026);
            $diff = fmod(SolarTerm::longitudeAt($start) - $term->longitude() + 540.0, 360.0) - 180.0;
            $this->assertEqualsWithDelta(0.0, $diff, 0.0002, $term->name); // < 1 s of time
        }

        $ts = SolarTerm::LapXuan->in(2026)->getTimestamp();
        $this->assertSame(SolarTerm::longitudeAt($ts), SolarTerm::longitudeAt('@' . $ts));
        $this->assertSame(SolarTerm::longitudeAt($ts), SolarTermDate::fromGregorian($ts)->solarLongitude());
        $this->assertGreaterThan(
            SolarTerm::longitudeAt(new DateTimeImmutable('@' . $ts)),
            SolarTerm::longitudeAt(new DateTimeImmutable('@' . $ts . '.5')),
        );
    }

    public function testFromLunarDateAndNow(): void
    {
        $d = SolarTermDate::fromGregorian(LunarDate::of(2026, 1, 1)); // Tết 2026 = 2026-02-17
        $this->assertSame([2026, 1], [$d->year, $d->month]);
        $this->assertInstanceOf(SolarTermDate::class, SolarTermDate::now());
    }

    #[DataProvider('invalid')]
    public function testInvalidInput(string $value): void
    {
        $this->expectException(InvalidFormatException::class);
        SolarTermDate::fromGregorian($value);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function invalid(): iterable
    {
        yield ['not a date'];
        yield ['2026-13-45 99:99'];
    }
}
