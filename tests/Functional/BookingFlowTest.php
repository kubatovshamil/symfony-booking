<?php

namespace App\Tests\Functional;

use App\Entity\BookingStatus;
use App\Repository\BookingRepository;
use App\Tests\DatabaseTestCase;
use Symfony\Bundle\FrameworkBundle\Test\MailerAssertionsTrait;

class BookingFlowTest extends DatabaseTestCase
{
    use MailerAssertionsTrait;

    public function testUserCanCreateBookingAndReceivesEmail(): void
    {
        $client = $this->client;
        $user = $this->createUser('booking@example.test');
        $room = $this->createRoom('aurora', 'Aurora');

        $client->loginUser($user);
        $client->request('GET', '/rooms/aurora');

        $client->submitForm('Создать бронь', [
            'booking_form[date]' => (new \DateTimeImmutable('tomorrow'))->format('Y-m-d'),
            'booking_form[startTime]' => '10:00',
            'booking_form[endTime]' => '11:30',
            'booking_form[purpose]' => 'Планёрка команды',
        ]);

        $this->assertResponseRedirects('/account/bookings');

        $booking = self::getContainer()->get(BookingRepository::class)->findOneBy([]);

        $this->assertNotNull($booking);
        $this->assertSame(BookingStatus::Pending, $booking->getStatus());
        $this->assertSame('Планёрка команды', $booking->getPurpose());
        $this->assertSame($room->getId(), $booking->getRoom()->getId());
        $this->assertSame($user->getId(), $booking->getUser()->getId());
        $this->assertSame(90, $booking->durationInMinutes());

        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertNotNull($email);
        $this->assertEmailAddressContains($email, 'To', 'booking@example.test');
        $this->assertEmailSubjectContains($email, $booking->getReference());
    }

    public function testOverlappingBookingIsRejected(): void
    {
        $client = $this->client;
        $user = $this->createUser();
        $room = $this->createRoom();
        $this->createBooking($user, $room, 'tomorrow 10:00', 'tomorrow 11:00', BookingStatus::Confirmed);

        $client->loginUser($user);
        $client->request('GET', '/rooms/aurora');
        $client->submitForm('Создать бронь', [
            'booking_form[date]' => (new \DateTimeImmutable('tomorrow'))->format('Y-m-d'),
            'booking_form[startTime]' => '10:30',
            'booking_form[endTime]' => '11:30',
            'booking_form[purpose]' => 'Пересекающаяся встреча',
        ]);

        $client->followRedirect();

        $this->assertSelectorTextContains('.flash--error', 'уже занято');
        $this->assertSame(1, self::getContainer()->get(BookingRepository::class)->count([]));
    }

    public function testBookingOutsideWorkingHoursIsRejected(): void
    {
        $client = $this->client;
        $user = $this->createUser();
        $this->createRoom();

        $client->loginUser($user);
        $client->request('GET', '/rooms/aurora');
        $client->submitForm('Создать бронь', [
            'booking_form[date]' => (new \DateTimeImmutable('tomorrow'))->format('Y-m-d'),
            'booking_form[startTime]' => '08:00',
            'booking_form[endTime]' => '09:00',
            'booking_form[purpose]' => 'Слишком рано',
        ]);

        $client->followRedirect();

        $this->assertSelectorTextContains('.flash--error', 'с 09:00 до 20:00');
        $this->assertSame(0, self::getContainer()->get(BookingRepository::class)->count([]));
    }

    public function testBookingLongerThanFourHoursIsRejected(): void
    {
        $client = $this->client;
        $user = $this->createUser();
        $this->createRoom();

        $client->loginUser($user);
        $client->request('GET', '/rooms/aurora');
        $client->submitForm('Создать бронь', [
            'booking_form[date]' => (new \DateTimeImmutable('tomorrow'))->format('Y-m-d'),
            'booking_form[startTime]' => '10:00',
            'booking_form[endTime]' => '15:00',
            'booking_form[purpose]' => 'Слишком долго',
        ]);

        $client->followRedirect();

        $this->assertSelectorTextContains('.flash--error', 'Максимальная длительность');
        $this->assertSame(0, self::getContainer()->get(BookingRepository::class)->count([]));
    }

    public function testUserCanCancelOwnBooking(): void
    {
        $client = $this->client;
        $user = $this->createUser();
        $room = $this->createRoom();
        $booking = $this->createBooking($user, $room);

        $client->loginUser($user);
        $client->request('GET', '/account/bookings');
        $client->submitForm('Отменить');

        $client->followRedirect();

        $this->assertSelectorTextContains('.flash--success', 'отменена');

        $fresh = self::getContainer()->get(BookingRepository::class)->find($booking->getId());
        $this->assertSame(BookingStatus::Cancelled, $fresh->getStatus());
    }

    public function testAdminCanConfirmPendingBooking(): void
    {
        $client = $this->client;
        $user = $this->createUser();
        $admin = $this->createUser('admin@example.test', ['ROLE_ADMIN'], 'Админ');
        $room = $this->createRoom();
        $booking = $this->createBooking($user, $room, 'tomorrow 10:00', 'tomorrow 11:00', BookingStatus::Pending);

        $client->loginUser($admin);
        $client->request('GET', '/admin/bookings');
        $client->submitForm('Подтвердить');

        $client->followRedirect();

        $this->assertSelectorTextContains('.flash--success', 'подтверждена');

        $fresh = self::getContainer()->get(BookingRepository::class)->find($booking->getId());
        $this->assertSame(BookingStatus::Confirmed, $fresh->getStatus());
    }
}
