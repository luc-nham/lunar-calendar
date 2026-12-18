<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Tests;

use LucNham\LunarCalendar\Enums\Branch;
use LucNham\LunarCalendar\Enums\Stem;
use LucNham\LunarCalendar\Exceptions\InvalidLunarDateException;
use LucNham\LunarCalendar\LunarDate;
use LucNham\LunarCalendar\StemBranch;
use PHPUnit\Framework\TestCase;

final class SexagenaryTest extends TestCase
{
    public function testSameResultAsVersion3(): void
    {
        $s = LunarDate::parse('2025-07-30 22:00')->sexagenary();

        $this->assertSame('Ất Tị', $s->year->label());
        $this->assertSame('Giáp Thân', $s->month->label());
        $this->assertSame('Quý Tị', $s->day->label());
        $this->assertSame('Quý Hợi', $s->hour->label());
    }

    public function testNewYear2025(): void
    {
        $s = LunarDate::fromGregorian('2025-01-29 08:30')->sexagenary();

        $this->assertSame('Giờ Bính Thìn, ngày Mậu Tuất, tháng Mậu Dần, năm Ất Tị', $s->describe());
        $this->assertSame('Hour Bing Chen, day Wu Xu, month Wu Yin, year Yi Si', $s->describe('en'));
        $this->assertSame('乙巳年 戊寅月 戊戌日 丙辰时', $s->describe('zh'));
    }

    public function testZiHourTakesTheNextDaysStem(): void
    {
        // 2025-01-29 is a Mậu day: its Tý hour is Nhâm Tý. 23:00 starts the Tý hour of Kỷ Hợi
        // (2025-01-30), whose stem is Giáp; the day itself stays Mậu Tuất until midnight.
        $before = LunarDate::fromGregorian('2025-01-29 00:30')->sexagenary();
        $late = LunarDate::fromGregorian('2025-01-29 23:30')->sexagenary();

        $this->assertSame('Nhâm Tý', $before->hour->label());
        $this->assertSame('Giáp Tý', $late->hour->label());
        $this->assertSame('Mậu Tuất', $late->day->label());
    }

    public function testCycleIndex(): void
    {
        $this->assertSame(0, (new StemBranch(Stem::Giap, Branch::Ty))->index());
        $this->assertSame(10, (new StemBranch(Stem::Giap, Branch::Tuat))->index());
        $this->assertSame(59, (new StemBranch(Stem::Quy, Branch::Hoi))->index());
        $this->assertSame(40, LunarDate::of(2024, 1, 1)->sexagenary()->year->index()); // Giáp Thìn
    }

    public function testCaseInsensitiveLocales(): void
    {
        $s = LunarDate::fromGregorian('2025-01-29 08:30')->sexagenary();

        $this->assertSame('Hour Bing Chen, day Wu Xu, month Wu Yin, year Yi Si', $s->describe('EN'));
        $this->assertSame('Hour Bing Chen, day Wu Xu, month Wu Yin, year Yi Si', $s->describe('en_US'));
        $this->assertSame('乙巳年 戊寅月 戊戌日 丙辰时', $s->describe('ZH'));
        $this->assertSame('乙巳年 戊寅月 戊戌日 丙辰时', $s->describe('ZH_CN'));
        $this->assertSame('Yi Si', $s->year->label('EN-GB'));
        $this->assertSame('乙巳', $s->year->label('ZH-TW'));
    }

    public function testInvalidStemBranchParityThrows(): void
    {
        $this->expectException(InvalidLunarDateException::class);
        new StemBranch(Stem::Giap, Branch::Suu);
    }
}
