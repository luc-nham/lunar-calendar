<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Exceptions;

/**
 * The lunar date does not exist (e.g. day 30 of a 29-day month, a leap month the year does not have).
 */
final class InvalidLunarDateException extends \InvalidArgumentException implements LunarCalendarException
{
}
