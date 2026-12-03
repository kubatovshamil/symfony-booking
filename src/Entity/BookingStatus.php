<?php

namespace App\Entity;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ожидает подтверждения',
            self::Confirmed => 'Подтверждена',
            self::Cancelled => 'Отменена',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'badge--warning',
            self::Confirmed => 'badge--success',
            self::Cancelled => 'badge--danger',
        };
    }

    public function isCancellable(): bool
    {
        return self::Cancelled !== $this;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_combine(
            array_map(fn (self $status) => $status->value, self::cases()),
            array_map(fn (self $status) => $status->label(), self::cases()),
        );
    }
}
