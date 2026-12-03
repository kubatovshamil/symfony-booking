<?php

namespace App\Tests;

use App\Domain\TimeSlot;
use App\Entity\Booking;
use App\Entity\BookingStatus;
use App\Entity\Room;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

abstract class DatabaseTestCase extends WebTestCase
{
    private const DB_PATH = __DIR__.'/../var/test.db';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();

        self::ensureKernelShutdown();

        if (file_exists(self::DB_PATH)) {
            unlink(self::DB_PATH);
        }

        $this->client = static::createClient();

        $entityManager = $this->em();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
        $entityManager->clear();
    }

    protected function em(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }

    /**
     * @param list<string> $roles
     */
    protected function createUser(
        string $email = 'user@example.test',
        array $roles = ['ROLE_USER'],
        string $name = 'Тестовый пользователь',
    ): User {
        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);

        $user = (new User())
            ->setEmail($email)
            ->setName($name)
            ->setRoles($roles);

        $user->setPassword($hasher->hashPassword($user, 'password'));

        $this->em()->persist($user);
        $this->em()->flush();

        return $user;
    }

    protected function createRoom(
        string $slug = 'aurora',
        string $name = 'Aurora',
        bool $active = true,
    ): Room {
        $room = (new Room())
            ->setName($name)
            ->setSlug($slug)
            ->setDescription('Тестовая переговорная')
            ->setCapacity(6)
            ->setPricePerHour(1500)
            ->setIsActive($active);

        $this->em()->persist($room);
        $this->em()->flush();

        return $room;
    }

    protected function createBooking(
        User $user,
        Room $room,
        string $start = 'tomorrow 10:00',
        string $end = 'tomorrow 11:00',
        BookingStatus $status = BookingStatus::Confirmed,
        string $purpose = 'Тестовая встреча',
    ): Booking {
        $booking = new Booking(
            $user,
            $room,
            new TimeSlot(new \DateTimeImmutable($start), new \DateTimeImmutable($end)),
            $purpose,
        );

        $booking->setReference('BK-TEST-'.strtoupper(bin2hex(random_bytes(4))));
        $booking->setStatus($status);

        $this->em()->persist($booking);
        $this->em()->flush();

        return $booking;
    }
}
