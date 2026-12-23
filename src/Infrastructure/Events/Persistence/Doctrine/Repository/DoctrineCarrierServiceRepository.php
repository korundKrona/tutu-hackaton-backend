<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Persistence\Doctrine\Repository;

use App\Application\Events\Domain\Model\CarrierService;
use App\Application\Events\Port\Outbound\CarrierServiceRepositoryInterface;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\CarrierServiceEntity;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineCarrierServiceRepository implements CarrierServiceRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    public function findForEvent(string $eventId, string $eventDate): CarrierService
    {
        $entity = $this->em->getRepository(CarrierServiceEntity::class)->findOneBy([
            'eventId' => $eventId,
            'eventDate' => $eventDate,
        ]);

        if ($entity === null) {
            return new CarrierService($eventId, $eventDate);
        }

        return $entity->toDomain();
    }

    public function save(CarrierService $service): void
    {
        $entity = $this->em->getRepository(CarrierServiceEntity::class)->findOneBy([
            'eventId' => $service->eventId,
            'eventDate' => $service->eventDate,
        ]);

        if ($entity === null) {
            $entity = new CarrierServiceEntity(
                $service->eventId,
                $service->eventDate,
                $service->status,
                $service->price,
                $service->delay,
                $service->minPassengers,
                $service->estimatedPrice,
                $service->decisionBy,
            );
            $this->em->persist($entity);
        } else {
            $entity->update($service->status, $service->price, $service->delay);
            $entity->updateCampaignMeta($service->minPassengers, $service->estimatedPrice, $service->decisionBy);
        }

        $this->em->flush();
    }
}
