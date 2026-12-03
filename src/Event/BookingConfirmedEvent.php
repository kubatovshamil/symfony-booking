<?php

namespace App\Event;

use App\Entity\Booking;

final readonly class BookingConfirmedEvent
{
    public function __construct(public Booking $booking)
    {
    }
}
