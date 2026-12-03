<?php

namespace App\Domain;

use App\Entity\Booking;
use App\Entity\Room;
use App\Entity\User;
use App\Event\BookingCancelledEvent;
use App\Event\BookingConfirmedEvent;
use App\Event\BookingCreatedEvent;
use App\Exception\BookingException;
use App\Repository\BookingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Единая точка входа для изменения брони: здесь живут бизнес-правила.
 */
class BookingManager
{
    public const OPEN_HOUR = 9;
    public const CLOSE_HOUR = 20;
    public const MIN_DURATION_MINUTES = 30;
    public const MAX_DURATION_MINUTES = 240;
    public const MIN_ADVANCE_MINUTES = 15;
    public const CANCEL_BEFORE_MINUTES = 60;

    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly EntityManagerInterface $entityManager,
        private readonly EventDispatcherInterface $events,
        private readonly ClockInterface $clock,
    ) {
    }

    public function create(User $user, Room $room, TimeSlot $slot, string $purpose): Booking
    {
        $this->assertRoomIsBookable($room);
        $this->assertSlotIsValid($slot);
        $this->assertPurposeIsValid($purpose);

        if ($this->bookings->hasOverlap($room, $slot)) {
            throw new BookingException('Это время уже занято. Выберите другой интервал.');
        }

        $booking = new Booking($user, $room, $slot, trim($purpose));
        $booking->setReference($this->generateReference());

        $this->entityManager->persist($booking);
        $this->entityManager->flush();

        $this->events->dispatch(new BookingCreatedEvent($booking));

        return $booking;
    }

    public function confirm(Booking $booking): void
    {
        if (\App\Entity\BookingStatus::Pending !== $booking->getStatus()) {
            throw new BookingException('Подтвердить можно только бронь, ожидающую подтверждения.');
        }

        $booking->confirm();
        $this->entityManager->flush();

        $this->events->dispatch(new BookingConfirmedEvent($booking));
    }

    public function cancel(Booking $booking, User $actor): void
    {
        if ($booking->getUser()->getId() !== $actor->getId() && !$actor->isAdmin()) {
            throw new BookingException('Можно отменять только свои брони.');
        }

        if (!$booking->getStatus()->isCancellable()) {
            throw new BookingException('Эта бронь уже отменена.');
        }

        if (!$actor->isAdmin()
            && $booking->getStartsAt() <= $this->clock->now()->modify('+'.self::CANCEL_BEFORE_MINUTES.' minutes')
        ) {
            throw new BookingException('Отменить бронь можно не позднее чем за час до начала.');
        }

        $booking->cancel();
        $this->entityManager->flush();

        $this->events->dispatch(new BookingCancelledEvent($booking));
    }

    private function assertRoomIsBookable(Room $room): void
    {
        if (!$room->isActive()) {
            throw new BookingException('Эта комната сейчас недоступна для бронирования.');
        }
    }

    private function assertSlotIsValid(TimeSlot $slot): void
    {
        $now = $this->clock->now();

        if ($slot->startsInPast($now->modify('+'.self::MIN_ADVANCE_MINUTES.' minutes'))) {
            throw new BookingException('Бронировать можно только будущее время (минимум за 15 минут).');
        }

        if (!$slot->isOnSameDay()) {
            throw new BookingException('Начало и конец брони должны быть в один день.');
        }

        $opensAt = $slot->start->setTime(self::OPEN_HOUR, 0);
        $closesAt = $slot->start->setTime(self::CLOSE_HOUR, 0);

        if (!$slot->isWithin($opensAt, $closesAt)) {
            throw new BookingException(sprintf('Бронировать можно с %02d:00 до %02d:00.', self::OPEN_HOUR, self::CLOSE_HOUR));
        }

        $duration = $slot->durationInMinutes();

        if ($duration < self::MIN_DURATION_MINUTES) {
            throw new BookingException('Минимальная длительность брони — 30 минут.');
        }

        if ($duration > self::MAX_DURATION_MINUTES) {
            throw new BookingException('Максимальная длительность брони — 4 часа.');
        }
    }

    private function assertPurposeIsValid(string $purpose): void
    {
        if ('' === trim($purpose)) {
            throw new BookingException('Укажите цель бронирования.');
        }
    }

    private function generateReference(): string
    {
        do {
            $reference = sprintf(
                'BK-%s-%s',
                $this->clock->now()->format('Ymd'),
                strtoupper(bin2hex(random_bytes(2))),
            );
        } while ($this->bookings->referenceExists($reference));

        return $reference;
    }
}
