<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar\Exceptions;

/**
 * The date lies outside the supported range of lunar years (see LunarYear::MIN and LunarYear::MAX).
 */
final class OutOfRangeException extends \OutOfRangeException implements LunarCalendarException
{
}
