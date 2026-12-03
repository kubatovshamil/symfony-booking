<?php

namespace App\Event;

use App\Entity\Booking;

final readonly class BookingCancelledEvent
{
    public function __construct(public Booking $booking)
    {
    }
}
