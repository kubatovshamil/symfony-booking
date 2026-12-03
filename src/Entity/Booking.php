<?php

namespace App\Entity;

use App\Domain\TimeSlot;
use App\Repository\BookingRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BookingRepository::class)]
#[ORM\Index(columns: ['room_id', 'starts_at'], name: 'idx_booking_room_start')]
#[ORM\Index(columns: ['user_id', 'starts_at'], name: 'idx_booking_user_start')]
class Booking
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 32, unique: true)]
    private string $reference = '';

    #[ORM\ManyToOne(inversedBy: 'bookings')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\ManyToOne(inversedBy: 'bookings')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Room $room;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $startsAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $endsAt;

    #[ORM\Column(type: 'text')]
    private string $purpose = '';

    #[ORM\Column(enumType: BookingStatus::class)]
    private BookingStatus $status = BookingStatus::Pending;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(User $user, Room $room, TimeSlot $slot, string $purpose)
    {
        $this->user = $user;
        $this->room = $room;
        $this->startsAt = $slot->start;
        $this->endsAt = $slot->end;
        $this->purpose = $purpose;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function setReference(string $reference): static
    {
        $this->reference = $reference;

        return $this;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getRoom(): Room
    {
        return $this->room;
    }

    public function getStartsAt(): \DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function getEndsAt(): \DateTimeImmutable
    {
        return $this->endsAt;
    }

    public function getSlot(): TimeSlot
    {
        return new TimeSlot($this->startsAt, $this->endsAt);
    }

    public function durationInMinutes(): int
    {
        return $this->getSlot()->durationInMinutes();
    }

    public function getPurpose(): string
    {
        return $this->purpose;
    }

    public function setPurpose(string $purpose): static
    {
        $this->purpose = $purpose;

        return $this;
    }

    public function getStatus(): BookingStatus
    {
        return $this->status;
    }

    public function setStatus(BookingStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function confirm(): static
    {
        $this->status = BookingStatus::Confirmed;

        return $this;
    }

    public function cancel(): static
    {
        $this->status = BookingStatus::Cancelled;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
