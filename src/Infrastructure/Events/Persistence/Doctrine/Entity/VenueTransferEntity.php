<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Persistence\Doctrine\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'venue_transfers')]
class VenueTransferEntity
{
    #[ORM\Id]
    #[ORM\Column(name: 'event_id', type: 'string', length: 64)]
    private string $eventId;

    #[ORM\Column(type: 'integer')]
    private int $duration;

    public function __construct(string $eventId, int $duration)
    {
        $this->eventId = $eventId;
        $this->duration = $duration;
    }

    public function getDuration(): int
    {
        return $this->duration;
    }

    public function setDuration(int $duration): void
    {
        $this->duration = $duration;
    }
}
