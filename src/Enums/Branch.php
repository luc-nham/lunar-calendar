<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Enums;

use LucNham\LunarCalendar\Calendar\Labels;

/**
 * Earthly Branches (Địa chi).
 */
enum Branch: int
{
    case Ty = 0;
    case Suu = 1;
    case Dan = 2;
    case Mao = 3;
    case Thin = 4;
    case Ti = 5;
    case Ngo = 6;
    case Mui = 7;
    case Than = 8;
    case Dau = 9;
    case Tuat = 10;
    case Hoi = 11;

    public static function at(int $index): self
    {
        return self::from((($index % 12) + 12) % 12);
    }

    public function label(string $locale = 'vi'): string
    {
        return Labels::get(Labels::BRANCHES, $this->value, $locale);
    }
}
