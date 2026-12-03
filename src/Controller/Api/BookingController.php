<?php

namespace App\Controller\Api;

use App\Api\BookingPresenter;
use App\Domain\BookingManager;
use App\Domain\TimeSlot;
use App\Dto\BookingPayload;
use App\Entity\User;
use App\Exception\BookingException;
use App\Repository\BookingRepository;
use App\Repository\RoomRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/bookings')]
#[IsGranted('ROLE_USER')]
class BookingController extends AbstractController
{
    #[Route('', name: 'api_bookings_index', methods: ['GET'])]
    public function index(BookingRepository $bookings, BookingPresenter $presenter): JsonResponse
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json(['error' => 'Требуется авторизация.'], 401);
        }

        $items = $bookings->findBy(['user' => $user], ['startsAt' => 'DESC']);

        return $this->json([
            'data' => array_map(fn ($booking) => $presenter->toArray($booking), $items),
        ]);
    }

    #[Route('', name: 'api_bookings_create', methods: ['POST'])]
    public function create(
        #[MapRequestPayload] BookingPayload $payload,
        Request $request,
        RoomRepository $rooms,
        BookingManager $bookingManager,
        BookingPresenter $presenter,
    ): JsonResponse {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json(['error' => 'Требуется авторизация.'], 401);
        }

        $room = $rooms->findOneBy(['slug' => $payload->room, 'isActive' => true]);

        if (null === $room) {
            return $this->json(['error' => 'Комната не найдена.'], 404);
        }

        $start = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $payload->startsAt);
        $end = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $payload->endsAt);

        if (false === $start || false === $end) {
            return $this->json(['error' => 'Не удалось разобрать даты.'], 422);
        }

        try {
            $booking = $bookingManager->create($user, $room, new TimeSlot($start, $end), $payload->purpose);
        } catch (BookingException|\InvalidArgumentException $exception) {
            return $this->json(['error' => $exception->getMessage()], 422);
        }

        return $this->json($presenter->toArray($booking), 201);
    }
}
