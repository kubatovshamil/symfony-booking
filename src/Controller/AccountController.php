<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\BookingRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class AccountController extends AbstractController
{
    #[Route('/account/bookings', name: 'app_account_bookings', methods: ['GET'])]
    public function bookings(BookingRepository $bookings): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('account/bookings.html.twig', [
            'bookings' => $bookings->findBy(['user' => $user], ['startsAt' => 'DESC']),
        ]);
    }
}
