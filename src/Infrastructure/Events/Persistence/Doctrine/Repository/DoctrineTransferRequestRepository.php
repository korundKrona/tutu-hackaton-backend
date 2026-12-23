<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Persistence\Doctrine\Repository;

use App\Application\Events\Domain\Model\TransferRequest;
use App\Application\Events\Port\Outbound\TransferRequestRepositoryInterface;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\TransferRequestEntity;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineTransferRequestRepository implements TransferRequestRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    public function upsert(string $sessionId, string $eventId, string $eventDate, string $city, int $people): TransferRequest
    {
        $entity = $this->em->getRepository(TransferRequestEntity::class)->findOneBy([
            'sessionId' => $sessionId,
            'eventId' => $eventId,
            'eventDate' => $eventDate,
        ]);

        if ($entity === null) {
            $entity = new TransferRequestEntity($sessionId, $eventId, $eventDate, $city, $people);
            $this->em->persist($entity);
        } else {
            $entity->update($city, $people);
        }

        $this->em->flush();

        return $entity->toDomain();
    }

    public function delete(string $sessionId, string $eventId, string $eventDate): void
    {
        $entity = $this->em->getRepository(TransferRequestEntity::class)->findOneBy([
            'sessionId' => $sessionId,
            'eventId' => $eventId,
            'eventDate' => $eventDate,
        ]);

        if ($entity !== null) {
            $this->em->remove($entity);
            $this->em->flush();
        }
    }

    public function findBySessionAndEvent(string $sessionId, string $eventId, string $eventDate): ?TransferRequest
    {
        $entity = $this->em->getRepository(TransferRequestEntity::class)->findOneBy([
            'sessionId' => $sessionId,
            'eventId' => $eventId,
            'eventDate' => $eventDate,
        ]);

        return $entity?->toDomain();
    }

    public function findBySessionOrderedNewestFirst(string $sessionId): array
    {
        $entities = $this->em->getRepository(TransferRequestEntity::class)->findBy(
            ['sessionId' => $sessionId],
            ['updatedAt' => 'DESC', 'id' => 'DESC'],
        );

        return array_map(
            static fn (TransferRequestEntity $entity): TransferRequest => $entity->toDomain(),
            $entities,
        );
    }

    public function sumPeopleByCityForEvent(string $eventId, string $eventDate): array
    {
        $rows = $this->em->createQueryBuilder()
            ->select('r.city AS city, SUM(r.people) AS total')
            ->from(TransferRequestEntity::class, 'r')
            ->where('r.eventId = :eventId')
            ->andWhere('r.eventDate = :eventDate')
            ->setParameter('eventId', $eventId)
            ->setParameter('eventDate', $eventDate)
            ->groupBy('r.city')
            ->getQuery()
            ->getArrayResult();

        $result = [];
        foreach ($rows as $row) {
            $result[(string) $row['city']] = (int) $row['total'];
        }

        return $result;
    }
}
