<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Persistence\Doctrine\Repository;

use App\Application\Events\Domain\Model\Booking;
use App\Application\Events\Port\Outbound\BookingRepositoryInterface;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\BookingEntity;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineBookingRepository implements BookingRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    public function save(Booking $booking): void
    {
        $entity = new BookingEntity(
            bookingId: $booking->bookingId,
            sessionId: $booking->sessionId,
            eventId: $booking->eventId,
            eventSnapshot: $booking->eventSnapshot,
            planSnapshot: $booking->planSnapshot,
            budget: $booking->budget,
        );

        $this->em->persist($entity);
        $this->em->flush();
    }

    public function findBySessionOrderedNewestFirst(string $sessionId): array
    {
        $entities = $this->em->getRepository(BookingEntity::class)->findBy(
            ['sessionId' => $sessionId],
            ['id' => 'DESC'],
        );

        return array_map(
            static fn (BookingEntity $entity): Booking => $entity->toDomain(),
            $entities,
        );
    }

    public function findByBookingIdAndSessionAndEvent(string $bookingId, string $sessionId, string $eventId): ?Booking
    {
        $entity = $this->em->getRepository(BookingEntity::class)->findOneBy([
            'bookingId' => $bookingId,
            'sessionId' => $sessionId,
            'eventId' => $eventId,
        ]);

        return $entity?->toDomain();
    }
}
