<?php

declare(strict_types=1);

namespace App\Application\Events\Domain\Model;

final readonly class Booking
{
    /**
     * @param array<string, mixed> $eventSnapshot
     * @param array<string, mixed> $planSnapshot
     */
    public function __construct(
        public string $bookingId,
        public string $sessionId,
        public string $eventId,
        public array $eventSnapshot,
        public array $planSnapshot,
        public ?int $budget,
    ) {
    }

    /**
     * @return array{bookingId: string, trip: array<string, mixed>, budget: int|null}
     */
    public function toTripItem(): array
    {
        return [
            'bookingId' => $this->bookingId,
            'trip' => array_merge($this->eventSnapshot, $this->planSnapshot),
            'budget' => $this->budget,
        ];
    }
}
