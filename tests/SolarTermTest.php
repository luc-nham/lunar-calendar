<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Tests;

use DateTimeZone;
use LucNham\LunarCalendar\Enums\SolarTerm;
use LucNham\LunarCalendar\LunarDate;
use PHPUnit\Framework\TestCase;

final class SolarTermTest extends TestCase
{
    public function testEnum(): void
    {
        $this->assertSame(315.0, SolarTerm::LapXuan->longitude());
        $this->assertSame('Lập xuân', SolarTerm::LapXuan->label());
        $this->assertSame('Start of Spring', SolarTerm::LapXuan->label('en'));
        $this->assertSame('立春', SolarTerm::LapXuan->label('zh'));
        $this->assertTrue(SolarTerm::DongChi->isPrincipal());
        $this->assertFalse(SolarTerm::LapXuan->isPrincipal());
        $this->assertSame(SolarTerm::XuanPhan, SolarTerm::KinhTrap->next());
        $this->assertSame(SolarTerm::KinhTrap, SolarTerm::fromLongitude(359.9));
    }

    public function testMomentInYear(): void
    {
        // March equinox 2025: 09:01 UTC.
        $equinox = SolarTerm::XuanPhan->in(2025, new DateTimeZone('UTC'));
        $this->assertSame('2025-03-20 09:01', $equinox->format('Y-m-d H:i'));
        // Lập xuân 2026 in Vietnam: 4 February, 03:01.
        $this->assertSame('2026-02-04 03:01', SolarTerm::LapXuan->in(2026)->format('Y-m-d H:i'));
    }

    public function testForYear(): void
    {
        $terms = SolarTerm::forYear(2026);

        $this->assertCount(24, $terms);
        $this->assertSame(SolarTerm::TieuHan, $terms[0]->term);
        $this->assertSame(SolarTerm::DongChi, $terms[23]->term);
        for ($i = 1; $i < 24; $i++) {
            $this->assertGreaterThan($terms[$i - 1]->start, $terms[$i]->start);
            $this->assertSame('2026', $terms[$i]->start->format('Y'));
        }
    }

    public function testAt(): void
    {
        $moment = SolarTerm::at('2025-11-07 12:00');
        $this->assertSame(SolarTerm::LapDong, $moment->term);
        $this->assertSame('2025-11-07', $moment->start->format('Y-m-d'));
        $this->assertSame(SolarTerm::TieuTuyet, $moment->next()->term);
        $this->assertSame(SolarTerm::SuongGiang, $moment->previous()->term);
        $this->assertEquals($moment->next()->start, $moment->end());

        $justBefore = SolarTerm::at($moment->start->modify('-1 second'));
        $this->assertSame(SolarTerm::SuongGiang, $justBefore->term);
        $this->assertSame(SolarTerm::LapDong, SolarTerm::at($moment->start)->term);

        $this->assertSame(SolarTerm::LapXuan, LunarDate::fromGregorian('2025-02-10')->solarTerm()->term);
    }

    public function testTermsAreStableAcrossTheYear(): void
    {
        $date = new \DateTimeImmutable('2024-01-01 00:00', new DateTimeZone('Asia/Ho_Chi_Minh'));
        for ($i = 0; $i < 366; $i++) {
            $moment = SolarTerm::at($date);
            $this->assertLessThanOrEqual($date, $moment->start);
            $this->assertGreaterThan($date, $moment->end());
            $date = $date->modify('+1 day');
        }
    }
}
