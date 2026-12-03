<?php

namespace App\Controller;

use App\Domain\AvailabilityService;
use App\Form\BookingFormType;
use App\Form\Model\BookingFormData;
use App\Repository\RoomRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RoomController extends AbstractController
{
    #[Route('/rooms', name: 'app_rooms', methods: ['GET'])]
    public function index(RoomRepository $rooms): Response
    {
        return $this->render('room/index.html.twig', [
            'rooms' => $rooms->findActive(),
        ]);
    }

    #[Route('/rooms/{slug}', name: 'app_room_show', methods: ['GET'])]
    public function show(
        string $slug,
        Request $request,
        RoomRepository $rooms,
        AvailabilityService $availability,
    ): Response {
        $room = $rooms->findOneBy(['slug' => $slug, 'isActive' => true]);

        if (null === $room) {
            throw $this->createNotFoundException('Комната не найдена.');
        }

        $day = $this->resolveDay($request);
        $slots = $availability->slotsForDay($room, $day);

        $formData = new BookingFormData();
        $formData->date = $day;
        $formData->startTime = $day->setTime(10, 0);
        $formData->endTime = $day->setTime(11, 0);

        $bookingForm = $this->createForm(BookingFormType::class, $formData, [
            'action' => $this->generateUrl('app_booking_create', ['slug' => $room->getSlug()]),
        ]);

        return $this->render('room/show.html.twig', [
            'room' => $room,
            'day' => $day,
            'slots' => $slots,
            'bookingForm' => $bookingForm->createView(),
        ]);
    }

    private function resolveDay(Request $request): \DateTimeImmutable
    {
        $date = $request->query->get('date');

        if (is_string($date) && '' !== $date) {
            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

            if (false !== $parsed) {
                return $parsed;
            }
        }

        return new \DateTimeImmutable('today');
    }
}
