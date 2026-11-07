<?php

declare(strict_types=1);

namespace LucNham\LunarCalendar;

use DateTimeImmutable;
use LucNham\LunarCalendar\Enums\SolarTerm;

/**
 * A solar term together with the moment it begins.
 */
final class SolarTermMoment implements \JsonSerializable
{
    public function __construct(
        public readonly SolarTerm $term,
        public readonly DateTimeImmutable $start,
    ) {
    }

    /**
     * The following term (its start is this term's end).
     */
    public function next(): self
    {
        $term = $this->term->next();
        $start = $term->in((int) $this->start->format('Y'), $this->start->getTimezone());
        if ($start <= $this->start) {
            $start = $term->in((int) $this->start->format('Y') + 1, $this->start->getTimezone());
        }

        return new self($term, $start);
    }

    public function previous(): self
    {
        $term = $this->term->previous();
        $start = $term->in((int) $this->start->format('Y'), $this->start->getTimezone());
        if ($start >= $this->start) {
            $start = $term->in((int) $this->start->format('Y') - 1, $this->start->getTimezone());
        }

        return new self($term, $start);
    }

    public function end(): DateTimeImmutable
    {
        return $this->next()->start;
    }

    /**
     * @return array{term: string, name: string, start: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'term' => $this->term->name,
            'name' => $this->term->label(),
            'start' => $this->start->format(DATE_ATOM),
        ];
    }
}
