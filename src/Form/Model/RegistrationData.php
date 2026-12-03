<?php

namespace App\Form\Model;

use Symfony\Component\Validator\Constraints as Assert;

final class RegistrationData
{
    #[Assert\NotBlank(message: 'Укажите email.')]
    #[Assert\Email(message: 'Некорректный email.')]
    #[Assert\Length(max: 180)]
    public string $email = '';

    #[Assert\NotBlank(message: 'Укажите имя.')]
    #[Assert\Length(min: 2, max: 120)]
    public string $name = '';

    #[Assert\NotBlank(message: 'Придумайте пароль.')]
    #[Assert\Length(min: 8, max: 4096, minMessage: 'Пароль должен быть не короче {{ limit }} символов.')]
    public string $plainPassword = '';

    #[Assert\IsTrue(message: 'Нужно согласие на обработку данных.')]
    public bool $agreeTerms = false;
}
