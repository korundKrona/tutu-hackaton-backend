<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Persistence\Doctrine\Entity;

use App\Application\Events\Domain\Model\CarrierService;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'carrier_services')]
#[ORM\UniqueConstraint(name: 'uniq_carrier_service_event_date', columns: ['event_id', 'event_date'])]
class CarrierServiceEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'event_id', type: 'string', length: 64)]
    private string $eventId;

    #[ORM\Column(name: 'event_date', type: 'string', length: 10)]
    private string $eventDate;

    #[ORM\Column(type: 'string', length: 20)]
    private string $status;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $price;

    #[ORM\Column(type: 'integer')]
    private int $delay;

    #[ORM\Column(name: 'min_passengers', type: 'integer')]
    private int $minPassengers;

    #[ORM\Column(name: 'estimated_price', type: 'integer', nullable: true)]
    private ?int $estimatedPrice;

    #[ORM\Column(name: 'decision_by', type: 'string', length: 16, nullable: true)]
    private ?string $decisionBy;

    public function __construct(
        string $eventId,
        string $eventDate,
        string $status,
        ?int $price,
        int $delay,
        int $minPassengers = 45,
        ?int $estimatedPrice = null,
        ?string $decisionBy = null,
    ) {
        $this->eventId = $eventId;
        $this->eventDate = $eventDate;
        $this->status = $status;
        $this->price = $price;
        $this->delay = $delay;
        $this->minPassengers = $minPassengers;
        $this->estimatedPrice = $estimatedPrice;
        $this->decisionBy = $decisionBy;
    }

    public function update(string $status, ?int $price, int $delay): void
    {
        $this->status = $status;
        $this->price = $price;
        $this->delay = $delay;
    }

    public function updateCampaignMeta(int $minPassengers, ?int $estimatedPrice, ?string $decisionBy): void
    {
        $this->minPassengers = $minPassengers;
        $this->estimatedPrice = $estimatedPrice;
        $this->decisionBy = $decisionBy;
    }

    public function toDomain(): CarrierService
    {
        return new CarrierService(
            eventId: $this->eventId,
            eventDate: $this->eventDate,
            status: $this->status,
            price: $this->price,
            delay: $this->delay,
            minPassengers: $this->minPassengers,
            estimatedPrice: $this->estimatedPrice,
            decisionBy: $this->decisionBy,
        );
    }
}
