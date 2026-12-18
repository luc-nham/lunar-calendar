<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar;

use LucNham\LunarCalendar\Calendar\Labels;
use LucNham\LunarCalendar\Enums\Branch;
use LucNham\LunarCalendar\Enums\Stem;
use LucNham\LunarCalendar\Exceptions\InvalidLunarDateException;

/**
 * A pair of a Heavenly Stem and an Earthly Branch (can chi), e.g. "Giáp Thìn".
 */
final class StemBranch implements \Stringable, \JsonSerializable
{
    public function __construct(
        public readonly Stem $stem,
        public readonly Branch $branch,
    ) {
        if ($stem->value % 2 !== $branch->value % 2) {
            throw new InvalidLunarDateException(sprintf(
                'Invalid stem-branch pair "%s %s": stem and branch must have the same parity.',
                $stem->label(),
                $branch->label(),
            ));
        }
    }

    /**
     * Position in the sexagenary cycle, 0 (Giáp Tý) .. 59 (Quý Hợi).
     */
    public function index(): int
    {
        return (6 * $this->stem->value - 5 * $this->branch->value + 60) % 60;
    }

    public function label(string $locale = 'vi'): string
    {
        $separator = Labels::baseLocale($locale) === 'zh' ? '' : ' ';

        return $this->stem->label($locale) . $separator . $this->branch->label($locale);
    }

    public function __toString(): string
    {
        return $this->label();
    }

    public function jsonSerialize(): string
    {
        return $this->label();
    }
}
