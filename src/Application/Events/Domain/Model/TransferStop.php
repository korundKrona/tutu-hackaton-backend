<?php

declare(strict_types=1);

namespace App\Application\Events\Domain\Model;

final readonly class TransferStop
{
    public function __construct(
        public string $eventId,
        public string $city,
        public int $duration,
        public int $initialPassengers,
    ) {
    }
}
