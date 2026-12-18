<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Enums;

/**
 * When the month (and, at Lập xuân, the year) of the solar term calendar changes.
 */
enum TermBoundary: string
{
    /**
     * At the exact instant the sectional term (tiết) begins, to the second.
     */
    case Exact = 'exact';

    /**
     * From the start of the day on which the sectional term begins (00:00 or 23:00 depending
     * on DayStart): the whole day of the term already belongs to the new month.
     */
    case StartOfDay = 'start_of_day';
}
