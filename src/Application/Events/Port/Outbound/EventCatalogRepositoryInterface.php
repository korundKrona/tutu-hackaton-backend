<?php

declare(strict_types=1);

namespace App\Application\Events\Port\Outbound;

use App\Application\Events\Domain\Model\CityRoute;
use App\Application\Events\Domain\Model\Event;
use App\Application\Events\Domain\Model\TransferStop;

interface EventCatalogRepositoryInterface
{
    /**
     * @return list<Event>
     */
    public function findAllFeaturedOrdered(): array;

    /**
     * @return list<Event>
     */
    public function findAllChronological(): array;

    public function findEventById(string $eventId): ?Event;

    public function findFare(string $origin, string $destination): ?int;

    public function findCityRoute(string $city): ?CityRoute;

    public function findAirportConnection(string $origin): ?int;

    public function findNevyanskBusDuration(string $destination): ?int;

    public function findVenueTransfer(string $eventId): ?int;

    /**
     * @return list<TransferStop>
     */
    public function findTransferStops(string $eventId): array;

    public function isKnownOrigin(string $origin): bool;
}
