<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Calendar;

use LucNham\LunarCalendar\LunarDate;

/**
 * Single-pass formatter. Lunar tokens:
 *
 *   d  day, 2 digits          j  day
 *   m  month, 2 digits        n  month
 *   Y  year, 4 digits         y  year, 2 digits
 *   L  "+" when the month is leap, otherwise empty
 *   t  days in the month (29 or 30)
 *
 * Time and zone tokens (H, G, h, g, i, s, v, u, A, a, e, T, P, p, O, Z, U) are those of
 * DateTimeInterface::format(). Any other character is copied; "\" escapes the next character.
 *
 * @internal
 */
final class Formatter
{
    private const DATETIME_TOKENS = 'HGhgisvuAaeTPpOZU';

    public static function format(LunarDate $date, string $format): string
    {
        $out = '';
        $length = strlen($format);
        $dt = null;

        for ($i = 0; $i < $length; $i++) {
            $c = $format[$i];
            if ($c === '\\') {
                $out .= $format[++$i] ?? '';
                continue;
            }

            $out .= match ($c) {
                'd' => sprintf('%02d', $date->day),
                'j' => (string) $date->day,
                'm' => sprintf('%02d', $date->month),
                'n' => (string) $date->month,
                'Y' => sprintf('%04d', $date->year),
                'y' => sprintf('%02d', $date->year % 100),
                'L' => $date->isLeapMonth ? '+' : '',
                't' => (string) $date->daysInMonth(),
                default => str_contains(self::DATETIME_TOKENS, $c)
                    ? ($dt ??= $date->toDateTime())->format($c)
                    : $c,
            };
        }

        return $out;
    }
}
