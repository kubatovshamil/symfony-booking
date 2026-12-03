<?php

namespace App\Controller\Admin;

use App\Entity\BookingStatus;
use App\Repository\BookingRepository;
use App\Repository\RoomRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'app_admin', methods: ['GET'])]
    public function __invoke(RoomRepository $rooms, BookingRepository $bookings): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'stats' => [
                'rooms' => $rooms->count([]),
                'bookings' => $bookings->count([]),
                'pending' => $bookings->countByStatus(BookingStatus::Pending),
                'confirmed' => $bookings->countByStatus(BookingStatus::Confirmed),
            ],
            'upcoming' => $bookings->findUpcoming(6),
        ]);
    }
}
