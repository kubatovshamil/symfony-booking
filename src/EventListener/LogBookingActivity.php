<?php

namespace App\EventListener;

use App\Event\BookingCancelledEvent;
use App\Event\BookingConfirmedEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: BookingCancelledEvent::class, method: 'onCancelled')]
#[AsEventListener(event: BookingConfirmedEvent::class, method: 'onConfirmed')]
final readonly class LogBookingActivity
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public function onCancelled(BookingCancelledEvent $event): void
    {
        $this->logger->info('Booking cancelled', [
            'reference' => $event->booking->getReference(),
            'user' => $event->booking->getUser()->getEmail(),
        ]);
    }

    public function onConfirmed(BookingConfirmedEvent $event): void
    {
        $this->logger->info('Booking confirmed', [
            'reference' => $event->booking->getReference(),
            'room' => $event->booking->getRoom()->getName(),
        ]);
    }
}
