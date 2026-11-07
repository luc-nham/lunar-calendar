<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Exceptions;

/**
 * A date string could not be parsed.
 */
final class InvalidFormatException extends \InvalidArgumentException implements LunarCalendarException
{
}
