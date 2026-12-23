<?php

declare(strict_types=1);

namespace App\Application\Events\Domain\Model;

final readonly class TransferRequest
{
    public function __construct(
        public string $sessionId,
        public string $eventId,
        public string $eventDate,
        public string $city,
        public int $people,
    ) {
    }
}
