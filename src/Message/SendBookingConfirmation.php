<?php

namespace App\Message;

final readonly class SendBookingConfirmation
{
    public function __construct(public int $bookingId)
    {
    }
}
