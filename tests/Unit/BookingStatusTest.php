<?php

namespace App\Tests\Unit;

use App\Entity\BookingStatus;
use PHPUnit\Framework\TestCase;

class BookingStatusTest extends TestCase
{
    public function testStatusesHaveLabelsAndBadges(): void
    {
        foreach (BookingStatus::cases() as $status) {
            $this->assertNotSame('', $status->label());
            $this->assertNotSame('', $status->badgeClass());
        }
    }

    public function testOnlyCancelledStatusIsNotCancellable(): void
    {
        $this->assertTrue(BookingStatus::Pending->isCancellable());
        $this->assertTrue(BookingStatus::Confirmed->isCancellable());
        $this->assertFalse(BookingStatus::Cancelled->isCancellable());
    }

    public function testOptionsMapValuesToLabels(): void
    {
        $options = BookingStatus::options();

        $this->assertSame('pending', array_key_first($options));
        $this->assertSame('Ожидает подтверждения', $options['pending']);
    }
}
