<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Enums;

/**
 * When a day begins in the solar term calendar (SolarTermDate).
 */
enum DayStart: string
{
    /**
     * The day changes at 00:00 (civil calendar, almanacs).
     */
    case Midnight = 'midnight';

    /**
     * The day changes at 23:00, the start of the hour of Tý (Lục Nhâm, Tứ trụ by some schools).
     * From 23:00 the day pillar is already the next day's.
     */
    case Hour23 = 'hour23';

    /**
     * Hour of the civil clock at which the day begins: 0 or 23.
     */
    public function hour(): int
    {
        return $this === self::Midnight ? 0 : 23;
    }
}
