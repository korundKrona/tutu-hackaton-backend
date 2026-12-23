<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Persistence\Doctrine\Entity;

use App\Application\Events\Domain\Model\CityRoute;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'city_routes')]
class CityRouteEntity
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 100)]
    private string $city;

    #[ORM\Column(type: 'string', length: 32)]
    private string $mode;

    #[ORM\Column(type: 'string', length: 255)]
    private string $terminal;

    #[ORM\Column(type: 'integer')]
    private int $duration;

    #[ORM\Column(name: 'offset_minutes', type: 'integer')]
    private int $offsetMinutes;

    #[ORM\Column(type: 'integer')]
    private int $transfer;

    #[ORM\Column(type: 'integer')]
    private int $boarding;

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $departures;

    /** @var list<list<string>> */
    #[ORM\Column(type: 'json')]
    private array $returns;

    /** @var list<array{name: string, rate: int, walk: int}> */
    #[ORM\Column(type: 'json')]
    private array $hotels;

    /**
     * @param list<string> $departures
     * @param list<list<string>> $returns
     * @param list<array{name: string, rate: int, walk: int}> $hotels
     */
    public function __construct(
        string $city,
        string $mode,
        string $terminal,
        int $duration,
        int $offsetMinutes,
        int $transfer,
        int $boarding,
        array $departures,
        array $returns,
        array $hotels,
    ) {
        $this->city = $city;
        $this->mode = $mode;
        $this->terminal = $terminal;
        $this->duration = $duration;
        $this->offsetMinutes = $offsetMinutes;
        $this->transfer = $transfer;
        $this->boarding = $boarding;
        $this->departures = $departures;
        $this->returns = $returns;
        $this->hotels = $hotels;
    }

    /**
     * @param list<string> $departures
     * @param list<list<string>> $returns
     * @param list<array{name: string, rate: int, walk: int}> $hotels
     */
    public function updateFromCatalog(
        string $mode,
        string $terminal,
        int $duration,
        int $offsetMinutes,
        int $transfer,
        int $boarding,
        array $departures,
        array $returns,
        array $hotels,
    ): void {
        $this->mode = $mode;
        $this->terminal = $terminal;
        $this->duration = $duration;
        $this->offsetMinutes = $offsetMinutes;
        $this->transfer = $transfer;
        $this->boarding = $boarding;
        $this->departures = $departures;
        $this->returns = $returns;
        $this->hotels = $hotels;
    }

    public function toDomain(): CityRoute
    {
        return new CityRoute(
            city: $this->city,
            mode: $this->mode,
            terminal: $this->terminal,
            duration: $this->duration,
            offset: $this->offsetMinutes,
            transfer: $this->transfer,
            boarding: $this->boarding,
            departures: $this->departures,
            returns: $this->returns,
            hotels: $this->hotels,
        );
    }
}
