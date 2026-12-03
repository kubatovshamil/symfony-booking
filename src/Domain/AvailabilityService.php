<?php

namespace App\Domain;

use App\Entity\Room;
use App\Repository\BookingRepository;
use Psr\Clock\ClockInterface;

/**
 * Строит часовую сетку доступности комнаты на день.
 */
class AvailabilityService
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * @return list<array{start: \DateTimeImmutable, end: \DateTimeImmutable, available: bool}>
     */
    public function slotsForDay(Room $room, \DateTimeImmutable $day): array
    {
        $opensAt = $day->setTime(BookingManager::OPEN_HOUR, 0);
        $closesAt = $day->setTime(BookingManager::CLOSE_HOUR, 0);

        $bookings = $this->bookings->findForRoomBetween($room, $opensAt, $closesAt);
        $earliestStart = $this->clock->now()->modify('+'.BookingManager::MIN_ADVANCE_MINUTES.' minutes');

        $slots = [];

        for ($start = $opensAt; $start < $closesAt; $start = $start->modify('+1 hour')) {
            $end = $start->modify('+1 hour');
            $slot = new TimeSlot($start, $end);

            $isBusy = false;
            foreach ($bookings as $booking) {
                if ($booking->getSlot()->overlaps($slot)) {
                    $isBusy = true;
                    break;
                }
            }

            $slots[] = [
                'start' => $start,
                'end' => $end,
                'available' => !$isBusy && $start >= $earliestStart,
            ];
        }

        return $slots;
    }
}
