<?php

namespace App\Tests\Functional;

use App\Repository\BookingRepository;
use App\Tests\DatabaseTestCase;

class ApiTest extends DatabaseTestCase
{
    public function testRoomsApiReturnsActiveRooms(): void
    {
        $client = $this->client;
        $this->createRoom('aurora', 'Aurora');
        $this->createRoom('hidden', 'Скрытая', false);

        $client->request('GET', '/api/rooms');

        $this->assertResponseIsSuccessful();
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertCount(1, $payload['data']);
        $this->assertSame('aurora', $payload['data'][0]['slug']);
        $this->assertArrayHasKey('price_per_hour', $payload['data'][0]);
    }

    public function testAvailabilityEndpointMarksBookedSlots(): void
    {
        $client = $this->client;
        $user = $this->createUser();
        $room = $this->createRoom();
        $this->createBooking($user, $room, 'tomorrow 10:00', 'tomorrow 11:00');

        $date = (new \DateTimeImmutable('tomorrow'))->format('Y-m-d');
        $client->request('GET', '/api/rooms/aurora/availability?date='.$date);

        $this->assertResponseIsSuccessful();
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $slots = [];
        foreach ($payload['slots'] as $slot) {
            $slots[$slot['start']] = $slot['available'];
        }

        $this->assertFalse($slots['10:00']);
        $this->assertTrue($slots['12:00']);
    }

    public function testBookingCreationRequiresAuthentication(): void
    {
        $client = $this->client;
        $this->createRoom();

        $client->request(
            'POST',
            '/api/bookings',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'room' => 'aurora',
                'startsAt' => (new \DateTimeImmutable('tomorrow 10:00'))->format('Y-m-d H:i'),
                'endsAt' => (new \DateTimeImmutable('tomorrow 11:00'))->format('Y-m-d H:i'),
                'purpose' => 'API-встреча',
            ], JSON_THROW_ON_ERROR),
        );

        $this->assertResponseStatusCodeSame(401);
    }

    public function testAuthenticatedUserCanCreateBookingViaApi(): void
    {
        $client = $this->client;
        $user = $this->createUser('api@example.test');
        $this->createRoom('aurora', 'Aurora');

        $client->request(
            'POST',
            '/api/bookings',
            [],
            [],
            [
                'PHP_AUTH_USER' => $user->getEmail(),
                'PHP_AUTH_PW' => 'password',
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode([
                'room' => 'aurora',
                'startsAt' => (new \DateTimeImmutable('tomorrow 14:00'))->format('Y-m-d H:i'),
                'endsAt' => (new \DateTimeImmutable('tomorrow 15:00'))->format('Y-m-d H:i'),
                'purpose' => 'API-встреча',
            ], JSON_THROW_ON_ERROR),
        );

        $this->assertResponseStatusCodeSame(201);

        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('aurora', $payload['room']['slug']);
        $this->assertSame('pending', $payload['status']);

        $booking = self::getContainer()->get(BookingRepository::class)->findOneBy([]);
        $this->assertNotNull($booking);
        $this->assertSame('API-встреча', $booking->getPurpose());
    }

    public function testApiRejectsOverlappingBooking(): void
    {
        $client = $this->client;
        $user = $this->createUser('api@example.test');
        $room = $this->createRoom();
        $this->createBooking($user, $room, 'tomorrow 10:00', 'tomorrow 11:00');

        $client->request(
            'POST',
            '/api/bookings',
            [],
            [],
            [
                'PHP_AUTH_USER' => $user->getEmail(),
                'PHP_AUTH_PW' => 'password',
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode([
                'room' => 'aurora',
                'startsAt' => (new \DateTimeImmutable('tomorrow 10:30'))->format('Y-m-d H:i'),
                'endsAt' => (new \DateTimeImmutable('tomorrow 11:30'))->format('Y-m-d H:i'),
                'purpose' => 'Пересечение',
            ], JSON_THROW_ON_ERROR),
        );

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(1, self::getContainer()->get(BookingRepository::class)->count([]));
    }

    public function testBookingCreationInvalidatesAvailabilityCache(): void
    {
        $client = $this->client;
        $client->disableReboot();

        $user = $this->createUser('cache@example.test');
        $this->createRoom('aurora', 'Aurora');
        $date = (new \DateTimeImmutable('tomorrow'))->format('Y-m-d');

        $client->request('GET', '/api/rooms/aurora/availability?date='.$date);
        $this->assertResponseIsSuccessful();

        $first = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $slots = [];
        foreach ($first['slots'] as $slot) {
            $slots[$slot['start']] = $slot['available'];
        }
        $this->assertTrue($slots['10:00']);

        $client->request(
            'POST',
            '/api/bookings',
            [],
            [],
            [
                'PHP_AUTH_USER' => $user->getEmail(),
                'PHP_AUTH_PW' => 'password',
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode([
                'room' => 'aurora',
                'startsAt' => (new \DateTimeImmutable('tomorrow 10:00'))->format('Y-m-d H:i'),
                'endsAt' => (new \DateTimeImmutable('tomorrow 11:00'))->format('Y-m-d H:i'),
                'purpose' => 'Проверка инвалидации кэша',
            ], JSON_THROW_ON_ERROR),
        );
        $this->assertResponseStatusCodeSame(201);

        $client->request('GET', '/api/rooms/aurora/availability?date='.$date);
        $this->assertResponseIsSuccessful();

        $second = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $slotsAfter = [];
        foreach ($second['slots'] as $slot) {
            $slotsAfter[$slot['start']] = $slot['available'];
        }

        $this->assertFalse($slotsAfter['10:00']);
        $this->assertSame(1, self::getContainer()->get(BookingRepository::class)->count([]));
    }

    public function testApiValidatesPayload(): void
    {
        $client = $this->client;
        $user = $this->createUser('api@example.test');
        $this->createRoom();

        $client->request(
            'POST',
            '/api/bookings',
            [],
            [],
            [
                'PHP_AUTH_USER' => $user->getEmail(),
                'PHP_AUTH_PW' => 'password',
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['room' => 'aurora'], JSON_THROW_ON_ERROR),
        );

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(0, self::getContainer()->get(BookingRepository::class)->count([]));
    }
}
