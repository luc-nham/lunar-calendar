<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Calendar;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use LucNham\LunarCalendar\CalendarZone;
use LucNham\LunarCalendar\Exceptions\InvalidFormatException;
use LucNham\LunarCalendar\LunarDate;

/**
 * Reads a moment given as a DateTimeInterface, a LunarDate, a Unix timestamp or a date string.
 *
 * @internal
 */
final class Instant
{
    /**
     * When $timezone is given, the instant is converted to it (strings without an offset are read
     * in it). Otherwise DateTimeInterface, LunarDate and strings with an offset keep their own time
     * zone, and timestamps and bare strings use the default calendar zone's offset (+07:00).
     */
    public static function from(
        DateTimeInterface|LunarDate|string|int $when,
        ?DateTimeZone $timezone = null,
    ): DateTimeImmutable {
        $fallback = $timezone ?? CalendarZone::default()->timezone();

        if ($when instanceof LunarDate) {
            $dt = $when->toDateTime();
        } elseif ($when instanceof DateTimeInterface) {
            $dt = DateTimeImmutable::createFromInterface($when);
        } elseif (is_int($when)) {
            $dt = (new DateTimeImmutable('@' . $when))->setTimezone($fallback);
        } else {
            try {
                $dt = new DateTimeImmutable($when, $fallback);
            } catch (\Exception $e) {
                throw new InvalidFormatException("Invalid date: \"{$when}\".", 0, $e);
            }
        }

        return $timezone !== null ? $dt->setTimezone($timezone) : $dt;
    }

    /**
     * Unix time with the fraction of a second.
     */
    public static function unix(DateTimeInterface $dt): float
    {
        return $dt->getTimestamp() + ((int) $dt->format('u')) / 1e6;
    }
}
