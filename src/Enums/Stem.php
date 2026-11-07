<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Enums;

use LucNham\LunarCalendar\Calendar\Labels;

/**
 * Heavenly Stems (Thiên can).
 */
enum Stem: int
{
    case Giap = 0;
    case At = 1;
    case Binh = 2;
    case Dinh = 3;
    case Mau = 4;
    case Ky = 5;
    case Canh = 6;
    case Tan = 7;
    case Nham = 8;
    case Quy = 9;

    public static function at(int $index): self
    {
        return self::from((($index % 10) + 10) % 10);
    }

    public function label(string $locale = 'vi'): string
    {
        return Labels::get(Labels::STEMS, $this->value, $locale);
    }
}
