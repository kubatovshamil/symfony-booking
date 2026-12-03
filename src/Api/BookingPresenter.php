<?php

namespace App\Api;

use App\Entity\Booking;

final class BookingPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Booking $booking): array
    {
        return [
            'id' => $booking->getId(),
            'reference' => $booking->getReference(),
            'room' => [
                'id' => $booking->getRoom()->getId(),
                'name' => $booking->getRoom()->getName(),
                'slug' => $booking->getRoom()->getSlug(),
            ],
            'user' => [
                'name' => $booking->getUser()->getName(),
                'email' => $booking->getUser()->getEmail(),
            ],
            'starts_at' => $booking->getStartsAt()->format(\DateTimeInterface::ATOM),
            'ends_at' => $booking->getEndsAt()->format(\DateTimeInterface::ATOM),
            'duration_minutes' => $booking->durationInMinutes(),
            'purpose' => $booking->getPurpose(),
            'status' => $booking->getStatus()->value,
            'status_label' => $booking->getStatus()->label(),
            'created_at' => $booking->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ];
    }
}
