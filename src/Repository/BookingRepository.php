<?php

namespace App\Repository;

use App\Domain\TimeSlot;
use App\Entity\Booking;
use App\Entity\BookingStatus;
use App\Entity\Room;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Booking>
 */
class BookingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Booking::class);
    }

    public function hasOverlap(Room $room, TimeSlot $slot, ?Booking $ignore = null): bool
    {
        $qb = $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->andWhere('b.room = :room')
            ->andWhere('b.status != :cancelled')
            ->andWhere('b.startsAt < :end')
            ->andWhere('b.endsAt > :start')
            ->setParameter('room', $room)
            ->setParameter('cancelled', BookingStatus::Cancelled->value)
            ->setParameter('start', $slot->start)
            ->setParameter('end', $slot->end);

        if (null !== $ignore) {
            $qb->andWhere('b.id != :ignore')->setParameter('ignore', $ignore->getId());
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    /**
     * @return list<Booking>
     */
    public function findForRoomBetween(Room $room, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.room = :room')
            ->andWhere('b.status != :cancelled')
            ->andWhere('b.startsAt < :to')
            ->andWhere('b.endsAt > :from')
            ->setParameter('room', $room)
            ->setParameter('cancelled', BookingStatus::Cancelled->value)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->orderBy('b.startsAt', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<Booking>
     */
    public function findUpcomingForUser(User $user): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.user = :user')
            ->andWhere('b.startsAt >= :now')
            ->setParameter('user', $user)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('b.startsAt', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<Booking>
     */
    public function findLatest(int $limit = 20): array
    {
        return $this->createQueryBuilder('b')
            ->orderBy('b.createdAt', \SortDirection::Descending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countPending(): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->andWhere('b.status = :status')
            ->setParameter('status', BookingStatus::Pending->value)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countForRoom(Room $room): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->andWhere('b.room = :room')
            ->setParameter('room', $room)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return list<Booking>
     */
    public function findFiltered(?BookingStatus $status): array
    {
        $qb = $this->createQueryBuilder('b')
            ->orderBy('b.startsAt', \SortDirection::Descending);

        if (null !== $status) {
            $qb->andWhere('b.status = :status')
                ->setParameter('status', $status->value);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return list<Booking>
     */
    public function findUpcoming(int $limit = 6): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.startsAt >= :now')
            ->andWhere('b.status != :cancelled')
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('cancelled', BookingStatus::Cancelled->value)
            ->orderBy('b.startsAt', \SortDirection::Ascending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countByStatus(BookingStatus $status): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->andWhere('b.status = :status')
            ->setParameter('status', $status->value)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function referenceExists(string $reference): bool
    {
        return $this->count(['reference' => $reference]) > 0;
    }
}
