<?php

namespace App\Tests\Unit;

use App\Domain\TimeSlot;
use PHPUnit\Framework\TestCase;

class TimeSlotTest extends TestCase
{
    public function testDurationIsCalculatedInMinutes(): void
    {
        $slot = new TimeSlot(
            new \DateTimeImmutable('2026-12-04 10:00'),
            new \DateTimeImmutable('2026-12-04 11:30'),
        );

        $this->assertSame(90, $slot->durationInMinutes());
    }

    public function testItDetectsOverlappingSlots(): void
    {
        $slot = new TimeSlot(
            new \DateTimeImmutable('2026-12-04 10:00'),
            new \DateTimeImmutable('2026-12-04 11:00'),
        );

        $overlapping = new TimeSlot(
            new \DateTimeImmutable('2026-12-04 10:30'),
            new \DateTimeImmutable('2026-12-04 11:30'),
        );

        $adjacent = new TimeSlot(
            new \DateTimeImmutable('2026-12-04 11:00'),
            new \DateTimeImmutable('2026-12-04 12:00'),
        );

        $this->assertTrue($slot->overlaps($overlapping));
        $this->assertTrue($overlapping->overlaps($slot));
        $this->assertFalse($slot->overlaps($adjacent));
        $this->assertFalse($adjacent->overlaps($slot));
    }

    public function testEndMustBeAfterStart(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new TimeSlot(
            new \DateTimeImmutable('2026-12-04 11:00'),
            new \DateTimeImmutable('2026-12-04 10:00'),
        );
    }

    public function testSlotMustBeWithinWorkingHours(): void
    {
        $opensAt = new \DateTimeImmutable('2026-12-04 09:00');
        $closesAt = new \DateTimeImmutable('2026-12-04 20:00');

        $inside = new TimeSlot(
            new \DateTimeImmutable('2026-12-04 09:00'),
            new \DateTimeImmutable('2026-12-04 10:00'),
        );

        $outside = new TimeSlot(
            new \DateTimeImmutable('2026-12-04 08:00'),
            new \DateTimeImmutable('2026-12-04 10:00'),
        );

        $this->assertTrue($inside->isWithin($opensAt, $closesAt));
        $this->assertFalse($outside->isWithin($opensAt, $closesAt));
    }

    public function testItKnowsWhetherSlotIsInPast(): void
    {
        $now = new \DateTimeImmutable('2026-12-04 12:00');

        $past = new TimeSlot(
            new \DateTimeImmutable('2026-12-04 10:00'),
            new \DateTimeImmutable('2026-12-04 11:00'),
        );

        $future = new TimeSlot(
            new \DateTimeImmutable('2026-12-04 13:00'),
            new \DateTimeImmutable('2026-12-04 14:00'),
        );

        $this->assertTrue($past->startsInPast($now));
        $this->assertFalse($future->startsInPast($now));
    }
}
