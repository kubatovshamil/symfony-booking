<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Tests\DatabaseTestCase;

class RegistrationLoginTest extends DatabaseTestCase
{
    public function testUserCanRegister(): void
    {
        $client = $this->client;

        $client->request('GET', '/register');
        $client->submitForm('Создать аккаунт', [
            'registration_form[name]' => 'Иван Петров',
            'registration_form[email]' => 'ivan@example.test',
            'registration_form[plainPassword][first]' => 'strong-password',
            'registration_form[plainPassword][second]' => 'strong-password',
            'registration_form[agreeTerms]' => '1',
        ]);

        $this->assertResponseRedirects('/login');

        $user = self::getContainer()->get(UserRepository::class)
            ->findOneBy(['email' => 'ivan@example.test']);

        $this->assertInstanceOf(User::class, $user);
        $this->assertSame('Иван Петров', $user->getName());
        $this->assertNotSame('strong-password', $user->getPassword());
    }

    public function testUserCanLoginAndLogout(): void
    {
        $client = $this->client;
        $user = $this->createUser('login@example.test', ['ROLE_USER'], 'Анна');

        $client->request('GET', '/login');
        $client->submitForm('Войти', [
            '_username' => $user->getEmail(),
            '_password' => 'password',
        ]);

        $this->assertResponseRedirects('/');
        $client->followRedirect();
        $this->assertSelectorTextContains('.header-user', 'Анна');

        $client->request('GET', '/logout');
        $this->assertResponseRedirects('/');
        $client->followRedirect();
        $this->assertSelectorTextContains('.header-actions', 'Войти');
    }

    public function testLoginWithWrongPasswordShowsError(): void
    {
        $client = $this->client;
        $user = $this->createUser('wrong@example.test');

        $client->request('GET', '/login');
        $client->submitForm('Войти', [
            '_username' => $user->getEmail(),
            '_password' => 'incorrect',
        ]);

        $client->followRedirect();
        $this->assertSelectorExists('.alert');
    }

    public function testRegistrationRequiresAgreement(): void
    {
        $client = $this->client;

        $client->request('GET', '/register');
        $client->submitForm('Создать аккаунт', [
            'registration_form[name]' => 'Иван Петров',
            'registration_form[email]' => 'no-agree@example.test',
            'registration_form[plainPassword][first]' => 'strong-password',
            'registration_form[plainPassword][second]' => 'strong-password',
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form ul li');
    }
}
