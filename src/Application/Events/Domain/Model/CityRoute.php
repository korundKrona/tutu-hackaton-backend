<?php

declare(strict_types=1);

namespace App\Application\Events\Domain\Model;

final readonly class CityRoute
{
    /**
     * @param list<string> $departures
     * @param list<list<string>> $returns
     * @param list<array{name: string, rate: int, walk: int}> $hotels
     */
    public function __construct(
        public string $city,
        public string $mode,
        public string $terminal,
        public int $duration,
        public int $offset,
        public int $transfer,
        public int $boarding,
        public array $departures,
        public array $returns,
        public array $hotels,
    ) {
    }
}
