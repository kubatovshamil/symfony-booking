<?php

namespace App\DataFixtures;

use App\Domain\TimeSlot;
use App\Entity\Booking;
use App\Entity\BookingStatus;
use App\Entity\Room;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Идемпотентный набор демо-данных: используется и фикстурами, и docker-командой.
 */
class DemoDataSeeder
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function seed(): bool
    {
        if ($this->users->count([]) > 0) {
            return false;
        }

        $admin = (new User())
            ->setEmail('admin@booking.test')
            ->setName('Администратор')
            ->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'password'));

        $user = (new User())
            ->setEmail('user@booking.test')
            ->setName('Анна Смирнова')
            ->setRoles(['ROLE_USER']);
        $user->setPassword($this->passwordHasher->hashPassword($user, 'password'));

        $this->entityManager->persist($admin);
        $this->entityManager->persist($user);

        $rooms = [
            ['Aurora', 'aurora', 'Светлая переговорная с панорамным окном и телевизором для презентаций.', 8, 1800, '/images/rooms/aurora.svg'],
            ['Focus', 'focus', 'Компактная комната для созвонов и парных встреч. Шумоизоляция и большой монитор.', 4, 1200, '/images/rooms/focus.svg'],
            ['Horizon', 'horizon', 'Большой зал для воркшопов и встреч команды до 12 человек.', 12, 2600, '/images/rooms/horizon.svg'],
            ['Loft', 'loft', 'Неформальное пространство с диванами и кофе-поинтом.', 6, 1500, '/images/rooms/loft.svg'],
        ];

        $roomEntities = [];

        foreach ($rooms as [$name, $slug, $description, $capacity, $price, $imageUrl]) {
            $room = (new Room())
                ->setName($name)
                ->setSlug($slug)
                ->setDescription($description)
                ->setCapacity($capacity)
                ->setPricePerHour($price)
                ->setImageUrl($imageUrl)
                ->setIsActive(true);

            $this->entityManager->persist($room);
            $roomEntities[$slug] = $room;
        }

        $demoBookings = [
            ['aurora', 'tomorrow 10:00', 'tomorrow 11:30', 'Планёрка продуктовой команды', BookingStatus::Confirmed],
            ['aurora', 'tomorrow 14:00', 'tomorrow 16:00', 'Демо для заказчика', BookingStatus::Pending],
            ['focus', 'tomorrow 12:00', 'tomorrow 13:00', 'Созвон с кандидатом', BookingStatus::Confirmed],
            ['horizon', 'tomorrow 09:30', 'tomorrow 12:30', 'Воркшоп по квартальному планированию', BookingStatus::Pending],
            ['loft', 'tomorrow 17:00', 'tomorrow 18:00', 'Ретро спринта', BookingStatus::Confirmed],
        ];

        foreach ($demoBookings as $index => [$roomSlug, $start, $end, $purpose, $status]) {
            $booking = new Booking(
                $user,
                $roomEntities[$roomSlug],
                new TimeSlot(new \DateTimeImmutable($start), new \DateTimeImmutable($end)),
                $purpose,
            );
            $booking->setReference(sprintf('BK-DEMO-%04d', $index + 1));
            $booking->setStatus($status);
            $this->entityManager->persist($booking);
        }

        $this->entityManager->flush();

        return true;
    }
}
