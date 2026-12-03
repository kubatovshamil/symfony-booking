<?php

namespace App\Controller;

use App\Domain\BookingManager;
use App\Domain\TimeSlot;
use App\Entity\Booking;
use App\Entity\User;
use App\Exception\BookingException;
use App\Form\BookingFormType;
use App\Form\Model\BookingFormData;
use App\Repository\BookingRepository;
use App\Repository\RoomRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class BookingController extends AbstractController
{
    #[Route('/rooms/{slug}/book', name: 'app_booking_create', methods: ['POST'])]
    public function create(
        string $slug,
        Request $request,
        RoomRepository $rooms,
        BookingManager $bookingManager,
    ): Response {
        $room = $rooms->findOneBy(['slug' => $slug, 'isActive' => true]);

        if (null === $room) {
            throw $this->createNotFoundException('Комната не найдена.');
        }

        $data = new BookingFormData();
        $form = $this->createForm(BookingFormType::class, $data);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            foreach ($form->getErrors(true) as $error) {
                $this->addFlash('error', $error->getMessage());
            }

            return $this->redirectToRoute('app_room_show', ['slug' => $slug]);
        }

        try {
            $slot = new TimeSlot(
                $this->combine($data->date, $data->startTime),
                $this->combine($data->date, $data->endTime),
            );

            $booking = $bookingManager->create($this->currentUser(), $room, $slot, $data->purpose);
        } catch (BookingException|\InvalidArgumentException $exception) {
            $this->addFlash('error', $exception->getMessage());

            return $this->redirectToRoute('app_room_show', ['slug' => $slug]);
        }

        $this->addFlash('success', "Бронь {$booking->getReference()} создана. Мы отправили письмо с деталями.");

        return $this->redirectToRoute('app_account_bookings');
    }

    #[Route('/account/bookings/{id}/cancel', name: 'app_booking_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function cancel(
        int $id,
        Request $request,
        BookingRepository $bookings,
        BookingManager $bookingManager,
    ): Response {
        if (!$this->isCsrfTokenValid('cancel_booking_'.$id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Неверный CSRF-токен.');
        }

        $booking = $bookings->find($id);

        if (!$booking instanceof Booking) {
            throw $this->createNotFoundException('Бронь не найдена.');
        }

        try {
            $bookingManager->cancel($booking, $this->currentUser());
            $this->addFlash('success', 'Бронь отменена.');
        } catch (BookingException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_account_bookings');
    }

    private function combine(\DateTimeImmutable $date, \DateTimeImmutable $time): \DateTimeImmutable
    {
        return $date->setTime(
            (int) $time->format('H'),
            (int) $time->format('i'),
        );
    }

    private function currentUser(): User
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
