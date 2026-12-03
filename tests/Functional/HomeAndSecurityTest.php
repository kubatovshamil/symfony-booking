<?php

namespace App\Tests\Functional;

use App\Tests\DatabaseTestCase;

class HomeAndSecurityTest extends DatabaseTestCase
{
    public function testHomePageListsActiveRooms(): void
    {
        $client = $this->client;
        $room = $this->createRoom('aurora', 'Aurora');
        $this->createRoom('hidden', 'Скрытая комната', false);

        $client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.room-grid', $room->getName());
        $this->assertSelectorTextNotContains('.room-grid', 'Скрытая комната');
    }

    public function testRoomPageShowsAvailabilityGrid(): void
    {
        $client = $this->client;
        $this->createRoom('aurora', 'Aurora');

        $crawler = $client->request('GET', '/rooms/aurora');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('.slot-grid');
        $this->assertCount(11, $crawler->filter('.slot'));
        $this->assertSelectorTextContains('h1', 'Aurora');
    }

    public function testGuestIsRedirectedToLoginFromAdmin(): void
    {
        $client = $this->client;

        $client->request('GET', '/admin');

        $this->assertResponseRedirects('/login');
    }

    public function testRegularUserCannotOpenAdmin(): void
    {
        $client = $this->client;
        $user = $this->createUser();

        $client->loginUser($user);
        $client->request('GET', '/admin');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testAdminCanOpenDashboard(): void
    {
        $client = $this->client;
        $admin = $this->createUser('admin@example.test', ['ROLE_ADMIN'], 'Админ');

        $client->loginUser($admin);
        $client->request('GET', '/admin');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Обзор');
    }

    public function testInactiveRoomReturnsNotFound(): void
    {
        $client = $this->client;
        $this->createRoom('hidden', 'Скрытая', false);

        $client->request('GET', '/rooms/hidden');

        $this->assertResponseStatusCodeSame(404);
    }
}
