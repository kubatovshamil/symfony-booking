<?php

namespace App\MessageHandler;

use App\Entity\BookingStatus;
use App\Message\SendBookingConfirmation;
use App\Repository\BookingRepository;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class SendBookingConfirmationHandler
{
    public function __construct(
        private BookingRepository $bookings,
        private MailerInterface $mailer,
    ) {
    }

    public function __invoke(SendBookingConfirmation $message): void
    {
        $booking = $this->bookings->find($message->bookingId);

        if (null === $booking || BookingStatus::Cancelled === $booking->getStatus()) {
            return;
        }

        $email = (new TemplatedEmail())
            ->from('no-reply@booking.test')
            ->to($booking->getUser()->getEmail())
            ->subject("Бронь {$booking->getReference()} создана")
            ->htmlTemplate('emails/booking_confirmed.html.twig')
            ->context(['booking' => $booking]);

        $this->mailer->send($email);
    }
}
