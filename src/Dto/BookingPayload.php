<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class BookingPayload
{
    #[Assert\NotBlank(message: 'Поле room обязательно.')]
    public string $room = '';

    #[Assert\NotBlank(message: 'Поле startsAt обязательно.')]
    #[Assert\Regex(pattern: '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', message: 'Формат startsAt: YYYY-MM-DD HH:MM.')]
    public string $startsAt = '';

    #[Assert\NotBlank(message: 'Поле endsAt обязательно.')]
    #[Assert\Regex(pattern: '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', message: 'Формат endsAt: YYYY-MM-DD HH:MM.')]
    public string $endsAt = '';

    #[Assert\NotBlank(message: 'Поле purpose обязательно.')]
    #[Assert\Length(max: 500)]
    public string $purpose = '';
}
