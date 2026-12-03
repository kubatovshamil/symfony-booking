<?php

namespace App\Controller\Admin;

use App\Domain\BookingManager;
use App\Entity\Booking;
use App\Entity\BookingStatus;
use App\Entity\User;
use App\Exception\BookingException;
use App\Repository\BookingRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/bookings', name: 'app_admin_bookings_')]
class BookingController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, BookingRepository $bookings): Response
    {
        $status = BookingStatus::tryFrom((string) $request->query->get('status', ''));

        return $this->render('admin/bookings/index.html.twig', [
            'bookings' => $bookings->findFiltered($status),
            'statuses' => BookingStatus::options(),
            'currentStatus' => $status instanceof BookingStatus ? $status->value : '',
        ]);
    }

    #[Route('/{id}/confirm', name: 'confirm', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function confirm(
        Booking $booking,
        Request $request,
        BookingManager $bookingManager,
    ): Response {
        if (!$this->isCsrfTokenValid('confirm_booking_'.$booking->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Неверный CSRF-токен.');
        }

        try {
            $bookingManager->confirm($booking);
            $this->addFlash('success', 'Бронь подтверждена.');
        } catch (BookingException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_admin_bookings_index');
    }

    #[Route('/{id}/cancel', name: 'cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function cancel(
        Booking $booking,
        Request $request,
        BookingManager $bookingManager,
    ): Response {
        if (!$this->isCsrfTokenValid('cancel_admin_booking_'.$booking->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Неверный CSRF-токен.');
        }

        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        try {
            $bookingManager->cancel($booking, $user);
            $this->addFlash('success', 'Бронь отменена.');
        } catch (BookingException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_admin_bookings_index');
    }
}
