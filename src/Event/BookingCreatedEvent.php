<?php

namespace App\Event;

use App\Entity\Booking;

final readonly class BookingCreatedEvent
{
    public function __construct(public Booking $booking)
    {
    }
}
