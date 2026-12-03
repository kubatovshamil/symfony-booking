<?php

namespace App\EventListener;

use App\Domain\AvailabilityService;
use App\Event\BookingCancelledEvent;
use App\Event\BookingCreatedEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\Cache\CacheInterface;

#[AsEventListener(event: BookingCreatedEvent::class)]
#[AsEventListener(event: BookingCancelledEvent::class)]
final readonly class InvalidateAvailabilityCache
{
    public function __construct(private CacheInterface $cache)
    {
    }

    public function __invoke(BookingCreatedEvent|BookingCancelledEvent $event): void
    {
        $booking = $event->booking;

        $this->cache->delete(
            AvailabilityService::cacheKey($booking->getRoom(), $booking->getStartsAt()),
        );
    }
}
