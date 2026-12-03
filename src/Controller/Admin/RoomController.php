<?php

namespace App\Controller\Admin;

use App\Cache\RoomCache;
use App\Entity\Room;
use App\Form\RoomType;
use App\Repository\BookingRepository;
use App\Repository\RoomRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/rooms', name: 'app_admin_rooms_')]
class RoomController extends AbstractController
{
    public function __construct(private readonly RoomCache $cache)
    {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(RoomRepository $rooms, BookingRepository $bookings): Response
    {
        $roomList = $rooms->findBy([], ['name' => 'ASC']);

        $counts = [];
        foreach ($roomList as $room) {
            $counts[$room->getId()] = $bookings->countForRoom($room);
        }

        return $this->render('admin/rooms/index.html.twig', [
            'rooms' => $roomList,
            'bookingCounts' => $counts,
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $room = (new Room())->setIsActive(true);
        $form = $this->createForm(RoomType::class, $room);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($room);
            $entityManager->flush();
            $this->cache->invalidate();

            $this->addFlash('success', 'Комната добавлена.');

            return $this->redirectToRoute('app_admin_rooms_index');
        }

        return $this->render('admin/rooms/form.html.twig', [
            'form' => $form->createView(),
            'room' => $room,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Room $room, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(RoomType::class, $room);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->cache->invalidate();
            $this->addFlash('success', 'Комната обновлена.');

            return $this->redirectToRoute('app_admin_rooms_index');
        }

        return $this->render('admin/rooms/form.html.twig', [
            'form' => $form->createView(),
            'room' => $room,
        ]);
    }

    #[Route('/{id}/toggle', name: 'toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggle(
        Room $room,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        if (!$this->isCsrfTokenValid('toggle_room_'.$room->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Неверный CSRF-токен.');
        }

        $room->setIsActive(!$room->isActive());
        $entityManager->flush();
        $this->cache->invalidate();

        $this->addFlash('success', $room->isActive() ? 'Комната включена.' : 'Комната скрыта.');

        return $this->redirectToRoute('app_admin_rooms_index');
    }

    #[Route('/{id}', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        Room $room,
        Request $request,
        BookingRepository $bookings,
        EntityManagerInterface $entityManager,
    ): Response {
        if (!$this->isCsrfTokenValid('delete_room_'.$room->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Неверный CSRF-токен.');
        }

        if ($bookings->countForRoom($room) > 0) {
            $this->addFlash('error', 'Нельзя удалить комнату с историей броней. Сначала скройте её.');

            return $this->redirectToRoute('app_admin_rooms_index');
        }

        $entityManager->remove($room);
        $entityManager->flush();
        $this->cache->invalidate();

        $this->addFlash('success', 'Комната удалена.');

        return $this->redirectToRoute('app_admin_rooms_index');
    }
}
