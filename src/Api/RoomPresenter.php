<?php

namespace App\Api;

use App\Entity\Room;

final class RoomPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Room $room): array
    {
        return [
            'id' => $room->getId(),
            'name' => $room->getName(),
            'slug' => $room->getSlug(),
            'description' => $room->getDescription(),
            'capacity' => $room->getCapacity(),
            'price_per_hour' => $room->getPricePerHour(),
            'image_url' => $room->getImageUrl(),
        ];
    }
}
