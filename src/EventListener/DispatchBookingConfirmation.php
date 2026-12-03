<?php

namespace App\EventListener;

use App\Event\BookingCreatedEvent;
use App\Message\SendBookingConfirmation;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsEventListener(event: BookingCreatedEvent::class)]
final readonly class DispatchBookingConfirmation
{
    public function __construct(private MessageBusInterface $bus)
    {
    }

    public function __invoke(BookingCreatedEvent $event): void
    {
        $this->bus->dispatch(new SendBookingConfirmation($event->booking->getId()));
    }
}
