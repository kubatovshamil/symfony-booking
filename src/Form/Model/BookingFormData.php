<?php

namespace App\Form\Model;

use Symfony\Component\Validator\Constraints as Assert;

final class BookingFormData
{
    #[Assert\NotNull(message: 'Выберите дату.')]
    public ?\DateTimeImmutable $date = null;

    #[Assert\NotNull(message: 'Укажите время начала.')]
    public ?\DateTimeImmutable $startTime = null;

    #[Assert\NotNull(message: 'Укажите время окончания.')]
    public ?\DateTimeImmutable $endTime = null;

    #[Assert\NotBlank(message: 'Опишите цель бронирования.')]
    #[Assert\Length(max: 500, maxMessage: 'Не больше {{ limit }} символов.')]
    public string $purpose = '';
}
