<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Persistence\Doctrine\Entity;

use App\Application\Events\Domain\Model\TransferStop;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'transfer_stops')]
#[ORM\UniqueConstraint(name: 'uniq_transfer_stops_event_city', columns: ['event_id', 'city'])]
#[ORM\Index(name: 'idx_transfer_stops_event_order', columns: ['event_id', 'sort_order'])]
class TransferStopEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'event_id', type: 'string', length: 64)]
    private string $eventId;

    #[ORM\Column(type: 'string', length: 100)]
    private string $city;

    #[ORM\Column(type: 'integer')]
    private int $duration;

    #[ORM\Column(name: 'initial_passengers', type: 'integer')]
    private int $initialPassengers;

    #[ORM\Column(name: 'sort_order', type: 'integer')]
    private int $sortOrder;

    public function __construct(
        string $eventId,
        string $city,
        int $duration,
        int $initialPassengers,
        int $sortOrder,
    ) {
        $this->eventId = $eventId;
        $this->city = $city;
        $this->duration = $duration;
        $this->initialPassengers = $initialPassengers;
        $this->sortOrder = $sortOrder;
    }

    public function updateFromCatalog(int $duration, int $initialPassengers, int $sortOrder): void
    {
        $this->duration = $duration;
        $this->initialPassengers = $initialPassengers;
        $this->sortOrder = $sortOrder;
    }

    public function toDomain(): TransferStop
    {
        return new TransferStop(
            eventId: $this->eventId,
            city: $this->city,
            duration: $this->duration,
            initialPassengers: $this->initialPassengers,
        );
    }
}
