<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Persistence\Doctrine\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'nevyansk_bus_durations')]
class NevyanskBusDurationEntity
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 100)]
    private string $destination;

    #[ORM\Column(type: 'integer')]
    private int $duration;

    public function __construct(string $destination, int $duration)
    {
        $this->destination = $destination;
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
