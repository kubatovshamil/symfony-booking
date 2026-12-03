<?php

namespace App\Domain;

/**
 * Полуинтервал [start, end): конец не включается.
 * Валидация пересечений опирается именно на это правило.
 */
final readonly class TimeSlot
{
    public function __construct(
        public \DateTimeImmutable $start,
        public \DateTimeImmutable $end,
    ) {
        if ($end <= $start) {
            throw new \InvalidArgumentException('Время окончания должно быть позже времени начала.');
        }
    }

    public function durationInMinutes(): int
    {
        return intdiv($this->end->getTimestamp() - $this->start->getTimestamp(), 60);
    }

    public function overlaps(self $other): bool
    {
        return $this->start < $other->end && $this->end > $other->start;
    }

    public function isOnSameDay(): bool
    {
        return $this->start->format('Y-m-d') === $this->end->format('Y-m-d');
    }

    public function startsInPast(\DateTimeImmutable $now): bool
    {
        return $this->start < $now;
    }

    public function isWithin(\DateTimeImmutable $opensAt, \DateTimeImmutable $closesAt): bool
    {
        return $this->start >= $opensAt && $this->end <= $closesAt;
    }
}
