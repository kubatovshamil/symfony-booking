<?php

namespace App\Controller\Api;

use App\Api\RoomPresenter;
use App\Cache\RoomCache;
use App\Domain\AvailabilityService;
use App\Entity\Room;
use App\Repository\RoomRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/rooms')]
class RoomController extends AbstractController
{
    #[Route('', name: 'api_rooms_index', methods: ['GET'])]
    public function index(RoomRepository $rooms, RoomPresenter $presenter, RoomCache $cache): JsonResponse
    {
        $data = $cache->remember(
            fn (): array => array_map(
                fn (Room $room) => $presenter->toArray($room),
                $rooms->findActive(),
            ),
        );

        return $this->json(['data' => $data]);
    }

    #[Route('/{slug}/availability', name: 'api_room_availability', methods: ['GET'])]
    public function availability(
        string $slug,
        Request $request,
        RoomRepository $rooms,
        AvailabilityService $availability,
    ): JsonResponse {
        $room = $rooms->findOneBy(['slug' => $slug, 'isActive' => true]);

        if (null === $room) {
            return $this->json(['error' => 'Комната не найдена.'], 404);
        }

        $date = $request->query->get('date');

        if (!is_string($date) || '' === $date) {
            return $this->json(['error' => 'Параметр date обязателен в формате YYYY-MM-DD.'], 422);
        }

        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (false === $day) {
            return $this->json(['error' => 'Некорректная дата. Используйте YYYY-MM-DD.'], 422);
        }

        $slots = array_map(
            fn (array $slot) => [
                'start' => $slot['start']->format('H:i'),
                'end' => $slot['end']->format('H:i'),
                'available' => $slot['available'],
            ],
            $availability->slotsForDay($room, $day),
        );

        return $this->json([
            'room' => $room->getSlug(),
            'date' => $day->format('Y-m-d'),
            'slots' => $slots,
        ]);
    }
}
