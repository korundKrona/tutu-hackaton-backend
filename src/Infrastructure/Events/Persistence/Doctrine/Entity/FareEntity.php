<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Persistence\Doctrine\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'fares')]
#[ORM\UniqueConstraint(name: 'uniq_fares_origin_dest', columns: ['origin', 'destination'])]
class FareEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 100)]
    private string $origin;

    #[ORM\Column(type: 'string', length: 100)]
    private string $destination;

    #[ORM\Column(type: 'integer')]
    private int $price;

    public function __construct(string $origin, string $destination, int $price)
    {
        $this->origin = $origin;
        $this->destination = $destination;
        $this->price = $price;
    }

    public function getPrice(): int
    {
        return $this->price;
    }

    public function setPrice(int $price): void
    {
        $this->price = $price;
    }
}
