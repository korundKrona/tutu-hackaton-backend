<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Persistence\Doctrine\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'airport_connections')]
class AirportConnectionEntity
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 100)]
    private string $origin;

    #[ORM\Column(type: 'integer')]
    private int $duration;

    public function __construct(string $origin, int $duration)
    {
        $this->origin = $origin;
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
