<?php

namespace App\Domain;

use App\Entity\Room;
use App\Repository\BookingRepository;
use Psr\Clock\ClockInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Строит часовую сетку доступности комнаты на день.
 * Результат кэшируется, а события брони удаляют затронутый день.
 */
class AvailabilityService
{
    private const CACHE_TTL_SECONDS = 300;

    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly ClockInterface $clock,
        private readonly CacheInterface $cache,
    ) {
    }

    /**
     * @return list<array{start: \DateTimeImmutable, end: \DateTimeImmutable, available: bool}>
     */
    public function slotsForDay(Room $room, \DateTimeImmutable $day): array
    {
        return $this->cache->get(
            self::cacheKey($room, $day),
            function (ItemInterface $item) use ($room, $day): array {
                $item->expiresAfter(self::CACHE_TTL_SECONDS);

                return $this->buildSlots($room, $day);
            },
        );
    }

    public static function cacheKey(Room $room, \DateTimeImmutable $day): string
    {
        return sprintf('availability.%d.%s', $room->getId(), $day->format('Y-m-d'));
    }

    /**
     * @return list<array{start: \DateTimeImmutable, end: \DateTimeImmutable, available: bool}>
     */
    private function buildSlots(Room $room, \DateTimeImmutable $day): array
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
