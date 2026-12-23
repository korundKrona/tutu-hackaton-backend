<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Persistence\Doctrine\Repository;

use App\Application\Events\Domain\Model\CityRoute;
use App\Application\Events\Domain\Model\Event;
use App\Application\Events\Domain\Model\TransferStop;
use App\Application\Events\Port\Outbound\EventCatalogRepositoryInterface;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\AirportConnectionEntity;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\CityRouteEntity;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\EventEntity;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\FareEntity;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\NevyanskBusDurationEntity;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\TransferStopEntity;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\VenueTransferEntity;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineEventCatalogRepository implements EventCatalogRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    public function findAllFeaturedOrdered(): array
    {
        $entities = $this->em->getRepository(EventEntity::class)->findBy([], ['sortOrder' => 'ASC']);

        return array_map(
            static fn (EventEntity $entity): Event => $entity->toDomain(),
            $entities,
        );
    }

    public function findAllChronological(): array
    {
        $entities = $this->em->getRepository(EventEntity::class)->findBy([], ['eventDate' => 'ASC', 'time' => 'ASC']);

        return array_map(
            static fn (EventEntity $entity): Event => $entity->toDomain(),
            $entities,
        );
    }

    public function findEventById(string $eventId): ?Event
    {
        $entity = $this->em->find(EventEntity::class, $eventId);

        return $entity?->toDomain();
    }

    public function findFare(string $origin, string $destination): ?int
    {
        $entity = $this->em->getRepository(FareEntity::class)->findOneBy([
            'origin' => $origin,
            'destination' => $destination,
        ]);

        return $entity?->getPrice();
    }

    public function findCityRoute(string $city): ?CityRoute
    {
        $entity = $this->em->find(CityRouteEntity::class, $city);

        return $entity?->toDomain();
    }

    public function findAirportConnection(string $origin): ?int
    {
        $entity = $this->em->find(AirportConnectionEntity::class, $origin);

        return $entity?->getDuration();
    }

    public function findNevyanskBusDuration(string $destination): ?int
    {
        $entity = $this->em->find(NevyanskBusDurationEntity::class, $destination);

        return $entity?->getDuration();
    }

    public function findVenueTransfer(string $eventId): ?int
    {
        $entity = $this->em->find(VenueTransferEntity::class, $eventId);

        return $entity?->getDuration();
    }

    public function findTransferStops(string $eventId): array
    {
        $entities = $this->em->getRepository(TransferStopEntity::class)->findBy(
            ['eventId' => $eventId],
            ['sortOrder' => 'ASC'],
        );

        return array_map(
            static fn (TransferStopEntity $entity): TransferStop => $entity->toDomain(),
            $entities,
        );
    }

    public function isKnownOrigin(string $origin): bool
    {
        $fare = $this->em->getRepository(FareEntity::class)->findOneBy(['origin' => $origin]);
        if ($fare !== null) {
            return true;
        }

        $stop = $this->em->getRepository(TransferStopEntity::class)->findOneBy(['city' => $origin]);

        return $stop !== null;
    }
}
